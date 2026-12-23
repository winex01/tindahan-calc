<x-filament-panels::page>
    <div>Today's sales: <strong>₱{{ number_format($todayTotal, 2) }}</strong></div>

    <x-filament::input.wrapper>
        <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Search item" />
    </x-filament::input.wrapper>

    <x-filament::input.wrapper>
        <x-filament::input.select wire:model.live="categoryId">
            <option value="">All categories</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>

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
                    <x-filament::button color="warning" wire:click="checkout('utang')">Save as utang</x-filament::button>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
