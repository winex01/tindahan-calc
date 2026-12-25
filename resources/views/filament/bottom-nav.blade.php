@auth
    @php
        $items = [
            ['Sell', \App\Filament\Pages\Sell::getUrl(), \Filament\Support\Icons\Heroicon::OutlinedShoppingCart, 'filament.app.pages.sell'],
            ['Home', \Filament\Pages\Dashboard::getUrl(), \Filament\Support\Icons\Heroicon::OutlinedHome, 'filament.app.pages.dashboard'],
            ['Products', \App\Filament\Resources\Products\ProductResource::getUrl(), \Filament\Support\Icons\Heroicon::OutlinedCube, 'filament.app.resources.products.*'],
            ['Customers', \App\Filament\Resources\Customers\CustomerResource::getUrl(), \Filament\Support\Icons\Heroicon::OutlinedUsers, 'filament.app.resources.customers.*'],
            ['Sales', \App\Filament\Resources\Sales\SaleResource::getUrl(), \Filament\Support\Icons\Heroicon::OutlinedReceiptPercent, 'filament.app.resources.sales.*'],
        ];
    @endphp

    <style>
        .bottom-nav {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 20;
            display: flex; background: #fff; border-top: 1px solid #8884;
            padding: 6px 0 calc(6px + env(safe-area-inset-bottom, 0px));
        }
        .dark .bottom-nav { background: #18181b; }
        .bottom-nav a {
            flex: 1; display: flex; flex-direction: column; align-items: center;
            gap: 2px; font-size: 11px; opacity: .65;
        }
        .bottom-nav a.active { opacity: 1; color: #059669; font-weight: 600; }
        .bottom-nav svg { width: 22px; height: 22px; }
        body { padding-bottom: 70px; }

        @media (min-width: 1024px) {
            .bottom-nav { display: none; }
            body { padding-bottom: 0; }
        }
    </style>

    <nav class="bottom-nav">
        @foreach ($items as [$label, $url, $icon, $route])
            <a href="{{ $url }}" wire:navigate @class(['active' => request()->routeIs($route)])>
                <x-filament::icon :icon="$icon" />
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
@endauth
