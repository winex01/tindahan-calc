<?php

namespace App\Filament\Pages;

use App\Support\Backup;
use App\Support\BottomMenu;
use App\Support\Pin;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static ?int $navigationSort = 7;

    public ?array $menuData = [];
    public ?array $pinData = [];
    public ?array $storeData = [];

    public function mount(): void
    {
        $this->menuForm->fill(['items' => BottomMenu::selected()]);
        $this->pinForm->fill();
        $this->storeForm->fill([
            'store_name' => auth()->user()->store_name,
            'logo' => auth()->user()->logo,
        ]);
    }

    public function storeForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('storeData')
            ->components([
                Section::make('Store')
                    ->schema([
                        FileUpload::make('logo')
                            ->label('Store logo')
                            ->image()
                            ->avatar()
                            ->disk('public')
                            ->directory('logos')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(2048),

                        TextInput::make('store_name')
                            ->label('Store name')
                            ->placeholder(config('app.name'))
                            ->maxLength(50),
                    ])
                    ->footerActions([
                        Action::make('saveStore')
                            ->label('Save')
                            ->action(function () {
                                auth()->user()->forceFill($this->storeForm->getState())->save();

                                Notification::make()->success()->title('Store saved')->send();

                                $this->redirect(static::getUrl());
                            }),
                    ]),
            ]);
    }

    public function menuForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('menuData')
            ->components([
                Section::make('Bottom menu')
                    ->description('Choose up to 5. The first one is leftmost.')
                    ->schema([
                        Select::make('items')
                            ->hiddenLabel()
                            ->options(BottomMenu::options())
                            ->multiple()
                            ->reorderable()
                            ->required()
                            ->maxItems(5),
                    ])
                    ->footerActions([
                        Action::make('saveMenu')
                            ->label('Save')
                            ->action(function () {
                                BottomMenu::save($this->menuForm->getState()['items']);
                                $this->menuSaved('Bottom menu saved');
                            }),
                        Action::make('resetMenu')
                            ->label('Reset to default')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->action(function () {
                                auth()->user()->forceFill(['bottom_menu' => null])->save();
                                $this->menuSaved('Bottom menu reset');
                            }),
                    ]),
            ]);
    }

    public function pinForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('pinData')
            ->components([
                Section::make('Security')
                    ->description(fn () => Pin::isSet()
                        ? 'Change your PIN.'
                        : 'Set a PIN to protect voiding, deleting and price changes.')
                    ->schema([
                        Pin::field()->label('Current PIN'),
                        TextInput::make('password')
                            ->label('Account password')
                            ->password()
                            ->required()
                            ->currentPassword()
                            ->visible(fn () => ! Pin::isSet()),
                        ...Pin::newPinFields(),
                    ])
                    ->footerActions([
                        Action::make('savePin')
                            ->label(fn () => Pin::isSet() ? 'Change PIN' : 'Set PIN')
                            ->action(function () {
                                $code = Pin::save($this->pinForm->getState()['new_pin']);
                                $this->pinForm->fill();
                                $this->showCode($code);
                            }),
                        $this->forgotPin(),
                    ]),
            ]);
    }

    public function backupForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Backup')
                ->description('Save a copy outside this device. Keep it private.')
                ->footerActions([
                    Action::make('backup')
                        ->label('Download backup')
                        ->action(fn () => response()->download(Backup::create())->deleteFileAfterSend()),
                    Action::make('restore')
                        ->label('Restore')
                        ->color('danger')
                        ->modalDescription('This replaces all current data with the backup.')
                        ->schema([
                            FileUpload::make('file')
                                ->label('Backup file (.zip)')
                                ->disk('local')
                                ->directory('restores')
                                ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                                ->required(),
                            Pin::field(),
                        ])
                        ->action(function (array $data) {
                            try {
                                Backup::restore(Storage::disk('local')->path($data['file']));
                            } catch (RuntimeException $e) {
                                Notification::make()->danger()->title($e->getMessage())->send();

                                return;
                            } finally {
                                Storage::disk('local')->delete($data['file']);
                            }

                            Filament::auth()->logout();
                            session()->invalidate();

                            Notification::make()->success()->title('Backup restored. Log in again.')->send();

                            $this->redirect(Filament::getLoginUrl());
                        }),
                ]),
        ]);
    }

    protected function forgotPin(): Action
    {
        return Action::make('forgotPin')
            ->label('Forgot PIN?')
            ->color('gray')
            ->visible(fn () => Pin::isSet())
            ->schema([
                Radio::make('method')
                    ->label('Verify with')
                    ->options(['password' => 'Account password', 'code' => 'Recovery code'])
                    ->default('password')
                    ->required()
                    ->live(),
                TextInput::make('password')
                    ->label('Account password')
                    ->password()
                    ->required()
                    ->currentPassword()
                    ->visible(fn (Get $get) => $get('method') === 'password'),
                TextInput::make('code')
                    ->label('Recovery code')
                    ->required()
                    ->visible(fn (Get $get) => $get('method') === 'code')
                    ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                        if ($error = Pin::check(strtoupper(trim($value)), 'recovery_code')) {
                            $fail($error);
                        }
                    }),
                ...Pin::newPinFields(),
                TextInput::make('new_password')
                    ->label('New password')
                    ->password()
                    ->required()
                    ->minLength(8)
                    ->visible(fn (Get $get) => $get('method') === 'code'),
                TextInput::make('new_password_confirmation')
                    ->label('Repeat new password')
                    ->password()
                    ->required()
                    ->same('new_password')
                    ->visible(fn (Get $get) => $get('method') === 'code'),
            ])
            ->action(function (array $data) {
                if (filled($data['new_password'] ?? null)) {
                    $hash = Hash::make($data['new_password']);
                    auth()->user()->forceFill(['password' => $hash])->save();

                    // Keeps the user logged in after the password changes
                    session()->put(['password_hash_' . Filament::getAuthGuard() => $hash]);
                }

                $this->showCode(Pin::save($data['new_pin']));
            });
    }

    protected function menuSaved(string $message): void
    {
        Notification::make()->success()->title($message)->send();

        $this->redirect(static::getUrl());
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
