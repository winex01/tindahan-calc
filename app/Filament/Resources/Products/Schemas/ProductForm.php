<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image')->image()->disk('public')->directory('products'),
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('price')->required()->numeric()->minValue(0)->prefix('₱'),
                TextInput::make('cost')->label('Puhunan (per piece)')->numeric()->minValue(0)->prefix('₱'),
                Select::make('category_id')->relationship('category', 'name')->searchable()->preload(),
                TextInput::make('stock')->integer()->minValue(0)->helperText('Leave empty if not counted'),
                Toggle::make('is_active')->default(true),
            ]);
    }
}
