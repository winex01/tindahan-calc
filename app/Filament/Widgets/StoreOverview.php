<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $sales = Sale::whereDate('created_at', today())->whereNull('voided_at')->sum('total');

        $tubo = SaleItem::whereNotNull('cost')
            ->whereHas('sale', fn ($q) => $q->whereDate('created_at', today())->whereNull('voided_at'))
            ->get()
            ->sum(fn ($item) => ($item->price - $item->cost) * $item->quantity);

        $unpaid = Customer::all()->sum(fn ($customer) => max(0, $customer->balance));

        return [
            Stat::make("Today's sales", '₱' . number_format($sales, 2)),
            Stat::make("Today's tubo", '₱' . number_format($tubo, 2))
                ->description('Only items with puhunan, including utang'),
            Stat::make('Unpaid utang', '₱' . number_format($unpaid, 2))
                ->color('warning'),
        ];
    }
}
