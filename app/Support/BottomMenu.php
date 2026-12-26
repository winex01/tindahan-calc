<?php

namespace App\Support;

use App\Filament\Pages\Sell;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Sales\SaleResource;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

class BottomMenu
{
    // key => [label, class, icon, route]
    public static function all(): array
    {
        return [
            'sell' => ['Sell', Sell::class, Heroicon::OutlinedShoppingCart, 'filament.app.pages.sell'],
            'home' => ['Home', Dashboard::class, Heroicon::OutlinedHome, 'filament.app.pages.dashboard'],
            'products' => ['Products', ProductResource::class, Heroicon::OutlinedCube, 'filament.app.resources.products.*'],
            'categories' => ['Categories', CategoryResource::class, Heroicon::OutlinedTag, 'filament.app.resources.categories.*'],
            'customers' => ['Customers', CustomerResource::class, Heroicon::OutlinedUsers, 'filament.app.resources.customers.*'],
            'sales' => ['Sales', SaleResource::class, Heroicon::OutlinedReceiptPercent, 'filament.app.resources.sales.*'],
            'expenses' => ['Expenses', ExpenseResource::class, Heroicon::OutlinedBanknotes, 'filament.app.resources.expenses.*'],
            'settings' => ['Settings', Settings::class, Heroicon::OutlinedCog6Tooth, 'filament.app.pages.settings'],
        ];
    }

    public static function options(): array
    {
        return array_map(fn (array $item) => $item[0], self::all());
    }

    public static function selected(): array
    {
        $saved = json_decode((string) auth()->user()?->bottom_menu, true);

        return $saved ?: ['sell', 'home', 'products', 'customers', 'sales'];
    }

    public static function save(array $keys): void
    {
        auth()->user()->forceFill(['bottom_menu' => json_encode(array_values($keys))])->save();
    }

    public static function items(): array
    {
        $all = self::all();

        return array_values(array_filter(array_map(fn (string $key) => $all[$key] ?? null, self::selected())));
    }
}
