<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $users = User::with('outlet')
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })
            ->when($role, function ($q) use ($role) {
                $q->where('role', $role);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search', 'role'));
    }

    public function create()
    {
        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();

        return view('users.create', compact('outlets'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(['owner', 'crew'])],
            'outlet_id' => ['required_if:role,crew', 'nullable', 'exists:outlets,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'outlet_id.required_if' => 'Outlet wajib dipilih untuk akun Crew.',
        ]);

        $outlet = !empty($validated['outlet_id'])
            ? Outlet::find($validated['outlet_id'])
            : null;

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'outlet_id' => $outlet?->id,
            'outlet_name' => $outlet?->name ?? 'Outlet Utama',
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();

        return view('users.edit', compact('user', 'outlets'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['owner', 'crew'])],
            'outlet_id' => ['required_if:role,crew', 'nullable', 'exists:outlets,id'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'outlet_id.required_if' => 'Outlet wajib dipilih untuk akun Crew.',
        ]);

        $outlet = !empty($validated['outlet_id'])
            ? Outlet::find($validated['outlet_id'])
            : null;

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'outlet_id' => $outlet?->id,
            'outlet_name' => $outlet?->name ?? 'Outlet Utama',
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}