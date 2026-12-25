<?php

namespace App\Filament\Widgets;

use App\Models\SaleItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BestSellers extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Best sellers')
            ->query(fn () => SaleItem::query()
                ->selectRaw('MIN(id) as id, product_id, MAX(product_name) as product_name, SUM(quantity) as sold, SUM(price * quantity) as sales')
                ->whereNotNull('product_id')
                ->whereHas('sale', fn (Builder $query) => $query->whereNull('voided_at'))
                ->groupBy('product_id'))
            ->defaultSort('sold', 'desc')
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('product_name')->label('Item'),
                TextColumn::make('sold'),
                TextColumn::make('sales')->money('PHP'),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->options(['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days'])
                    ->placeholder('All time')
                    ->default('7')
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $days) => $query->where('created_at', '>=', today()->subDays($days - 1)),
                    )),
            ])
            ->paginated([5, 10, 25]);
    }
}
