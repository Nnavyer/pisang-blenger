<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;

class ChannelPaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $channels = Channel::when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
            })
            ->orderBy('is_active', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $paymentMethods = PaymentMethod::when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->orderBy('is_active', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        return view('master.channel-payment', compact('channels', 'paymentMethods', 'search'));
    }

    // ==================== CHANNELS ====================
    public function storeChannel(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:channels,name',
            'type' => 'required|in:offline,online',
        ]);

        Channel::create([
            'name' => $request->name,
            'type' => $request->type,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'Channel order berhasil ditambahkan.');
    }

    public function updateChannel(Request $request, Channel $channel)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:channels,name,' . $channel->id,
            'type' => 'required|in:offline,online',
        ]);

        $channel->update([
            'name' => $request->name,
            'type' => $request->type,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'Channel order berhasil diperbarui.');
    }

    public function destroyChannel(Channel $channel)
    {
        if ($channel->transactions()->exists()) {
            return back()->with('error', 'Channel tidak bisa dihapus karena sudah memiliki riwayat transaksi. Silakan nonaktifkan statusnya saja.');
        }

        $channel->delete();
        return back()->with('success', 'Channel order berhasil dihapus.');
    }

    // ==================== PAYMENT METHODS ====================
    public function storePayment(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:payment_methods,name',
        ]);

        PaymentMethod::create([
            'name' => $request->name,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function updatePayment(Request $request, PaymentMethod $paymentMethod)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:payment_methods,name,' . $paymentMethod->id,
        ]);

        $paymentMethod->update([
            'name' => $request->name,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function destroyPayment(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->transactions()->exists()) {
            return back()->with('error', 'Metode pembayaran tidak bisa dihapus karena sudah memiliki riwayat transaksi. Silakan nonaktifkan statusnya saja.');
        }

        $paymentMethod->delete();
        return back()->with('success', 'Metode pembayaran berhasil dihapus.');
    }
}