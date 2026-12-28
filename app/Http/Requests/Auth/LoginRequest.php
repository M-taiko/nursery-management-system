<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use App\Tenancy\NurseryMembership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // An email address or a phone number, whichever the account signs in with.
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->credentials(), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = Auth::user();
        $nurseryIds = app(NurseryMembership::class)->nurseryIds($user);

        // An account that belongs to no nursery has nowhere to work. (Platform
        // owners work on the platform itself.)
        if (! $user->is_super_admin && $nurseryIds->isEmpty() && $user->tenant_id === null) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب غير مرتبط بأي روضة — تواصل مع إدارة النظام.',
            ]);
        }

        // One nursery: straight into it. Several: the next page asks which one.
        $this->merge(['nursery_count' => $nurseryIds->count()]);
    }

    /**
     * The columns the typed identifier is looked up by: an email address as
     * typed, a phone number by the one account that holds it.
     *
     * @return array<string, mixed>
     */
    private function credentials(): array
    {
        $identifier = $this->string('email')->trim()->lower()->value();
        $password = $this->string('password')->value();

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            return ['email' => $identifier, 'password' => $password];
        }

        // Several accounts spelling one number is not resolved by guessing: none is offered.
        $matches = User::withoutGlobalScopes(['tenant', 'branch'])
            ->where('phone', 'like', '%' . substr(PhoneNumber::digits($identifier), -10))
            ->get(['id', 'phone'])
            ->filter(fn (User $user) => PhoneNumber::matches($user->phone, $identifier));

        return ['id' => $matches->count() === 1 ? $matches->first()->id : null, 'password' => $password];
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
