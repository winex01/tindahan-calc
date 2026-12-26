<?php

namespace App\Filament\Pages;

use App\Support\BottomMenu;
use App\Support\Pin;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static ?int $navigationSort = 7;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetMenu')
                ->label('Reset menu')
                ->color('gray')
                ->requiresConfirmation()
                ->action(function () {
                    auth()->user()->forceFill(['bottom_menu' => null])->save();

                    $this->redirect(static::getUrl());
                }),

            Action::make('bottomMenu')
                ->label('Bottom menu')
                ->fillForm(fn () => ['items' => BottomMenu::selected()])
                ->schema([
                    Select::make('items')
                        ->label('Menus (first is leftmost)')
                        ->options(BottomMenu::options())
                        ->multiple()
                        ->reorderable()
                        ->required()
                        ->maxItems(5),
                ])
                ->action(function (array $data) {
                    BottomMenu::save($data['items']);

                    Notification::make()->success()->title('Bottom menu saved')->send();

                    $this->redirect(static::getUrl());
                }),

            Action::make('setPin')
                ->label(fn () => Pin::isSet() ? 'Change PIN' : 'Set PIN')
                ->schema([
                    Pin::field()->label('Current PIN'),
                    TextInput::make('password')->label('Account password')
                        ->password()->required()->currentPassword()
                        ->visible(fn () => ! Pin::isSet()),
                    ...Pin::newPinFields(),
                ])
                ->action(fn (array $data) => $this->showCode(Pin::save($data['new_pin']))),

            Action::make('forgotPin')
                ->label('Forgot PIN')
                ->color('gray')
                ->visible(fn () => Pin::isSet())
                ->schema([
                    TextInput::make('password')->label('Account password')
                        ->password()->required()->currentPassword(),
                    ...Pin::newPinFields(),
                ])
                ->action(fn (array $data) => $this->showCode(Pin::save($data['new_pin']))),

            Action::make('recover')
                ->label('Use recovery code')
                ->color('gray')
                ->visible(fn () => Pin::isSet())
                ->schema([
                    TextInput::make('code')->label('Recovery code')->required()
                        ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                            if ($error = Pin::check(strtoupper(trim($value)), 'recovery_code')) {
                                $fail($error);
                            }
                        }),
                    ...Pin::newPinFields(),
                    TextInput::make('new_password')->password()->required()->minLength(8),
                    TextInput::make('new_password_confirmation')->password()->required()->same('new_password'),
                ])
                ->action(function (array $data) {
                    auth()->user()->forceFill(['password' => Hash::make($data['new_password'])])->save();
                    $this->showCode(Pin::save($data['new_pin']));
                }),
        ];
    }

    protected function showCode(string $code): void
    {
        Notification::make()
            ->success()
            ->title("PIN saved. Recovery code: {$code}")
            ->body('Write it down now. It will not be shown again.')
            ->persistent()
            ->send();
    }
}
