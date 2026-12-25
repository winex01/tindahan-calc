<x-filament-panels::page>
    <div x-data="{ open: false }" style="border:1px solid #8884; border-radius:12px; padding:12px;">
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open"
            style="display:flex; justify-content:space-between; width:100%; gap:8px;">
            <span x-show="! open">Today's sales: <strong>₱{{ number_format($todayTotal, 2) }}</strong></span>
            <strong x-show="open" x-cloak>Today's breakdown</strong>
            <span x-text="open ? '▲' : '▼'">▼</span>
        </button>

        <div x-show="open" x-cloak style="display:grid; gap:4px; margin-top:12px;">
            <div style="display:flex; justify-content:space-between;">
                <span>Cash sales</span>
                <span>₱{{ number_format($todayCash, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span>Utang sales</span>
                <span>₱{{ number_format($todayUtang, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; font-weight:bold;">
                <span>Total sales</span>
                <span>₱{{ number_format($todayTotal, 2) }}</span>
            </div>
            <hr>
            <div style="display:flex; justify-content:space-between;">
                <span>Utang payments received</span>
                <span>₱{{ number_format($todayPayments, 2) }}</span>
            </div>

            <div style="display:flex; justify-content:space-between; font-weight:bold;">
                <span>Cash collected</span>
                <span>₱{{ number_format($cashCollected, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span>Expenses</span>
                <span>−₱{{ number_format($todayExpenses, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; font-weight:bold;">
                <span>Cash after expenses</span>
                <span>₱{{ number_format($cashLeft, 2) }}</span>
            </div>

        </div>
    </div>

    <x-filament::input.wrapper>
        <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Search item" />
    </x-filament::input.wrapper>

    {{ $this->filterForm }}

    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(100px,1fr)); gap:8px;">
        @foreach ($products as $product)
            <button type="button" wire:key="product-{{ $product->id }}" wire:click="add({{ $product->id }})"
                style="border:1px solid #8884; border-radius:10px; padding:8px; text-align:center;">
                @if ($product->image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                        alt="" style="width:100%; height:80px; object-fit:cover; border-radius:6px;">
                @endif
                <div>{{ $product->name }}</div>
                <strong>₱{{ number_format($product->price, 2) }}</strong>
            </button>
        @endforeach
    </div>

    <x-filament::pagination :paginator="$products" />

    <x-filament::section heading="Cart">
        @forelse ($cart as $key => $item)
            <div wire:key="cart-{{ $key }}" style="display:flex; justify-content:space-between; gap:8px; margin-bottom:8px;">
                <span>{{ $item['product_name'] }} × {{ $item['quantity'] }}</span>
                <span>
                    ₱{{ number_format($item['price'] * $item['quantity'], 2) }}
                    <x-filament::button size="xs" color="gray" wire:click="decrease('{{ $key }}')">−</x-filament::button>
                    @if ($item['product_id'])
                        <x-filament::button size="xs" color="gray" wire:click="add({{ $item['product_id'] }})">+</x-filament::button>
                    @endif
                </span>
            </div>
        @empty
            <div>Tap an item to add it.</div>
        @endforelse

        <h2 style="font-size:1.5rem; font-weight:bold; margin:12px 0;">Total: ₱{{ number_format($this->total(), 2) }}</h2>

        <div style="display:grid; gap:8px;">
            <x-filament::input.wrapper>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="otherName" placeholder="Description (optional)" />
                </x-filament::input.wrapper>
                <x-filament::input type="number" step="0.01" wire:model="otherAmount" placeholder="Other amount" />
            </x-filament::input.wrapper>
            <x-filament::button color="gray" wire:click="addOther">Add other amount</x-filament::button>

            <div style="display:flex; gap:24px;">
                <label style="display:flex; align-items:center; gap:6px;">
                    <x-filament::input.radio wire:model.live="paymentType" value="cash" />
                    Cash
                </label>
                <label style="display:flex; align-items:center; gap:6px;">
                    <x-filament::input.radio wire:model.live="paymentType" value="utang" />
                    Utang
                </label>
            </div>

            @if ($paymentType === 'cash')
                <div wire:key="pay-cash" style="display:grid; gap:8px;">
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <x-filament::button size="sm" color="gray" wire:click="quickCash">Exact</x-filament::button>
                        @foreach ([20, 50, 100, 200, 500, 1000] as $amount)
                            <x-filament::button size="sm" color="gray" wire:key="quick-{{ $amount }}" wire:click="quickCash({{ $amount }})">
                                ₱{{ number_format($amount) }}
                            </x-filament::button>
                        @endforeach
                    </div>

                    <x-filament::input.wrapper>
                        <x-filament::input type="number" step="0.01" wire:model="cash" placeholder="Cash received" />
                    </x-filament::input.wrapper>
                    <x-filament::button wire:click="checkout('cash')">Pay cash</x-filament::button>
                </div>
            @else
                <div wire:key="pay-utang" style="display:grid; gap:8px;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="customerId">
                            <option value="">Select customer</option>
                            @foreach ($customers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    <x-filament::button color="info" wire:click="checkout('utang')">Save as utang</x-filament::button>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
