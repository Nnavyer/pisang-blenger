<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\RestockRequest;
use App\Models\StockMovement;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Master Bahan Baku + Restock.
 *
 * Hak akses:
 * - Daftar, ajukan bahan, restock : Owner dan Crew (crew perlu acc)
 * - Edit / Hapus bahan : Owner saja
 */
class IngredientController extends Controller
{
    /** Batas maksimum kolom decimal(10,2). */
    private const MAX_STOCK = 99999999.99;

    private const UNITS = ['pcs', 'gram', 'kg', 'ml', 'liter'];

    // Menampilkan daftar bahan baku.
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

        $utamaIngredients = (clone $baseQuery)
            ->where('type', 'utama')
            ->get();

        $pelengkapIngredients = (clone $baseQuery)
            ->where('type', 'pelengkap')
            ->get();

        $lowCount = Ingredient::whereColumn(
            'stock',
            '<=',
            'min_stock'
        )->count();

        return view('ingredients.index', compact(
            'utamaIngredients',
            'pelengkapIngredients',
            'lowCount',
            'search',
            'status'
        ));
    }

    // Form tambah bahan baku.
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

    // Menyimpan bahan baku baru.
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules() + [
            'stock' => [
                'required',
                'numeric',
                'min:0',
                'max:' . self::MAX_STOCK,
            ],
        ]);

        $ingredient = Ingredient::create($validated + [
            'approval_status' => auth()->user()->isOwner() ? 'disetujui' : 'menunggu',
            'requested_by' => auth()->id(),
        ]);

        return redirect()
            ->route('ingredients.index')
            ->with(
                'success',
                auth()->user()->isOwner()
                    ? "Bahan baku \"{$ingredient->name}\" berhasil ditambahkan."
                    : "Bahan \"{$ingredient->name}\" dikirim ke owner untuk disetujui."
            );
    }

    // Form edit bahan baku.
    public function edit(Ingredient $ingredient)
    {
        return view('ingredients.edit', [
            'ingredient' => $ingredient,
            'units' => $this->units($ingredient),
        ]);
    }

    // Memperbarui data bahan baku.
    public function update(Request $request, Ingredient $ingredient)
    {
        // Stok tidak boleh diubah melalui form edit.
        $validated = $request->validate(
            $this->rules($ingredient)
        );

        $ingredient->update($validated);

        return redirect()
            ->route('ingredients.index')
            ->with(
                'success',
                "Data bahan baku \"{$ingredient->name}\" berhasil diperbarui."
            );
    }

    // Menghapus bahan baku.
    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->type === 'utama') {
            return back()->with(
                'error',
                "Bahan utama \"{$ingredient->name}\" tidak dapat dihapus."
            );
        }

        if ($ingredient->menus()->exists()) {
            return back()->with(
                'error',
                "Bahan \"{$ingredient->name}\" masih dipakai pada resep menu. Hapus dari resep terlebih dahulu."
            );
        }

        if ($ingredient->stockOpnames()->exists()) {
            return back()->with(
                'error',
                "Bahan \"{$ingredient->name}\" memiliki riwayat stock opname sehingga tidak dapat dihapus."
            );
        }

        if ($ingredient->stockMovements()->exists()) {
            return back()->with(
                'error',
                "Bahan \"{$ingredient->name}\" memiliki riwayat pergerakan stok sehingga tidak dapat dihapus."
            );
        }

        $ingredient->delete();

        return redirect()
            ->route('ingredients.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }

    // --------------------------------------------------
    // RESTOCK (BARANG MASUK)
    // --------------------------------------------------

    // Menampilkan form Restock.
    public function restockForm(Ingredient $ingredient)
    {
        return view('ingredients.restock', compact('ingredient'));
    }

    // Restock crew menunggu persetujuan; restock owner langsung disetujui.
    public function restock(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:' . round(self::MAX_STOCK - (float) $ingredient->stock, 2)],
            'proof' => ['required', 'image', 'max:4096'],
        ], ['proof.required' => 'Foto nota pembelian wajib dilampirkan.']);

        $restock = DB::transaction(function () use ($request, $ingredient, $data) {
            $restock = RestockRequest::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => auth()->id(),
                'quantity' => round((float) $data['quantity'], 2),
                'proof_path' => $request->file('proof')->store('nota', 'local'),
            ]);

            if (auth()->user()->isOwner()) {
                ApprovalController::applyRestock($restock, (float) $restock->quantity);
            }

            return $restock;
        });

        return redirect()->route('ingredients.index')->with('success', auth()->user()->isOwner()
            ? "Restock {$ingredient->name} berhasil, stok bertambah."
            : "Restock {$ingredient->name} dikirim. Stok bertambah setelah disetujui owner.");
    }

    // --------------------------------------------------

    // Aturan validasi bahan baku.
    private function rules(?Ingredient $ingredient = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ingredients', 'name')
                    ->ignore($ingredient?->id),
            ],
            'type' => [
                'required',
                Rule::in(['utama', 'pelengkap']),
            ],
            'unit' => [
                'required',
                Rule::in($this->units($ingredient)),
            ],
            'min_stock' => [
                'required',
                'numeric',
                'min:0',
                'max:' . self::MAX_STOCK,
            ],
            'cost_per_unit' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'expired_date' => [
                'nullable',
                'date',
            ],
        ];
    }

    // Daftar satuan bahan baku.
    private function units(?Ingredient $ingredient = null): array
    {
        return array_values(array_unique(array_filter([
            ...self::UNITS,
            $ingredient?->unit,
        ])));
    }
}
