<?php

namespace App\Services;

use App\Models\CourierAccount;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SteadfastService — Steadfast courier API.
 *
 * Base URL: https://portal.steadfast.com.bd/api/v1
 * (config `services.steadfast.base_url`, or a courier account's base_url override).
 * Auth: Api-Key / Secret-Key headers.
 *
 * SANDBOX: if no API keys are configured (no account keys and no
 * STEADFAST_API_KEY / STEADFAST_SECRET_KEY env), no network call is made —
 * createOrder returns ['ok' => true, 'sandbox' => true] with fake ids like
 * 'SF-TEST-...' and stores them on the order, clearly marked as sandbox.
 *
 * Never throws on API failure — returns ['ok' => false, 'error' => ...].
 *
 * Note: Packzy is mentioned in the old plugin as a fallback courier; it is
 * NOT implemented here — that is a future decision, not a silent fallback.
 */
class SteadfastService
{
    public const DEFAULT_BASE_URL = 'https://portal.steadfast.com.bd/api/v1';

    protected string $baseUrl;

    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = rtrim(
            $baseUrl
                ?? config('services.steadfast.base_url')
                ?? env('STEADFAST_BASE_URL', self::DEFAULT_BASE_URL),
            '/'
        );
    }

    /**
     * Book a parcel with Steadfast for an order.
     *
     * Payload per the old plugin: invoice, recipient_name, recipient_phone
     * (11-digit BD), recipient_address, cod_amount = order total,
     * note = product codes.
     *
     * @return array{ok: bool, sandbox?: bool, consignment_id?: string, tracking_code?: string, status?: string, invoice?: string, error?: string}
     */
    public function createOrder(Order $order, ?CourierAccount $account = null): array
    {
        $account = $account ?? $this->defaultAccount();
        $keys = $this->keysFor($account);

        $invoice = (string) ($order->steadfast_invoice ?? $order->order_key ?? ('INV-'.$order->id));

        // --- Sandbox / test mode: no keys configured -> fake it, no network. ---
        if (empty($keys['api_key']) || empty($keys['secret_key'])) {
            $fakeConsignment = 'SF-TEST-'.strtoupper(substr((string) ($order->order_key ?? $order->id), 0, 8)).'-'.random_int(1000, 9999);
            $fakeTracking = 'SF-TEST-TRK-'.random_int(100000, 999999);

            $this->updateOrder($order, [
                'steadfast_consignment_id' => $fakeConsignment,
                'steadfast_tracking_code' => $fakeTracking,
                'steadfast_status' => 'sandbox',
                'steadfast_invoice' => $invoice,
                'steadfast_booked_at' => now(),
                'steadfast_last_error' => null,
                'courier_type' => 'steadfast',
                'courier_status' => 'sandbox — test booking, no real parcel created',
                'courier_booked_at' => now(),
            ]);

            return [
                'ok' => true,
                'sandbox' => true,
                'consignment_id' => $fakeConsignment,
                'tracking_code' => $fakeTracking,
                'status' => 'sandbox',
                'invoice' => $invoice,
                'message' => 'Sandbox booking — no Steadfast API keys configured, no real parcel was created.',
            ];
        }

        $phone = $this->normalizePhone((string) ($order->phone ?? ''));
        if ($phone === null) {
            $error = 'Invalid recipient phone — needs an 11-digit Bangladeshi number starting with 01.';
            $this->updateOrder($order, ['steadfast_last_error' => $error]);

            return ['ok' => false, 'error' => $error];
        }

        $payload = [
            'invoice' => $invoice,
            'recipient_name' => (string) ($order->customer_name ?? ''),
            'recipient_phone' => $phone,
            'recipient_address' => (string) ($order->address ?? ''),
            'cod_amount' => (float) ($order->total ?? 0),
            'note' => $this->productCodesNote($order),
        ];

        try {
            $response = Http::withHeaders([
                'Api-Key' => $keys['api_key'],
                'Secret-Key' => $keys['secret_key'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($this->baseUrlFor($account).'/create_order', $payload);

            $data = $response->json() ?? [];
            $consignment = $data['consignment'] ?? $data;

            if (! $response->successful() || empty($consignment['consignment_id'])) {
                $error = $data['message'] ?? $data['error'] ?? ('Steadfast returned HTTP '.$response->status());
                $this->updateOrder($order, ['steadfast_last_error' => (string) $error]);
                Log::warning('Steadfast create_order failed', ['order_id' => $order->id, 'status' => $response->status(), 'body' => $response->body()]);

                return ['ok' => false, 'error' => (string) $error];
            }

            $this->updateOrder($order, [
                'steadfast_consignment_id' => (string) $consignment['consignment_id'],
                'steadfast_tracking_code' => (string) ($consignment['tracking_code'] ?? ''),
                'steadfast_status' => (string) ($consignment['status'] ?? 'booked'),
                'steadfast_invoice' => (string) ($consignment['invoice'] ?? $invoice),
                'steadfast_booked_at' => now(),
                'steadfast_last_error' => null,
                'steadfast_account_id' => $account ? (string) $account->id : ($order->steadfast_account_id ?? null),
                'steadfast_account_name' => $account ? (string) $account->name : ($order->steadfast_account_name ?? null),
                'courier_type' => 'steadfast',
                'courier_status' => (string) ($consignment['status'] ?? 'booked'),
                'courier_booked_at' => now(),
            ]);

            return [
                'ok' => true,
                'consignment_id' => (string) $consignment['consignment_id'],
                'tracking_code' => (string) ($consignment['tracking_code'] ?? ''),
                'status' => (string) ($consignment['status'] ?? 'booked'),
                'invoice' => (string) ($consignment['invoice'] ?? $invoice),
            ];
        } catch (\Throwable $e) {
            Log::warning('Steadfast create_order exception', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->updateOrder($order, ['steadfast_last_error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Read the current delivery status for a booked order.
     * Tries tracking code first, then invoice.
     */
    public function getDeliveryStatus(Order $order): array
    {
        $account = $this->defaultAccount();
        $keys = $this->keysFor($account);
        if (empty($keys['api_key']) || empty($keys['secret_key'])) {
            return ['ok' => false, 'error' => 'steadfast_not_configured'];
        }

        $base = $this->baseUrlFor($account);
        $headers = [
            'Api-Key' => $keys['api_key'],
            'Secret-Key' => $keys['secret_key'],
            'Content-Type' => 'application/json',
        ];

        try {
            $response = null;
            if (! empty($order->steadfast_tracking_code)) {
                $response = Http::withHeaders($headers)->timeout(20)
                    ->get($base.'/status_by_trackingcode/'.urlencode((string) $order->steadfast_tracking_code));
            }
            if ((! $response || ! $response->successful()) && ! empty($order->steadfast_invoice)) {
                $response = Http::withHeaders($headers)->timeout(20)
                    ->get($base.'/status_by_invoice/'.urlencode((string) $order->steadfast_invoice));
            }
            if (! $response) {
                return ['ok' => false, 'error' => 'No tracking code or invoice on this order.'];
            }

            $data = $response->json() ?? [];
            if (! $response->successful()) {
                return ['ok' => false, 'error' => $data['message'] ?? ('Steadfast returned HTTP '.$response->status())];
            }

            $delivery = $data['delivery_status'] ?? $data['status'] ?? $data;

            return [
                'ok' => true,
                'status' => (string) ($delivery['status'] ?? $delivery ?? ''),
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            Log::warning('Steadfast getDeliveryStatus exception', ['order_id' => $order->id, 'error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Sync one order's delivery status from Steadfast and persist it
     * (steadfast_status / courier_status). Sandbox orders are left untouched.
     */
    public function syncOrder(Order $order): array
    {
        if (($order->steadfast_status ?? null) === 'sandbox') {
            return ['ok' => true, 'sandbox' => true, 'status' => 'sandbox'];
        }

        $result = $this->getDeliveryStatus($order);
        if (! $result['ok']) {
            $this->updateOrder($order, ['steadfast_last_error' => (string) ($result['error'] ?? 'sync failed')]);

            return $result;
        }

        $status = (string) ($result['status'] ?? '');
        $this->updateOrder($order, [
            'steadfast_status' => $status,
            'courier_status' => $status,
            'steadfast_last_error' => null,
        ]);

        return ['ok' => true, 'status' => $status];
    }

    /** Best-effort read-only probe of the Steadfast account balance. */
    public function getBalance(?CourierAccount $account = null): array
    {
        $account = $account ?? $this->defaultAccount();
        $keys = $this->keysFor($account);
        if (empty($keys['api_key']) || empty($keys['secret_key'])) {
            return ['ok' => false, 'error' => 'steadfast_not_configured'];
        }

        try {
            $response = Http::withHeaders([
                'Api-Key' => $keys['api_key'],
                'Secret-Key' => $keys['secret_key'],
            ])->timeout(20)->get($this->baseUrlFor($account).'/get_balance');

            $data = $response->json() ?? [];

            return $response->successful()
                ? ['ok' => true, 'balance' => $data['balance'] ?? $data]
                : ['ok' => false, 'error' => $data['message'] ?? ('Steadfast returned HTTP '.$response->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Best-effort read-only probe of recent Steadfast payments. */
    public function getPayments(?CourierAccount $account = null): array
    {
        $account = $account ?? $this->defaultAccount();
        $keys = $this->keysFor($account);
        if (empty($keys['api_key']) || empty($keys['secret_key'])) {
            return ['ok' => false, 'error' => 'steadfast_not_configured'];
        }

        try {
            $response = Http::withHeaders([
                'Api-Key' => $keys['api_key'],
                'Secret-Key' => $keys['secret_key'],
            ])->timeout(20)->get($this->baseUrlFor($account).'/get_payments');

            $data = $response->json() ?? [];

            return $response->successful()
                ? ['ok' => true, 'payments' => $data]
                : ['ok' => false, 'error' => $data['message'] ?? ('Steadfast returned HTTP '.$response->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** First active Steadfast courier account, if any. */
    protected function defaultAccount(): ?CourierAccount
    {
        try {
            return CourierAccount::where('provider', 'steadfast')->where('status', 1)->orderBy('id')->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Keys: account keys win, then env/config. */
    protected function keysFor(?CourierAccount $account): array
    {
        return [
            'api_key' => $account?->api_key ?: config('services.steadfast.api_key') ?: env('STEADFAST_API_KEY'),
            'secret_key' => $account?->secret_key ?: config('services.steadfast.secret_key') ?: env('STEADFAST_SECRET_KEY'),
        ];
    }

    protected function baseUrlFor(?CourierAccount $account): string
    {
        if ($account && ! empty($account->base_url)) {
            return rtrim((string) $account->base_url, '/');
        }

        return $this->baseUrl;
    }

    /** Validate an 11-digit BD mobile number; returns the digits or null. */
    protected function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) === 1 ? $digits : null;
    }

    /** Product codes for the note field, e.g. "TAN-001, TAN-002". */
    protected function productCodesNote(Order $order): string
    {
        try {
            $codes = DB::table('order_items')
                ->where('order_id', $order->id)
                ->pluck('snapshot_code')->all();

            return $codes === [] ? '' : implode(', ', $codes);
        } catch (\Throwable) {
            return '';
        }
    }

    /** Persist steadfast/courier fields on the order (model if available, else query builder). */
    protected function updateOrder(Order $order, array $attributes): void
    {
        try {
            DB::table('orders')->where('id', $order->id)->update($attributes);
            foreach ($attributes as $key => $value) {
                $order->{$key} = $value;
            }
        } catch (\Throwable $e) {
            Log::warning('SteadfastService could not update order', ['order_id' => $order->id ?? null, 'error' => $e->getMessage()]);
        }
    }
}
