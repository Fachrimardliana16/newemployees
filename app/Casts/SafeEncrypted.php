<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Drop-in safe replacement for Laravel's 'encrypted' string cast.
 *
 * Prevents HTTP 500 DecryptException crashes on shared hosting / migrated databases
 * when a column contains legacy plaintext or ciphertext encrypted with a different APP_KEY.
 */
class SafeEncrypted implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $raw = (string) $value;

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            // If it looks like a Laravel encrypted JSON envelope from another APP_KEY,
            // return null instead of leaking base64 ciphertext or throwing HTTP 500.
            if ($this->looksLikeEncryptedPayload($raw)) {
                return null;
            }

            // Legacy unencrypted plaintext value — return safely so UI & edits keep working.
            return $raw;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Crypt::encryptString((string) $value);
    }

    private function looksLikeEncryptedPayload(string $value): bool
    {
        if (! str_starts_with($value, 'eyJ')) {
            return false;
        }

        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'])
            && is_string($payload['iv'])
            && is_string($payload['value']);
    }
}
