<?php

namespace App\Services;

use App\DataTransferObjects\Auth\LoginData;
use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Sign-in with shared tdh_user credentials, limited to active people with a DMS role. */
class AuthenticationService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(private readonly AuditService $audit)
    {
    }

    public function login(LoginData $data): void
    {
        $key = Str::transliterate(Str::lower(trim($data->username)) . '|' . $data->ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            $this->refuse(trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]));
        }

        $credentials = ['username' => $data->username, 'password' => $data->password, 'status' => '1'];

        // No remember-me: that token is shared with other hospital systems.
        // The typed username is not logged; people sometimes type a password there.
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->audit->record(AuditAction::LoginFailed, null);

            $this->refuse(trans('auth.failed'));
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();

        if ($user->role === null) {
            $this->audit->record(AuditAction::LoginRefused, $user);

            $this->refuse('Your hospital account has no access to this system. Please contact the system administrator.');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $this->audit->record(AuditAction::LoggedIn, $user);
    }

    public function logout(User $user): void
    {
        $this->audit->record(AuditAction::LoggedOut, $user);
        Auth::guard('web')->logout();
    }

    private function refuse(string $message)
    {
        throw ValidationException::withMessages(['username' => $message]);
    }
}
