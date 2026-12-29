<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $movements = StockMovement::with([
            'ingredient',
            'user'
        ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->whereHas('ingredient', function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%');
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock-movements.index', compact('movements'));
    }
}
