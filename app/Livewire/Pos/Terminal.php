<?php

namespace App\Livewire\Pos;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Register;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Terminal extends Component
{
    public ?Register $register = null;

    public string $openingCash = '0';

    public bool $showCloseModal = false;

    public string $closingCash = '0';

    public string $closingNotes = '';

    public string $search = '';

    public ?int $categoryId = null;

    /** @var array<int, array<string, mixed>> */
    public array $cart = [];

    public ?int $customerId = null;

    public string $discountType = 'fixed';

    public string $discountValue = '0';

    public bool $showPaymentModal = false;

    /** @var array<int, array<string, mixed>> */
    public array $payments = [];

    public ?string $message = null;

    public string $messageType = 'success';

    public ?int $lastSaleId = null;

    public function mount(): void
    {
        $this->register = Auth::user()->openRegister();
    }

    protected function flash(string $message, string $type = 'success'): void
    {
        $this->message = $message;
        $this->messageType = $type;
    }

    public function openRegister(): void
    {
        $this->validate(['openingCash' => ['required', 'numeric', 'min:0']]);

        $this->register = Register::create([
            'user_id' => Auth::id(),
            'opening_balance' => $this->openingCash,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $this->openingCash = '0';
    }

    public function openCloseModal(): void
    {
        $this->closingCash = '0';
        $this->closingNotes = '';
        $this->showCloseModal = true;
    }

    public function closeRegister(): void
    {
        $this->validate(['closingCash' => ['required', 'numeric', 'min:0']]);

        $this->register->close((float) $this->closingCash, $this->closingNotes ?: null);
        $this->register = null;
        $this->showCloseModal = false;
    }

    #[Computed]
    public function expectedCash(): float
    {
        return $this->register ? (float) $this->register->opening_balance + $this->register->cashSalesTotal() : 0;
    }

    #[Computed]
    public function categories()
    {
        return Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::query()
            ->where('is_active', true)
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->search, function ($q) {
                $q->where(function ($q2) {
                    $q2->where('name', 'like', "%{$this->search}%")
                        ->orWhere('sku', 'like', "%{$this->search}%")
                        ->orWhere('barcode', $this->search);
                });
            })
            ->orderBy('name')
            ->limit(60)
            ->get();
    }

    #[Computed]
    public function customers()
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function selectedCustomer(): ?Customer
    {
        return $this->customerId ? Customer::find($this->customerId) : null;
    }

    #[Computed]
    public function heldOrders()
    {
        return Sale::query()
            ->where('status', 'held')
            ->where('register_id', $this->register?->id)
            ->latest()
            ->get();
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->categoryId = $this->categoryId === $categoryId ? null : $categoryId;
    }

    public function scanBarcode(): void
    {
        $code = trim($this->search);

        if ($code === '') {
            return;
        }

        $product = Product::query()
            ->where('barcode', $code)
            ->orWhere('sku', $code)
            ->first();

        if ($product) {
            $this->addToCart($product->id);
            $this->search = '';
        } else {
            $this->flash('找不到條碼/貨號對應的商品', 'error');
        }
    }

    public function addToCart(int $productId): void
    {
        $product = Product::with('tax')->find($productId);

        if (! $product || ! $product->is_active) {
            return;
        }

        if (isset($this->cart[$productId])) {
            if ($this->cart[$productId]['qty'] >= $product->stock_quantity) {
                $this->flash("「{$product->name}」庫存不足", 'error');

                return;
            }
            $this->cart[$productId]['qty']++;

            return;
        }

        if ($product->stock_quantity < 1) {
            $this->flash("「{$product->name}」目前無庫存", 'error');

            return;
        }

        $this->cart[$productId] = [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'cost' => (float) $product->cost_price,
            'qty' => 1,
            'stock' => $product->stock_quantity,
            'tax_rate' => (float) ($product->tax->rate ?? 0),
            'tax_inclusive' => (bool) ($product->tax->is_inclusive ?? false),
        ];
    }

    public function incrementQty(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        if ($this->cart[$productId]['qty'] >= $this->cart[$productId]['stock']) {
            $this->flash('已達庫存上限', 'error');

            return;
        }

        $this->cart[$productId]['qty']++;
    }

    public function decrementQty(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        if ($this->cart[$productId]['qty'] <= 1) {
            unset($this->cart[$productId]);

            return;
        }

        $this->cart[$productId]['qty']--;
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function clearCart(): void
    {
        $this->reset(['cart', 'customerId', 'discountValue', 'discountType']);
        $this->discountType = 'fixed';
    }

    #[Computed]
    public function subtotal(): float
    {
        return collect($this->cart)->sum(fn ($item) => $item['price'] * $item['qty']);
    }

    protected function itemTax(array $item): float
    {
        if ($item['tax_rate'] <= 0) {
            return 0;
        }

        $net = $item['price'] * $item['qty'];

        return $item['tax_inclusive']
            ? round($net - ($net / (1 + ($item['tax_rate'] / 100))), 2)
            : round($net * ($item['tax_rate'] / 100), 2);
    }

    #[Computed]
    public function taxTotal(): float
    {
        return collect($this->cart)->sum(fn ($item) => $this->itemTax($item));
    }

    #[Computed]
    public function discountAmount(): float
    {
        $value = (float) ($this->discountValue ?: 0);

        if ($value <= 0) {
            return 0;
        }

        return $this->discountType === 'percentage'
            ? round($this->subtotal * $value / 100, 2)
            : min($value, $this->subtotal);
    }

    #[Computed]
    public function total(): float
    {
        return max(0, round($this->subtotal + $this->taxTotal - $this->discountAmount, 2));
    }

    #[Computed]
    public function paymentsTotal(): float
    {
        return collect($this->payments)->sum(fn ($p) => (float) ($p['amount'] ?: 0));
    }

    #[Computed]
    public function changeAmount(): float
    {
        return max(0, round($this->paymentsTotal - $this->total, 2));
    }

    #[Computed]
    public function balanceDue(): float
    {
        return max(0, round($this->total - $this->paymentsTotal, 2));
    }

    public function openPaymentModal(): void
    {
        if (empty($this->cart)) {
            $this->flash('購物車是空的', 'error');

            return;
        }

        $this->payments = [[
            'method' => 'cash',
            'amount' => number_format($this->total, 2, '.', ''),
        ]];
        $this->showPaymentModal = true;
    }

    public function addPaymentLine(): void
    {
        $this->payments[] = [
            'method' => 'cash',
            'amount' => number_format($this->balanceDue, 2, '.', ''),
        ];
    }

    public function removePaymentLine(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
    }

    public function holdOrder(): void
    {
        if (empty($this->cart)) {
            return;
        }

        $sale = Sale::create([
            'register_id' => $this->register?->id,
            'customer_id' => $this->customerId,
            'user_id' => Auth::id(),
            'subtotal' => $this->subtotal,
            'discount_type' => $this->discountValue > 0 ? $this->discountType : null,
            'discount_value' => $this->discountValue,
            'discount_amount' => $this->discountAmount,
            'tax_amount' => $this->taxTotal,
            'total' => $this->total,
            'status' => 'held',
        ]);

        foreach ($this->cart as $item) {
            $sale->items()->create([
                'product_id' => $item['id'],
                'product_name' => $item['name'],
                'quantity' => $item['qty'],
                'unit_price' => $item['price'],
                'unit_cost' => $item['cost'],
                'tax_amount' => $this->itemTax($item),
                'subtotal' => $item['price'] * $item['qty'],
            ]);
        }

        $this->reset(['cart', 'customerId', 'discountValue', 'discountType']);
        $this->discountType = 'fixed';
        $this->flash("訂單已保留 ({$sale->invoice_number})");
    }

    public function resumeOrder(int $saleId): void
    {
        $sale = Sale::with('items.product.tax')->where('status', 'held')->find($saleId);

        if (! $sale) {
            return;
        }

        $cart = [];

        foreach ($sale->items as $item) {
            $product = $item->product;

            $cart[$item->product_id] = [
                'id' => $item->product_id,
                'name' => $item->product_name,
                'price' => (float) $item->unit_price,
                'cost' => (float) $item->unit_cost,
                'qty' => $item->quantity,
                'stock' => $product?->stock_quantity ?? $item->quantity,
                'tax_rate' => (float) ($product?->tax->rate ?? 0),
                'tax_inclusive' => (bool) ($product?->tax->is_inclusive ?? false),
            ];
        }

        $this->cart = $cart;
        $this->customerId = $sale->customer_id;
        $this->discountType = $sale->discount_type ?? 'fixed';
        $this->discountValue = (string) $sale->discount_value;

        $sale->items()->delete();
        $sale->delete();
    }

    public function deleteHeldOrder(int $saleId): void
    {
        $sale = Sale::where('status', 'held')->find($saleId);
        $sale?->items()->delete();
        $sale?->delete();
    }

    public function completeSale()
    {
        if (empty($this->cart)) {
            $this->flash('購物車是空的', 'error');

            return;
        }

        if ($this->paymentsTotal < $this->total) {
            $this->flash('付款金額不足', 'error');

            return;
        }

        $saleId = DB::transaction(function () {
            $sale = Sale::create([
                'register_id' => $this->register?->id,
                'customer_id' => $this->customerId,
                'user_id' => Auth::id(),
                'subtotal' => $this->subtotal,
                'discount_type' => $this->discountValue > 0 ? $this->discountType : null,
                'discount_value' => $this->discountValue,
                'discount_amount' => $this->discountAmount,
                'tax_amount' => $this->taxTotal,
                'total' => $this->total,
                'paid_amount' => $this->paymentsTotal,
                'change_amount' => $this->changeAmount,
                'status' => 'completed',
            ]);

            foreach ($this->cart as $item) {
                $sale->items()->create([
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['qty'],
                    'unit_price' => $item['price'],
                    'unit_cost' => $item['cost'],
                    'tax_amount' => $this->itemTax($item),
                    'subtotal' => $item['price'] * $item['qty'],
                ]);

                Product::find($item['id'])?->adjustStock(
                    -$item['qty'],
                    'sale',
                    "銷售出貨 {$sale->invoice_number}",
                    $sale,
                    Auth::id()
                );
            }

            foreach ($this->payments as $payment) {
                if ((float) ($payment['amount'] ?: 0) <= 0) {
                    continue;
                }

                $sale->payments()->create([
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'paid_at' => now(),
                ]);
            }

            if ($this->customerId) {
                Customer::find($this->customerId)?->increment('loyalty_points', (int) floor($this->total / 10));
            }

            return $sale->id;
        });

        $this->reset(['cart', 'customerId', 'discountValue', 'discountType', 'payments', 'showPaymentModal']);
        $this->discountType = 'fixed';
        $this->search = '';

        $this->dispatch('sale-completed', saleId: $saleId);
        $this->flash('交易完成！');
    }

    public function render()
    {
        return view('livewire.pos.terminal')->layout('layouts.pos');
    }
}
