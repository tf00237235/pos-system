<div
    x-data
    @sale-completed.window="window.open('/pos/receipt/' + $event.detail.saleId, '_blank')"
    class="h-screen flex flex-col"
>
    @if (! $register)
        {{-- 開班畫面 --}}
        <div class="h-screen flex items-center justify-center bg-slate-900">
            <div class="bg-white rounded-xl shadow-xl p-8 w-full max-w-sm">
                <h1 class="text-xl font-bold mb-1">開始收銀班次</h1>
                <p class="text-sm text-slate-500 mb-6">{{ auth()->user()->name }}，請輸入備用金開始營業</p>
                <form wire:submit="openRegister">
                    <label class="block text-sm font-medium text-slate-600 mb-1">開班金額 (NT$)</label>
                    <input type="number" step="0.01" wire:model="openingCash"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-1 text-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    @error('openingCash') <p class="text-red-500 text-xs mb-2">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full mt-4 bg-amber-500 hover:bg-amber-600 text-white font-semibold py-2.5 rounded-lg transition">
                        開始營業
                    </button>
                </form>
                <a href="/admin" class="block text-center text-sm text-slate-400 mt-4 hover:text-slate-600">返回後台管理</a>
            </div>
        </div>
    @else
        {{-- 頂部列 --}}
        <header class="bg-slate-900 text-white px-4 py-2 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <span class="font-bold text-lg">🧾 {{ config('app.name') }}</span>
                <span class="text-slate-400 text-sm">收銀員：{{ auth()->user()->name }}</span>
                <span class="text-slate-400 text-sm">開班時間：{{ $register->opened_at->format('H:i') }}</span>
            </div>
            <div class="flex items-center gap-2">
                @if(auth()->user()->can('manage products'))
                    <a href="/admin" class="text-sm bg-slate-700 hover:bg-slate-600 px-3 py-1.5 rounded-lg">後台管理</a>
                @endif
                <button wire:click="openCloseModal" class="text-sm bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-lg">結束班次</button>
            </div>
        </header>

        @if ($message)
            <div class="px-4 py-2 text-sm font-medium {{ $messageType === 'error' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}" wire:key="msg-{{ now()->timestamp }}">
                {{ $message }}
                <button wire:click="$set('message', null)" class="float-right font-bold">&times;</button>
            </div>
        @endif

        <div class="flex-1 flex overflow-hidden">
            {{-- 左側：商品區 --}}
            <div class="flex-1 flex flex-col overflow-hidden p-4 gap-3">
                <div class="flex gap-2">
                    <input type="text" wire:model.live.debounce.300ms="search" wire:keydown.enter="scanBarcode"
                           placeholder="搜尋商品名稱 / SKU，或掃描條碼後按 Enter"
                           class="flex-1 border border-slate-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    <button wire:click="selectCategory(null)"
                            class="shrink-0 px-4 py-1.5 rounded-full text-sm font-medium {{ is_null($categoryId) ? 'bg-amber-500 text-white' : 'bg-white text-slate-600 border border-slate-300' }}">
                        全部
                    </button>
                    @foreach ($this->categories as $category)
                        <button wire:click="selectCategory({{ $category->id }})" wire:key="cat-{{ $category->id }}"
                                class="shrink-0 px-4 py-1.5 rounded-full text-sm font-medium {{ $categoryId === $category->id ? 'bg-amber-500 text-white' : 'bg-white text-slate-600 border border-slate-300' }}">
                            {{ $category->name }} ({{ $category->products_count }})
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 content-start">
                    @forelse ($this->products as $product)
                        <button wire:click="addToCart({{ $product->id }})" wire:key="prod-{{ $product->id }}"
                                @if($product->stock_quantity < 1) disabled @endif
                                class="bg-white rounded-xl p-3 text-left border border-slate-200 hover:border-amber-400 hover:shadow-md transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <div class="font-semibold text-sm leading-tight mb-1 line-clamp-2">{{ $product->name }}</div>
                            <div class="text-amber-600 font-bold">NT$ {{ number_format($product->price, 0) }}</div>
                            <div class="text-xs mt-1 {{ $product->stock_quantity <= $product->reorder_level ? 'text-red-500' : 'text-slate-400' }}">
                                庫存：{{ $product->stock_quantity }}
                            </div>
                        </button>
                    @empty
                        <div class="col-span-full text-center text-slate-400 py-10">查無商品</div>
                    @endforelse
                </div>

                @if ($this->heldOrders->isNotEmpty())
                    <div class="shrink-0 bg-white border border-slate-200 rounded-xl p-3">
                        <div class="text-sm font-semibold mb-2 text-slate-600">保留中的訂單</div>
                        <div class="flex gap-2 flex-wrap">
                            @foreach ($this->heldOrders as $held)
                                <div class="flex items-center gap-1 bg-slate-100 rounded-lg px-2 py-1" wire:key="held-{{ $held->id }}">
                                    <button wire:click="resumeOrder({{ $held->id }})" class="text-sm font-medium text-slate-700 hover:text-amber-600">
                                        {{ $held->invoice_number }} · NT$ {{ number_format($held->total, 0) }}
                                    </button>
                                    <button wire:click="deleteHeldOrder({{ $held->id }})" wire:confirm="確定要刪除此保留訂單？" class="text-red-400 hover:text-red-600 text-xs ml-1">✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- 右側：購物車 --}}
            <div class="w-[400px] shrink-0 bg-white border-l border-slate-200 flex flex-col">
                <div class="p-3 border-b border-slate-200">
                    <select wire:model="customerId" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                        <option value="">一般消費者</option>
                        @foreach ($this->customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}（{{ $customer->phone }}）</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                    @forelse ($cart as $productId => $item)
                        <div class="p-3 flex items-center gap-2" wire:key="cart-{{ $productId }}">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium truncate">{{ $item['name'] }}</div>
                                <div class="text-xs text-slate-400">NT$ {{ number_format($item['price'], 1) }} / 件</div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button wire:click="decrementQty({{ $productId }})" class="w-6 h-6 rounded-full bg-slate-100 hover:bg-slate-200 text-sm font-bold">−</button>
                                <span class="w-6 text-center text-sm font-semibold">{{ $item['qty'] }}</span>
                                <button wire:click="incrementQty({{ $productId }})" class="w-6 h-6 rounded-full bg-slate-100 hover:bg-slate-200 text-sm font-bold">+</button>
                            </div>
                            <div class="w-16 text-right text-sm font-semibold">{{ number_format($item['price'] * $item['qty'], 0) }}</div>
                            <button wire:click="removeFromCart({{ $productId }})" class="text-slate-300 hover:text-red-500">✕</button>
                        </div>
                    @empty
                        <div class="text-center text-slate-400 py-16 text-sm">購物車是空的<br>點選左側商品開始銷售</div>
                    @endforelse
                </div>

                <div class="border-t border-slate-200 p-3 space-y-2 text-sm">
                    <div class="flex items-center gap-2">
                        <select wire:model.live="discountType" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs">
                            <option value="fixed">折扣金額</option>
                            <option value="percentage">折扣 %</option>
                        </select>
                        <input type="number" step="0.01" wire:model.live.debounce.400ms="discountValue"
                               class="flex-1 border border-slate-300 rounded-lg px-2 py-1.5 text-sm" placeholder="0">
                    </div>

                    <div class="flex justify-between text-slate-500"><span>小計</span><span>NT$ {{ number_format($this->subtotal, 1) }}</span></div>
                    <div class="flex justify-between text-slate-500"><span>稅金</span><span>NT$ {{ number_format($this->taxTotal, 1) }}</span></div>
                    <div class="flex justify-between text-red-500"><span>折扣</span><span>- NT$ {{ number_format($this->discountAmount, 1) }}</span></div>
                    <div class="flex justify-between text-lg font-bold border-t border-dashed border-slate-300 pt-2">
                        <span>總計</span><span>NT$ {{ number_format($this->total, 0) }}</span>
                    </div>
                </div>

                <div class="p-3 pt-0 grid grid-cols-2 gap-2">
                    <button wire:click="holdOrder" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2.5 rounded-lg text-sm">保留訂單</button>
                    <button wire:click="clearCart" wire:confirm="確定要清空購物車？" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2.5 rounded-lg text-sm">清空</button>
                    <button wire:click="openPaymentModal" class="col-span-2 bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 rounded-lg text-base">
                        結帳 NT$ {{ number_format($this->total, 0) }}
                    </button>
                </div>
            </div>
        </div>

        {{-- 結帳付款 Modal --}}
        @if ($showPaymentModal)
            <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
                <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
                    <h2 class="text-lg font-bold mb-4">結帳付款</h2>

                    <div class="flex justify-between text-base mb-4 bg-slate-50 rounded-lg p-3">
                        <span class="text-slate-500">應付金額</span>
                        <span class="font-bold text-xl text-amber-600">NT$ {{ number_format($this->total, 0) }}</span>
                    </div>

                    <div class="space-y-2 mb-3">
                        @foreach ($payments as $index => $payment)
                            <div class="flex gap-2 items-center" wire:key="pay-{{ $index }}">
                                <select wire:model="payments.{{ $index }}.method" class="border border-slate-300 rounded-lg px-2 py-2 text-sm">
                                    <option value="cash">現金</option>
                                    <option value="card">信用卡</option>
                                    <option value="ewallet">電子錢包</option>
                                    <option value="bank_transfer">銀行轉帳</option>
                                    <option value="store_credit">儲值金</option>
                                </select>
                                <input type="number" step="0.01" wire:model.live="payments.{{ $index }}.amount"
                                       class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-right font-semibold">
                                @if (count($payments) > 1)
                                    <button wire:click="removePaymentLine({{ $index }})" class="text-slate-300 hover:text-red-500">✕</button>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <button wire:click="addPaymentLine" class="text-sm text-amber-600 font-medium mb-4">+ 新增付款方式（分開付款）</button>

                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-slate-500">已收金額</span>
                        <span class="font-medium">NT$ {{ number_format($this->paymentsTotal, 1) }}</span>
                    </div>
                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-slate-500">{{ $this->balanceDue > 0 ? '尚缺' : '找零' }}</span>
                        <span class="font-bold {{ $this->balanceDue > 0 ? 'text-red-500' : 'text-green-600' }}">
                            NT$ {{ number_format($this->balanceDue > 0 ? $this->balanceDue : $this->changeAmount, 1) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button wire:click="$set('showPaymentModal', false)" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2.5 rounded-lg">取消</button>
                        <button wire:click="completeSale" @if($this->balanceDue > 0) disabled @endif
                                class="bg-green-600 hover:bg-green-700 disabled:bg-slate-300 text-white font-bold py-2.5 rounded-lg">
                            確認完成
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- 結束班次 Modal --}}
        @if ($showCloseModal)
            <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
                <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-6">
                    <h2 class="text-lg font-bold mb-4">結束收銀班次</h2>
                    <div class="text-sm space-y-1 mb-4 bg-slate-50 rounded-lg p-3">
                        <div class="flex justify-between"><span class="text-slate-500">開班金額</span><span>NT$ {{ number_format($register->opening_balance, 0) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">預期現金</span><span class="font-semibold">NT$ {{ number_format($this->expectedCash, 0) }}</span></div>
                    </div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">實際點值金額</label>
                    <input type="number" step="0.01" wire:model="closingCash" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-2">
                    @error('closingCash') <p class="text-red-500 text-xs mb-2">{{ $message }}</p> @enderror
                    <label class="block text-sm font-medium text-slate-600 mb-1">備註</label>
                    <textarea wire:model="closingNotes" rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-4"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <button wire:click="$set('showCloseModal', false)" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2.5 rounded-lg">取消</button>
                        <button wire:click="closeRegister" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 rounded-lg">確認結班</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
