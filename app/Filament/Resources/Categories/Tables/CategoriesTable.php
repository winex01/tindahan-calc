<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Support\Pin;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('products_count')->counts('products')->label('Products'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->schema([Pin::field()]),
            ]);
    }
}
