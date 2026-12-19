<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Opname harian: input stok fisik akhir shift -> hitung selisih
 * (stok fisik - stok sistem) -> sesuaikan stok sistem -> simpan riwayat.
 */
class StockOpnameController extends Controller
{
    private const MAX_STOCK = 99999999.99;

    /** Riwayat opname (filter tanggal & bahan). */
    public function index(Request $request)
    {
        $date = $request->input('date');
        $ingredientId = $request->input('ingredient_id');

        $opnames = StockOpname::with(['ingredient', 'user'])
            ->when($date, fn ($q) => $q->whereDate('opname_date', $date))
            ->when($ingredientId, fn ($q) => $q->where('ingredient_id', $ingredientId))
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $ingredients = Ingredient::orderBy('name')->get(['id', 'name']);

        return view('stock-opnames.index', compact('opnames', 'ingredients', 'date', 'ingredientId'));
    }

    /** Form opname: satu baris per bahan baku. */
    public function create()
    {
        return view('stock-opnames.create', [
            'ingredients' => Ingredient::orderBy('name')->get(),
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => ['required', 'array'],
            'items.*.physical_stock' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_STOCK],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ], [], [
            'items.*.physical_stock' => 'stok fisik',
            'items.*.note' => 'catatan',
        ]);

        // Hanya baris yang stok fisiknya diisi yang diproses (kosong = tidak dihitung).
        $filled = collect($request->input('items', []))
            ->mapWithKeys(fn ($item, $id) => [(int) $id => $item])
            ->filter(fn ($item) => isset($item['physical_stock']) && $item['physical_stock'] !== '');

        if ($filled->isEmpty()) {
            return back()->withInput()->withErrors(['items' => 'Isi stok fisik minimal untuk satu bahan baku.']);
        }

        // Pastikan semua bahan yang dikirim benar-benar ada (sebelum menulis apa pun).
        $existing = Ingredient::whereIn('id', $filled->keys())->pluck('id');
        if ($existing->count() !== $filled->count()) {
            return back()->withInput()->withErrors(['items' => 'Ada bahan baku yang tidak valid. Muat ulang halaman lalu coba lagi.']);
        }

        $adjusted = 0;

        DB::transaction(function () use ($filled, $request, &$adjusted) {
            // Kunci baris bahan agar stok sistem yang dipakai adalah nilai terbaru di database.
            $ingredients = Ingredient::whereIn('id', $filled->keys())->lockForUpdate()->get()->keyBy('id');

            foreach ($filled as $id => $item) {
                $ingredient = $ingredients[$id];

                $system = round((float) $ingredient->stock, 2);
                $physical = round((float) $item['physical_stock'], 2);
                $difference = round($physical - $system, 2);

                StockOpname::create([
                    'opname_date' => now('Asia/Jakarta')->toDateString(),
                    'user_id' => $request->user()->id,
                    'ingredient_id' => $ingredient->id,
                    'system_stock' => $system,
                    'physical_stock' => $physical,
                    'difference' => $difference,
                    'note' => $item['note'] ?? null,
                ]);

                // Sesuaikan stok sistem dengan hasil hitung fisik.
                $ingredient->update(['stock' => $physical]);

                if ($difference != 0.0) {
                    $adjusted++;
                }
            }
        });

        $message = "Stock opname tersimpan untuk {$filled->count()} bahan";
        $message .= $adjusted > 0 ? ", {$adjusted} di antaranya ada selisih dan stok sistem sudah disesuaikan." : '. Semua stok sesuai.';

        return redirect()->route('stock-opnames.index')->with('success', $message);
    }
}
