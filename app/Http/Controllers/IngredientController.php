<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;
use App\Http\Controllers\IngredientController;

class IngredientController extends Controller
{
    // Menampilkan daftar bahan baku
    public function index(Request $request)
    {
        $search = $request->input('search');

        $ingredients = Ingredient::query()
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('ingredients.index', compact(
            'ingredients',
            'search'
        ));
    }

    // Menampilkan form tambah bahan baku
    public function create()
    {
        return view('ingredients.create');
    }

    // Menyimpan bahan baku baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        Ingredient::create($validated);

        return redirect()
            ->route('ingredients.index')
            ->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    // Menampilkan form edit bahan baku
    public function edit(Ingredient $ingredient)
    {
        return view('ingredients.edit', compact('ingredient'));
    }

    // Memperbarui data bahan baku
    public function update(Request $request, Ingredient $ingredient)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        $ingredient->update($validated);

        return redirect()
            ->route('ingredients.index')
            ->with('success', 'Bahan baku berhasil diperbarui.');
    }

    // Menghapus bahan baku
    public function destroy(Ingredient $ingredient)
    {
        // Bahan baku tidak boleh dihapus jika masih digunakan dalam resep
        if ($ingredient->menus()->exists()) {
            return redirect()
                ->route('ingredients.index')
                ->with('error', 'Bahan baku masih digunakan dalam resep dan tidak dapat dihapus.');
        }

        $ingredient->delete();

        return redirect()
            ->route('ingredients.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }
}
