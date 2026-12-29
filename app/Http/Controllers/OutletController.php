<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use Illuminate\Http\Request;

class OutletController extends Controller
{
    public function index()
    {
        $outlets = Outlet::latest()->get();
        return view('outlets.index', compact('outlets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:outlets,name',
        ]);

        Outlet::create([
            'name' => $request->name,
            'is_active' => true,
        ]);

        return back()->with('success', 'Outlet berhasil ditambahkan.');
    }

public function update(Request $request, Outlet $outlet)
    {
        $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $outlet->update([
            'is_active' => $request->boolean('is_active'),
        ]);

        $statusText = $outlet->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Outlet {$outlet->name} berhasil {$statusText}.");
    }

    public function destroy(Outlet $outlet)
    {
        $outlet->delete();
        return back()->with('success', 'Outlet berhasil dihapus.');
    }
}