<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Support\Pin;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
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
                    ->state(fn (Product $record) => $record->cost === null ? null : $record->price - $record->cost)
                    ->money('PHP')
                    ->placeholder('—'),
                TextColumn::make('stock')->placeholder('Not counted'),
            ])
            ->filters([SelectFilter::make('category')->relationship('category', 'name')])
            ->recordActions([
                Action::make('restock')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (Product $record) => $record->stock !== null)
                    ->schema([
                        TextInput::make('quantity')->label('Pieces to add')->required()->integer()->minValue(1),
                        TextInput::make('cost')
                            ->label('New puhunan per piece (optional)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('₱')
                            ->live(onBlur: true),
                        Pin::field()
                            ->label('PIN (to change puhunan)')
                            ->visible(fn (Get $get) => Pin::isSet() && filled($get('cost'))),
                    ])
                    ->action(function (Product $record, array $data) {
                        $record->increment(
                            'stock',
                            (int) $data['quantity'],
                            filled($data['cost']) ? ['cost' => $data['cost']] : [],
                        );
                    })
                    ->successNotificationTitle('Stock added'),
                EditAction::make(),
                DeleteAction::make()->schema([Pin::field()]),
            ]);
    }
}
