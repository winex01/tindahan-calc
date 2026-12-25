<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Support\Pin;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('phone')->tel(),
            TextInput::make('credit_limit')
                ->label('Utang limit')
                ->numeric()
                ->minValue(0)
                ->prefix('₱')
                ->helperText('Leave empty for no limit')
                ->live(onBlur: true),
            Pin::field()
                ->label('PIN (to change utang limit)')
                ->visible(fn (string $operation, Get $get, ?Customer $record) => $operation === 'edit'
                    && $record
                    && Pin::isSet()
                    && Pin::changed($get('credit_limit'), $record->credit_limit)),
            Textarea::make('notes'),
        ]);
    }
}
