<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // Menampilkan seluruh data menu
    public function index(Request $request)
    {
        $search = $request->input('search');
        $category = $request->input('category');

        $menus = Menu::with('ingredients')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($category, function ($query) use ($category) {
                $query->where('category', $category);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Menu::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('menus.index', compact(
            'menus',
            'search',
            'category',
            'categories'
        ));
    }

    // Menampilkan formulir tambah menu
    public function create()
    {
        // Ambil semua bahan untuk dipilih sebagai resep menu
        $ingredients = Ingredient::orderBy('name')->get();

        return view('menus.create', compact('ingredients'));
    }

    // Menyimpan menu baru beserta resep bahannya
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['required', 'boolean'],
        ]);

        // Simpan data menu
        $menu = Menu::create($validated);

        // Simpan resep bahan yang dicentang
        $resep = [];
        $checkedIds = $request->input('ingredient_ids', []);
        $quantities = $request->input('quantities', []);

        foreach ($checkedIds as $ingredientId) {
            $jumlah = $quantities[$ingredientId] ?? 0;

            if ($jumlah > 0) {
                $resep[$ingredientId] = [
                    'quantity_needed' => $jumlah,
                ];
            }
        }

        // Hubungkan menu dengan bahan di tabel menu_ingredients
        $menu->ingredients()->sync($resep);

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu dan resep berhasil ditambahkan.');
    }

    // Menampilkan formulir edit menu
    public function edit(Menu $menu)
    {
        // Load resep yang sudah tersimpan di menu ini
        $menu->load('ingredients');

        // Ambil semua bahan untuk ditampilkan di checkbox
        $ingredients = Ingredient::orderBy('name')->get();

        // Buat array sederhana [id_bahan => jumlah_dipakai] agar mudah dicek di Blade
        $selectedIngredients = $menu->ingredients->pluck('pivot.quantity_needed', 'id')->toArray();

        return view('menus.edit', compact('menu', 'ingredients', 'selectedIngredients'));
    }

    // Memperbarui data menu beserta resep bahannya
    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['required', 'boolean'],
        ]);

        // Perbarui data menu
        $menu->update($validated);

        // Perbarui resep bahan yang dicentang
        $resep = [];
        $checkedIds = $request->input('ingredient_ids', []);
        $quantities = $request->input('quantities', []);

        foreach ($checkedIds as $ingredientId) {
            $jumlah = $quantities[$ingredientId] ?? 0;

            if ($jumlah > 0) {
                $resep[$ingredientId] = [
                    'quantity_needed' => $jumlah,
                ];
            }
        }

        // sync() akan otomatis menambah bahan baru, mengubah jumlah, dan menghapus yang tidak dicentang
        $menu->ingredients()->sync($resep);

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu dan resep berhasil diperbarui.');
    }

    // Menghapus menu
    public function destroy(Menu $menu)
    {
        if (\App\Models\TransactionDetail::where('menu_id', $menu->id)->exists()) {
            return back()->with('error', 'Menu sudah punya riwayat transaksi. Nonaktifkan saja.');
        }

        // Lepas relasi resep terlebih dahulu
        $menu->ingredients()->detach();
        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu berhasil dihapus.');
    }
}