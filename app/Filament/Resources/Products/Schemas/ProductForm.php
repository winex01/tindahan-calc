<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Support\Pin;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('image')->image()->disk('public')->directory('products'),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('price')->required()->numeric()->minValue(0)->prefix('₱')->live(onBlur: true),
            TextInput::make('cost')->label('Puhunan (per piece)')->numeric()->minValue(0)->prefix('₱')->live(onBlur: true),
            Select::make('category_id')->relationship('category', 'name')->searchable()->preload(),
            TextInput::make('stock')->integer()->minValue(0)->helperText('Leave empty if not counted'),
            Toggle::make('is_active')->default(true),
            Pin::field()
                ->label('PIN (to change price or puhunan)')
                ->visible(fn (string $operation, Get $get, ?Product $record) => $operation === 'edit'
                    && $record
                    && Pin::isSet()
                    && (Pin::changed($get('price'), $record->price) || Pin::changed($get('cost'), $record->cost))),
        ]);
    }
}
