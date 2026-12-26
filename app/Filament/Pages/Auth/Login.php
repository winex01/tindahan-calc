<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\Pin;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (! User::exists()) {
            $this->redirect(Filament::getRegistrationUrl());

            return;
        }

        parent::mount();
    }

    public function getSubheading(): string | Htmlable | null
    {
        return new HtmlString($this->recoverAction->toHtml());
    }

    public function recoverAction(): Action
    {
        return Action::make('recover')
            ->label('Forgot password?')
            ->color('gray')
            ->schema([
                TextInput::make('email')->email()->required(),
                TextInput::make('code')->label('Recovery code')->required(),
                TextInput::make('new_password')->password()->required()->minLength(8),
                TextInput::make('new_password_confirmation')->password()->required()->same('new_password'),
                ...Pin::newPinFields(),
            ])
            ->action(function (array $data, Action $action) {
                $key = 'recover:' . request()->ip();

                if (RateLimiter::tooManyAttempts($key, 5)) {
                    Notification::make()->danger()->title('Too many tries. Wait a minute.')->send();
                    $action->halt();
                }

                $user = User::where('email', $data['email'])->first();

                if (! $user || ! Hash::check(strtoupper(trim($data['code'])), (string) $user->recovery_code)) {
                    RateLimiter::hit($key, 60);
                    Notification::make()->danger()->title('Wrong email or recovery code.')->send();
                    $action->halt();
                }

                RateLimiter::clear($key);
                $user->forceFill(['password' => Hash::make($data['new_password'])])->save();
                $code = Pin::save($data['new_pin'], $user);

                Notification::make()
                    ->success()
                    ->title("Password reset. New recovery code: {$code}")
                    ->body('Write it down now, then log in.')
                    ->persistent()
                    ->send();
            });
    }
}
