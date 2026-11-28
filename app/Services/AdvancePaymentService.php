<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AdvancePaymentService — advance-payment handling. STUB, DEFAULT OFF.
 *
 * `advance_auto_enabled` setting is 0 by default (see BUILD_SPEC.md).
 * Automatic verification is NOT implemented: verifyAuto() returns
 * ['ok' => false, 'error' => 'advance_auto_disabled'] while off, and
 * ['ok' => false, 'error' => 'advance_auto_not_configured'] if it were
 * ever switched on without a gateway.
 *
 * Do NOT fake a real gateway: no bKash / Nagad / SSLCommerz verification
 * is performed here. Real gateway integration is a BLOCKER (needs merchant
 * keys from the user). The manual path — staff records the last 4 digits
 * the customer sent — works regardless of the toggle.
 */
class AdvancePaymentService
{
    public function enabled(): bool
    {
        $value = $this->setting('advance_auto_enabled', 0);

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * Automatically verify an advance payment against a gateway transaction.
     * Disabled by default; never fakes a verification.
     *
     * @return array{ok: bool, error?: string, message?: string}
     */
    public function verifyAuto(Order $order, string $txnId): array
    {
        if (! $this->enabled()) {
            return ['ok' => false, 'error' => 'advance_auto_disabled', 'message' => 'Automatic advance-payment verification is switched off.'];
        }

        // No payment gateway is integrated yet. When merchant keys exist,
        // verify $txnId against the gateway's API here and, only on a real
        // confirmed match, set advance_payment_status = verified.
        Log::warning('AdvancePaymentService::verifyAuto called but no gateway is integrated.', ['order_id' => $order->id, 'txn_id' => $txnId]);

        return ['ok' => false, 'error' => 'advance_auto_not_configured', 'message' => 'No payment gateway is integrated yet.'];
    }

    /**
     * Manual path: record the last 4 digits of the advance payment the
     * customer sent. Sets advance_payment_status = pending and stamps
     * advance_payment_submitted_at so staff can verify it by hand.
     *
     * @return array{ok: bool, error?: string}
     */
    public function recordLast4(Order $order, string $last4): array
    {
        $last4 = preg_replace('/\D+/', '', $last4) ?? '';
        if (strlen($last4) !== 4) {
            return ['ok' => false, 'error' => 'Last 4 digits must be exactly 4 digits.'];
        }

        try {
            DB::table('orders')->where('id', $order->id)->update([
                'advance_payment_last4' => $last4,
                'advance_payment_status' => 'pending',
                'advance_payment_submitted_at' => now(),
            ]);
            $order->advance_payment_last4 = $last4;
            $order->advance_payment_status = 'pending';
            $order->advance_payment_submitted_at = now();

            return ['ok' => true];
        } catch (\Throwable $e) {
            Log::warning('AdvancePaymentService::recordLast4 failed', ['order_id' => $order->id ?? null, 'error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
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
