<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock (5 or less)')
            ->query(fn () => Product::query()
                ->where('is_active', true)
                ->whereNotNull('stock')
                ->where('stock', '<=', 5))
            ->defaultSort('stock')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('stock')->badge()->color('danger'),
            ]);
    }
}
