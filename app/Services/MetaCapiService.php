<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MetaCapiService — Meta Conversions API (server-side events).
 *
 * POST https://graph.facebook.com/{version}/{pixel}/events
 * with access_token (+ test_event_code when set).
 * Email / phone are sha256-hashed before sending.
 * Every event is stored in `meta_events`; per-order attribution rows in
 * `meta_attributions` carry capi_status / attempts / http_code.
 * Retryable on 429 / 5xx while attempts < 5.
 *
 * If pixel id or token is empty, returns ['ok' => false, 'error' => 'not_configured']
 * and never throws.
 */
class MetaCapiService
{
    public const MAX_ATTEMPTS = 5;

    protected string $version;

    public function __construct(?string $version = null)
    {
        $this->version = $version ?? (string) $this->setting('meta_api_version', 'v21.0');
    }

    /**
     * Send one Conversions API event.
     *
     * @return array{ok: bool, error?: string, retryable?: bool, http_code?: int, event_id?: string}
     */
    public function sendEvent(string $eventName, string $eventId, ?int $orderId = null, array $userData = [], array $customData = []): array
    {
        $pixel = (string) $this->setting('meta_pixel_id', '');
        $token = (string) $this->setting('meta_capi_token', '');

        if ($pixel === '' || $token === '') {
            Log::info('Meta CAPI not configured — event skipped', ['event' => $eventName, 'event_id' => $eventId]);

            return ['ok' => false, 'error' => 'not_configured', 'event_id' => $eventId];
        }

        $payload = [
            'event_name' => $eventName,
            'event_time' => time(),
            'event_id' => $eventId,
            'action_source' => 'website',
            'user_data' => $this->hashUserData($userData),
            'custom_data' => $customData,
        ];

        // Record the event first (event_id is unique — re-sending the same
        // id must not create a duplicate row).
        $this->storeEvent($eventName, $eventId, $orderId, $payload, 'queued');

        $url = "https://graph.facebook.com/{$this->version}/{$pixel}/events";
        $body = ['data' => [$payload], 'access_token' => $token];
        $testCode = (string) $this->setting('meta_test_event_code', '');
        if ($testCode !== '') {
            $body['test_event_code'] = $testCode;
        }

        try {
            $response = Http::timeout(20)->asForm()->post($url, $body);
            $httpCode = $response->status();
            $data = $response->json() ?? [];
            $retryable = $httpCode === 429 || $httpCode >= 500;

            if ($response->successful() && ! empty($data['events_received'])) {
                $this->storeEvent($eventName, $eventId, $orderId, $payload, 'sent');
                $this->updateAttribution($orderId, 'sent', $httpCode, null);

                return ['ok' => true, 'http_code' => $httpCode, 'event_id' => $eventId];
            }

            $message = $data['error']['message'] ?? $data['message'] ?? ('Meta returned HTTP '.$httpCode);
            $attempts = $this->incrementAttempts($orderId);
            $status = $retryable && $attempts < self::MAX_ATTEMPTS ? 'queued' : 'failed';
            $this->storeEvent($eventName, $eventId, $orderId, $payload, $status);
            $this->updateAttribution($orderId, $status === 'queued' ? 'retry' : 'failed', $httpCode, (string) $message);
            Log::warning('Meta CAPI event failed', ['event' => $eventName, 'event_id' => $eventId, 'http_code' => $httpCode, 'message' => $message]);

            return ['ok' => false, 'error' => (string) $message, 'retryable' => $retryable, 'http_code' => $httpCode, 'event_id' => $eventId];
        } catch (\Throwable $e) {
            Log::warning('Meta CAPI exception', ['event' => $eventName, 'event_id' => $eventId, 'error' => $e->getMessage()]);
            $attempts = $this->incrementAttempts($orderId);
            $status = $attempts < self::MAX_ATTEMPTS ? 'queued' : 'failed';
            $this->storeEvent($eventName, $eventId, $orderId, $payload, $status);
            $this->updateAttribution($orderId, $status === 'queued' ? 'retry' : 'failed', 0, $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage(), 'retryable' => true, 'http_code' => 0, 'event_id' => $eventId];
        }
    }

    /**
     * Send the Purchase event for an order.
     * Payload: value = order total, currency BDT, content_ids = product codes.
     */
    public function sendPurchase(Order $order): array
    {
        $items = [];
        $contentIds = [];
        try {
            $rows = DB::table('order_items')->where('order_id', $order->id)->get();
            foreach ($rows as $row) {
                $contentIds[] = (string) $row->snapshot_code;
                $items[] = [
                    'id' => (string) $row->snapshot_code,
                    'quantity' => (int) $row->quantity,
                    'item_price' => (float) $row->snapshot_price,
                ];
            }
        } catch (\Throwable) {
            // Contents are best-effort; the Purchase event still goes out.
        }

        $userData = [];
        if (! empty($order->phone)) {
            $userData['ph'] = (string) $order->phone;
        }
        // Email is not collected on this store; if a future order carries one,
        // hashUserData() will hash it — pass it through when present.
        if (! empty($order->email ?? null)) {
            $userData['em'] = (string) $order->email;
        }

        return $this->sendEvent(
            'Purchase',
            $this->purchaseEventId($order),
            (int) $order->id,
            $userData,
            [
                'value' => (float) ($order->total ?? 0),
                'currency' => 'BDT',
                'content_ids' => $contentIds,
                'contents' => $items,
                'content_type' => 'product',
            ]
        );
    }

    /** Deterministic event id so a Purchase is never double-counted: purchase-{order_id}-{first 8 of order_key}. */
    public function purchaseEventId(Order $order): string
    {
        return 'purchase-'.$order->id.'-'.substr((string) ($order->order_key ?? ''), 0, 8);
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** Hash PII the way Meta expects: lowercase + trim, then sha256. Phone is normalised to digits (880…) first. */
    protected function hashUserData(array $userData): array
    {
        $hashed = [];
        foreach ($userData as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $value = (string) $value;
            if ($key === 'em') {
                $hashed['em'] = hash('sha256', strtolower(trim($value)));
            } elseif ($key === 'ph') {
                $digits = preg_replace('/\D+/', '', $value) ?? '';
                if (str_starts_with($digits, '0')) {
                    $digits = '880'.substr($digits, 1);
                }
                $hashed['ph'] = hash('sha256', $digits);
            } else {
                // Already-hashed values (em/ph passed pre-hashed) and any
                // other user_data keys pass through unchanged.
                $hashed[$key] = $value;
            }
        }

        return $hashed;
    }

    protected function storeEvent(string $eventName, string $eventId, ?int $orderId, array $payload, string $status): void
    {
        try {
            DB::table('meta_events')->updateOrInsert(
                ['event_id' => $eventId],
                [
                    'event_name' => $eventName,
                    'order_id' => $orderId,
                    'payload' => json_encode($payload),
                    'status' => $status,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('MetaCapiService could not store meta_events row', ['event_id' => $eventId, 'error' => $e->getMessage()]);
        }
    }

    /** Bump attempts on the order's attribution row(s) and return the new count. */
    protected function incrementAttempts(?int $orderId): int
    {
        if ($orderId === null) {
            return 1;
        }
        try {
            $row = DB::table('meta_attributions')->where('order_id', $orderId)->orderByDesc('id')->first();
            if (! $row) {
                return 1;
            }
            $attempts = (int) $row->attempts + 1;
            DB::table('meta_attributions')->where('id', $row->id)->update(['attempts' => $attempts]);

            return $attempts;
        } catch (\Throwable) {
            return 1;
        }
    }

    protected function updateAttribution(?int $orderId, string $capiStatus, int $httpCode, ?string $message): void
    {
        if ($orderId === null) {
            return;
        }
        try {
            $row = DB::table('meta_attributions')->where('order_id', $orderId)->orderByDesc('id')->first();
            if (! $row) {
                return;
            }
            DB::table('meta_attributions')->where('id', $row->id)->update([
                'capi_status' => $capiStatus,
                'http_code' => $httpCode,
                'message' => $message,
            ]);
        } catch (\Throwable) {
            // Attribution update is best-effort.
        }
    }

    protected function setting(string $key, $default = null)
    {
        try {
            if (class_exists(\App\Models\Setting::class) && method_exists(\App\Models\Setting::class, 'get')) {
                return \App\Models\Setting::get($key, $default);
            }
            $value = DB::table('settings')->where('key', $key)->value('value');

            return $value === null ? $default : $value;
        } catch (\Throwable) {
            return $default;
        }
    }
}
