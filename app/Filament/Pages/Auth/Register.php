<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\Pin;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class Register extends BaseRegister
{
    public function mount(): void
    {
        if (User::exists()) {
            $this->redirect(Filament::getLoginUrl());

            return;
        }

        parent::mount();
    }

    public function getHeading(): string | Htmlable
    {
        return 'Set up your store';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('store_name')->label('Store name (optional)')->maxLength(50),
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            ...Pin::newPinFields(),
        ]);
    }

    protected function handleRegistration(array $data): Model
    {
        abort_if(User::exists(), 403);

        $user = User::create(Arr::only($data, ['name', 'email', 'password']));
        $user->forceFill(['store_name' => $data['store_name'] ?? null])->save();
        $code = Pin::save($data['new_pin'], $user);

        Notification::make()
            ->success()
            ->title("Recovery code: {$code}")
            ->body('Write it down now. It will not be shown again.')
            ->persistent()
            ->send();

        return $user;
    }
}
