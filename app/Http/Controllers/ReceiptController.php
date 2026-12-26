<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Contracts\View\View;

class ReceiptController extends Controller
{
    public function __invoke(Sale $sale): View
    {
        abort_unless(
            auth()->user()->can('view reports') || $sale->user_id === auth()->id(),
            403
        );

        $sale->load(['items', 'payments', 'customer', 'user']);

        return view('pos.receipt', ['sale' => $sale]);
    }
}
