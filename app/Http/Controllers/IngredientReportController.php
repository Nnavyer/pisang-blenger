<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class IngredientReportController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->isOwner()) {
            abort(403, 'Akses khusus Owner.');
        }

        $startDate = $request->input(
            'start_date',
            now()->startOfMonth()->toDateString()
        );

        $endDate = $request->input(
            'end_date',
            now()->toDateString()
        );

        $query = StockMovement::with(['ingredient', 'user'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($request->filled('ingredient_id')) {
            $query->where('ingredient_id', $request->ingredient_id);
        }

        $movements = $query->latest()->get();

        $totalMasuk = $movements
            ->where('type', 'masuk')
            ->sum('quantity');

        $totalKeluar = $movements
            ->where('type', 'keluar')
            ->sum('quantity');

        $byIngredient = $movements
            ->groupBy('ingredient_id')
            ->map(function ($group) {
                return [
                    'ingredient' => $group->first()->ingredient,
                    'masuk' => $group->where('type', 'masuk')->sum('quantity'),
                    'keluar' => $group->where('type', 'keluar')->sum('quantity'),
                ];
            });

        $ingredients = Ingredient::orderBy('name')->get();

        return view('reports.ingredients', compact(
            'movements',
            'totalMasuk',
            'totalKeluar',
            'byIngredient',
            'ingredients',
            'startDate',
            'endDate'
        ));
    }
}
