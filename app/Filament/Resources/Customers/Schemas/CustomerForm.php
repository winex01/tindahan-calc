<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
                ->helperText('Leave empty for no limit'),
            Textarea::make('notes'),
        ]);
    }
}
