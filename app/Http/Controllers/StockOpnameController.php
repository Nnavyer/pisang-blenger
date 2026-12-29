<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockOpname;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock Opname harian:
 * input stok fisik -> hitung selisih -> sesuaikan stok sistem
 * -> simpan riwayat Stock Opname dan Stock Movement.
 */
class StockOpnameController extends Controller
{
    private const MAX_STOCK = 99999999.99;

    /**
     * Menampilkan riwayat Stock Opname.
     * Filter berdasarkan tanggal dan bahan baku.
     */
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

        $ingredients = Ingredient::orderBy('name')
            ->get(['id', 'name']);

        return view('stock-opnames.index', compact(
            'opnames',
            'ingredients',
            'date',
            'ingredientId'
        ));
    }

    /**
     * Menampilkan form Stock Opname.
     * Satu baris untuk setiap bahan baku.
     */
    public function create()
    {
        return view('stock-opnames.create', [
            'ingredients' => Ingredient::orderBy('name')->get(),
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * Menyimpan hasil Stock Opname.
     * Jika ada selisih, stok sistem disesuaikan dan
     * perubahan dicatat ke Stock Movement.
     */
    public function store(Request $request)
    {
        // Cegah stok terhitung dua kali: barang restock yang belum di-acc sudah ada di rak.
        if (\App\Models\RestockRequest::where('status', 'menunggu')->exists()) {
            return back()->withInput()->with('error', 'Masih ada restock menunggu persetujuan. Minta owner memprosesnya sebelum opname.');
        }

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.physical_stock' => [
                'nullable',
                'numeric',
                'min:0',
                'max:' . self::MAX_STOCK,
            ],
            'items.*.note' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], [], [
            'items.*.physical_stock' => 'stok fisik',
            'items.*.note' => 'catatan',
        ]);

        // Hanya baris yang stok fisiknya diisi yang diproses.
        $filled = collect($request->input('items', []))
            ->mapWithKeys(fn ($item, $id) => [(int) $id => $item])
            ->filter(fn ($item) =>
                isset($item['physical_stock']) &&
                $item['physical_stock'] !== ''
            );

        if ($filled->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' => 'Isi stok fisik minimal untuk satu bahan baku.',
                ]);
        }

        // Memastikan semua bahan baku yang dikirim benar-benar tersedia.
        $existing = Ingredient::whereIn('id', $filled->keys())
            ->pluck('id');

        if ($existing->count() !== $filled->count()) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' => 'Ada bahan baku yang tidak valid. Muat ulang halaman lalu coba lagi.',
                ]);
        }

        $adjusted = 0;

        DB::transaction(function () use (
            $filled,
            $request,
            &$adjusted
        ) {
            // Mengunci data bahan agar menggunakan stok sistem terbaru.
            $ingredients = Ingredient::whereIn('id', $filled->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($filled as $id => $item) {
                $ingredient = $ingredients[$id];

                // Mengambil stok sistem dan stok fisik.
                $system = round((float) $ingredient->stock, 2);
                $physical = round((float) $item['physical_stock'], 2);

                // Menghitung selisih stok.
                $difference = round($physical - $system, 2);

                // Menyimpan riwayat Stock Opname.
                StockOpname::create([
                    'opname_date' => now('Asia/Jakarta')->toDateString(),
                    'user_id' => $request->user()->id,
                    'ingredient_id' => $ingredient->id,
                    'system_stock' => $system,
                    'physical_stock' => $physical,
                    'difference' => $difference,
                    'note' => $item['note'] ?? null,
                ]);

                // Menyesuaikan stok sistem dengan stok fisik.
                $ingredient->update([
                    'stock' => $physical,
                ]);

                // Mencatat pergerakan stok jika ada selisih.
                if ($difference != 0.0) {
                    StockMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'user_id' => $request->user()->id,
                        'type' => $difference > 0 ? 'masuk' : 'keluar',
                        'quantity' => abs($difference),
                        'stock_before' => $system,
                        'stock_after' => $physical,
                        'note' => 'Penyesuaian Stock Opname',
                    ]);

                    $adjusted++;
                }
            }
        });

        // Membuat pesan hasil Stock Opname.
        $message = "Stock opname tersimpan untuk {$filled->count()} bahan";

        $message .= $adjusted > 0
            ? ", {$adjusted} di antaranya ada selisih dan stok sistem sudah disesuaikan."
            : '. Semua stok sesuai.';

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', $message);
    }
}
