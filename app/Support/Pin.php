<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Pin
{
    public static function isSet(): bool
    {
        return filled(auth()->user()?->pin);
    }

    public static function check(string $value, string $column = 'pin'): ?string
    {
        $key = 'pin:' . auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return 'Too many tries. Wait ' . RateLimiter::availableIn($key) . ' seconds.';
        }

        if (! Hash::check($value, (string) auth()->user()->{$column})) {
            RateLimiter::hit($key, 60);
            return 'Wrong code.';
        }

        RateLimiter::clear($key);
        return null;
    }

    public static function field(): TextInput
    {
        return TextInput::make('pin')
            ->label('PIN')
            ->password()
            ->inputMode('numeric')
            ->required()
            ->visible(fn () => self::isSet())
            ->dehydrated(false)
            ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                if ($error = self::check((string) $value)) {
                    $fail($error);
                }
            });
    }

    public static function newPinFields(): array
    {
        return [
            TextInput::make('new_pin')->label('New PIN (4 to 6 digits)')
                ->password()->inputMode('numeric')->required()->regex('/^\d{4,6}$/'),
            TextInput::make('new_pin_confirmation')->label('Repeat new PIN')
                ->password()->inputMode('numeric')->required()->same('new_pin'),
        ];
    }

    public static function save(string $pin, ?User $user = null): string
    {
        $code = strtoupper(Str::random(10));

        ($user ?? auth()->user())->forceFill([
            'pin' => Hash::make($pin),
            'recovery_code' => Hash::make($code),
        ])->save();

        return $code;
    }

    public static function changed(mixed $new, mixed $old): bool
    {
        return filled($new) !== filled($old) || (filled($new) && (float) $new !== (float) $old);
    }
}
