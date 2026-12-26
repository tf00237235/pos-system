<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="fi-section rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <div class="text-sm text-gray-500">庫存成本總值</div>
            <div class="text-2xl font-bold">NT$ {{ number_format($this->getTotalCostValue(), 0) }}</div>
        </div>
        <div class="fi-section rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <div class="text-sm text-gray-500">庫存零售總值</div>
            <div class="text-2xl font-bold">NT$ {{ number_format($this->getTotalRetailValue(), 0) }}</div>
        </div>
        <div class="fi-section rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <div class="text-sm text-gray-500">低庫存商品數</div>
            <div class="text-2xl font-bold {{ $this->getLowStockCount() > 0 ? 'text-red-500' : '' }}">{{ $this->getLowStockCount() }}</div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
