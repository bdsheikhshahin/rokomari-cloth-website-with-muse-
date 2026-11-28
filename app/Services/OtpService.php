<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * OtpService — phone OTP verification. STUB, DEFAULT OFF.
 *
 * `otp_enabled` setting is 0 by default (see BUILD_SPEC.md). While off,
 * send() returns ['ok' => false, 'error' => 'otp_disabled'] and verify()
 * returns false — checkout must not depend on OTP until it is switched on.
 *
 * SMS PROVIDER HOOK (future work — do not wire a real provider here):
 *   When otp_enabled is turned on, plug a provider in inside send() /
 *   verify() below — e.g. an SMS gateway HTTP call that sends a 6-digit
 *   code and stores its hash + expiry (e.g. in cache keyed by phone).
 *   The provider credentials are a BLOCKER: they need real merchant /
 *   gateway keys from the user and must never be invented or hard-coded.
 */
class OtpService
{
    public function enabled(): bool
    {
        $value = $this->setting('otp_enabled', 0);

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * Send an OTP to a phone number.
     *
     * @return array{ok: bool, error?: string, message?: string}
     */
    public function send(string $phone): array
    {
        if (! $this->enabled()) {
            return ['ok' => false, 'error' => 'otp_disabled', 'message' => 'Phone OTP is switched off.'];
        }

        // --- SMS PROVIDER HOOK ---
        // No provider is configured yet. When one is chosen, generate a
        // 6-digit code here, store hash + expiry in cache keyed by the
        // normalised phone, and send it via the provider's API.
        Log::warning('OtpService::send called but no SMS provider is configured.', ['phone' => $phone]);

        return ['ok' => false, 'error' => 'otp_not_configured', 'message' => 'No SMS provider is configured yet.'];
    }

    /** Verify an OTP code for a phone number. False while OTP is off. */
    public function verify(string $phone, string $code): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        // --- SMS PROVIDER HOOK ---
        // When a provider is wired in, compare $code against the stored
        // hash for this phone (constant-time) and check it has not expired.
        Log::warning('OtpService::verify called but no SMS provider is configured.', ['phone' => $phone]);

        return false;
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
