<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Master Bahan Baku + Restock.
 *
 * Hak akses (lihat routes/inventory.php):
 *  - Daftar bahan & Restock      : Owner dan Crew
 *  - Tambah / Edit / Hapus bahan : Owner saja
 */
class IngredientController extends Controller
{
    /** Batas maksimum kolom decimal(10,2). */
    private const MAX_STOCK = 99999999.99;

    private const UNITS = ['pcs', 'gram', 'kg', 'ml', 'liter'];

public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $baseQuery = Ingredient::query()
            ->when($search, function ($q, $search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->when($status === 'menipis', function ($q) {
                $q->whereColumn('stock', '<=', 'min_stock');
            })
            ->when($status === 'aman', function ($q) {
                $q->whereColumn('stock', '>', 'min_stock');
            })
            ->orderBy('name');

        $utamaIngredients = (clone $baseQuery)->where('type', 'utama')->get();
        $pelengkapIngredients = (clone $baseQuery)->where('type', 'pelengkap')->get();

        // Hitung total bahan menipis (seluruh bahan)
        $lowCount = Ingredient::whereColumn('stock', '<=', 'min_stock')->count();

        return view('ingredients.index', compact(
            'utamaIngredients',
            'pelengkapIngredients',
            'lowCount',
            'search',
            'status'
        ));
    }

    public function create()
    {
        return view('ingredients.create', [
            'ingredient' => new Ingredient([
                'type'          => 'utama',
                'stock'         => 0,
                'min_stock'     => 10,
                'cost_per_unit' => 0,
            ]),
            'units' => $this->units(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules() + [
            // Stok awal hanya boleh diisi saat bahan dibuat.
            'stock' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_STOCK],
        ]);

        $ingredient = Ingredient::create($validated);

        return redirect()->route('ingredients.index')
            ->with('success', "Bahan baku \"{$ingredient->name}\" berhasil ditambahkan.");
    }

    public function edit(Ingredient $ingredient)
    {
        return view('ingredients.edit', [
            'ingredient' => $ingredient,
            'units' => $this->units($ingredient),
        ]);
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        // 'stock' sengaja TIDAK divalidasi/diupdate di sini: perubahan stok
        // hanya lewat Restock atau Stock Opname agar tercatat.
        $validated = $request->validate($this->rules($ingredient));

        $ingredient->update($validated);

        return redirect()->route('ingredients.index')
            ->with('success', "Data bahan baku \"{$ingredient->name}\" berhasil diperbarui.");
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->type === 'utama') {
            return back()->with('error', "Bahan utama \"{$ingredient->name}\" tidak dapat dihapus.");
        }

        if ($ingredient->menus()->exists()) {
            return back()->with('error', "Bahan \"{$ingredient->name}\" masih dipakai pada resep menu. Hapus dari resep terlebih dahulu.");
        }

        if ($ingredient->stockOpnames()->exists()) {
            return back()->with('error', "Bahan \"{$ingredient->name}\" memiliki riwayat stock opname sehingga tidak dapat dihapus.");
        }

        $ingredient->delete();

        return redirect()->route('ingredients.index')->with('success', 'Bahan baku berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Restock (barang masuk)
    // ------------------------------------------------------------------

    public function restockForm(Ingredient $ingredient)
    {
        return view('ingredients.restock', compact('ingredient'));
    }

    public function restock(Request $request, Ingredient $ingredient)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:'.self::MAX_STOCK],
        ]);

        $quantity = round((float) $validated['quantity'], 2);
        $newStock = 0.0;

        DB::transaction(function () use ($ingredient, $quantity, &$newStock) {
            // Kunci baris supaya dua restock bersamaan tidak saling menimpa.
            $locked = Ingredient::lockForUpdate()->findOrFail($ingredient->id);

            $newStock = round((float) $locked->stock + $quantity, 2);

            if ($newStock > self::MAX_STOCK) {
                throw ValidationException::withMessages([
                    'quantity' => 'Total stok setelah restock melebihi batas maksimum ('.Qty::format(self::MAX_STOCK).').',
                ]);
            }

            $locked->update(['stock' => $newStock]);
        });

        return redirect()->route('ingredients.index')->with(
            'success',
            "Restock berhasil: {$ingredient->name} +".Qty::format($quantity)." {$ingredient->unit}, stok sekarang ".Qty::format($newStock)." {$ingredient->unit}."
        );
    }

    // ------------------------------------------------------------------

    private function rules(?Ingredient $ingredient = null): array
    {
        return [
            'name'          => ['required', 'string', 'max:255', Rule::unique('ingredients', 'name')->ignore($ingredient?->id)],
            'type'          => ['required', Rule::in(['utama', 'pelengkap'])],
            'unit'          => ['required', Rule::in($this->units($ingredient))],
            'min_stock'     => ['required', 'numeric', 'min:0', 'max:'.self::MAX_STOCK],
            'cost_per_unit' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'expired_date'  => ['nullable', 'date'],
        ];
    }

    /** Daftar satuan; satuan lama milik bahan (kalau unik) tetap diizinkan. */
    private function units(?Ingredient $ingredient = null): array
    {
        return array_values(array_unique(array_filter([...self::UNITS, $ingredient?->unit])));
    }
}