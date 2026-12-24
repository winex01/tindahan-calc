<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->disk('public'),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('price')->money('PHP')->sortable(),
                TextColumn::make('cost')->label('Puhunan')->money('PHP')->placeholder('—'),
                TextColumn::make('tubo')
                    ->state(fn ($record) => $record->cost === null ? null : $record->price - $record->cost)
                    ->money('PHP')
                    ->placeholder('—'),
                TextColumn::make('stock')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('category')->relationship('category', 'name')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
