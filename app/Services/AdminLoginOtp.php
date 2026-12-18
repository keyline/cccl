<?php

namespace App\Services;

use App\Mail\LoginVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AdminLoginOtp
{
    public const LIFETIME = 120;
    public const MAX_ATTEMPTS = 3;
    public bool $usedLocalFallback = false;

    public function issue(User $user): bool
    {
        $this->usedLocalFallback = false;
        if (in_array(config('mail.default'), ['log', 'array'], true) && ! $this->allowsLocalFallback()) {
            return false;
        }

        $code = (string) random_int(100000, 999999);
        $previous = $user->admin_otp_code;
        while ($code === $previous) {
            $code = (string) random_int(100000, 999999);
        }

        $user->forceFill([
            'admin_otp_code' => app()->environment('local', 'testing') ? $code : null,
            'admin_otp_hash' => $this->hash($user, $code),
            'admin_otp_expires_at' => now()->addSeconds(self::LIFETIME),
            'admin_otp_sent_at' => now(),
            'admin_otp_attempts' => 0,
        ])->save();

        if ($this->allowsLocalFallback() && in_array(config('mail.default'), ['log', 'array'], true) && ! app()->environment('testing')) {
            $this->usedLocalFallback = true;
            return true;
        }

        try {
            Mail::to($user->email)->send(new LoginVerificationCode($code, $user->name));
        } catch (\Throwable $error) {
            if (! app()->environment('testing')) report($error);
            if ($this->allowsLocalFallback()) {
                $this->usedLocalFallback = true;
                return true;
            }
            $this->clear($user);

            return false;
        }

        return true;
    }

    public function verify(int $userId, string $code): ?User
    {
        return DB::transaction(function () use ($userId, $code) {
            $user = User::query()->whereKey($userId)->lockForUpdate()->first();
            if (! $user || ! $user->is_active || ! $user->admin_otp_hash ||
                ! $user->admin_otp_expires_at || now()->greaterThanOrEqualTo($user->admin_otp_expires_at) ||
                $user->admin_otp_attempts >= self::MAX_ATTEMPTS) {
                return null;
            }

            if (! hash_equals($user->admin_otp_hash, $this->hash($user, $code))) {
                $user->admin_otp_attempts++;
                if ($user->admin_otp_attempts >= self::MAX_ATTEMPTS) {
                    $user->forceFill(['admin_otp_code' => null, 'admin_otp_hash' => null])->save();
                } else {
                    $user->save();
                }

                return null;
            }

            $this->clear($user);

            return $user;
        });
    }

    public function clear(User $user): void
    {
        $user->forceFill([
            'admin_otp_code' => null,
            'admin_otp_hash' => null,
            'admin_otp_expires_at' => null,
            'admin_otp_sent_at' => null,
            'admin_otp_attempts' => 0,
        ])->save();
    }

    private function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.':'.$code, (string) config('app.key'));
    }

    private function allowsLocalFallback(): bool
    {
        return app()->environment('local', 'testing') && config('admin.otp_database_preview');
    }
}
