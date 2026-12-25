<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\UtangPayment;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class Sell extends Page
{
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.sell';

    public string $search = '';
    public ?string $categoryId = null;
    public array $cart = [];
    public $otherAmount = '';
    public string $otherName = '';
    public $cash = '';
    public string $customerId = '';
    public string $paymentType = 'cash';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage();
    }

    public function add(int $id): void
    {
        $product = Product::findOrFail($id);
        $key = "p{$id}";
        $qty = ($this->cart[$key]['quantity'] ?? 0) + 1;

        if ($product->stock !== null && $qty > $product->stock) {
            $this->warn('Not enough stock');
            return;
        }

        $this->cart[$key] = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => (float) $product->price,
            'cost' => $product->cost === null ? null : (float) $product->cost,
            'quantity' => $qty,
        ];
    }

    public function quickCash(?int $amount = null): void
    {
        $this->cash = $amount ?? $this->total();
    }

    public function addOther(): void
    {
        if (! is_numeric($this->otherAmount) || $this->otherAmount <= 0) {
            $this->warn('Enter a valid amount');
            return;
        }

        $name = trim($this->otherName);

        $this->cart[uniqid('o')] = [
            'product_id' => null,
            'product_name' => $name === '' ? 'Other' : 'Other: ' . mb_substr($name, 0, 100),
            'price' => round((float) $this->otherAmount, 2),
            'quantity' => 1,
        ];

        $this->reset('otherAmount', 'otherName');
    }

    public function decrease(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        if (--$this->cart[$key]['quantity'] < 1) {
            unset($this->cart[$key]);
        }
    }

    public function total(): float
    {
        return round(collect($this->cart)->sum(fn ($i) => $i['price'] * $i['quantity']), 2);
    }

    public function checkout(string $type): void
    {
        $total = $this->total();

        if (! $this->cart) {
            $this->warn('Cart is empty');
            return;
        }

        if ($type === 'cash' && (! is_numeric($this->cash) || $this->cash < $total)) {
            $this->warn('Cash is not enough');
            return;
        }

        if ($type === 'utang' && ! $this->customerId) {
            $this->warn('Choose a customer');
            return;
        }

        if ($type === 'utang') {
            $customer = Customer::findOrFail($this->customerId);

            if ($customer->credit_limit !== null && round($customer->balance + $total, 2) > $customer->credit_limit) {
                $this->warn('Over the utang limit');
                return;
            }
        }

        $change = $type === 'cash' ? round($this->cash - $total, 2) : 0;

        DB::transaction(function () use ($type, $total, $change) {
            $sale = Sale::create([
                'customer_id' => $type === 'utang' ? $this->customerId : null,
                'payment_type' => $type,
                'total' => $total,
                'cash_received' => $type === 'cash' ? $this->cash : 0,
                'change' => $change,
            ]);

            foreach ($this->cart as $item) {
                $sale->items()->create($item);

                if ($item['product_id']) {
                    Product::whereKey($item['product_id'])
                        ->whereNotNull('stock')
                        ->decrement('stock', $item['quantity']);
                }
            }
        });

        $this->reset('cart', 'cash', 'customerId');

        Notification::make()
            ->success()
            ->title($type === 'cash' ? 'Sukli: ₱' . number_format($change, 2) : 'Saved to utang')
            ->persistent()
            ->send();
    }

    protected function warn(string $message): void
    {
        Notification::make()->warning()->title($message)->send();
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('categoryId')
                ->hiddenLabel()
                ->placeholder('All categories')
                ->options(Category::orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->live(),
        ]);
    }

    protected function getViewData(): array
    {
        return [
            'products' => Product::where('is_active', true)
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
                ->orderBy('name')
                ->paginate(9),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'customers' => Customer::orderBy('name')->pluck('name', 'id'),
            'todayCash' => $cashToday = Sale::whereDate('created_at', today())->whereNull('voided_at')->where('payment_type', 'cash')->sum('total'),
            'todayUtang' => $utangToday = Sale::whereDate('created_at', today())->whereNull('voided_at')->where('payment_type', 'utang')->sum('total'),
            'todayPayments' => $paymentsToday = UtangPayment::whereDate('created_at', today())->sum('amount'),
            'todayTotal' => $cashToday + $utangToday,
            'cashCollected' => $cashToday + $paymentsToday,
            'todayExpenses' => $expensesToday = Expense::whereDate('created_at', today())->sum('amount'),
            'cashLeft' => $cashToday + $paymentsToday - $expensesToday,
        ];
    }
}
