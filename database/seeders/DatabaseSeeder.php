<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Demo Wajib untuk Sidang (Owner & Crew)
        User::create([
            'name' => 'Owner Pisang Blenger',
            'email' => 'owner@pisangblenger.com',
            'password' => Hash::make('password123'),
            'role' => 'owner',
        ]);

        User::create([
            'name' => 'Crew Outlet 1',
            'email' => 'crew@pisangblenger.com',
            'password' => Hash::make('password123'),
            'role' => 'crew',
        ]);

        // 2. Master Channel sesuai hasil wawancara
        $channels = [
            ['name' => 'Takeaway / Walk-in', 'type' => 'offline'],
            ['name' => 'ShopeeFood', 'type' => 'online'],
            ['name' => 'GoFood', 'type' => 'online'],
            ['name' => 'GrabFood', 'type' => 'online'],
            ['name' => 'TikTokGo', 'type' => 'online'],
            ['name' => 'Qpon', 'type' => 'online'],
        ];
        foreach ($channels as $ch) {
            Channel::create($ch);
        }

        // 3. Master Metode Pembayaran
        $paymentMethods = [
            ['name' => 'Cash'],
            ['name' => 'QRIS'],
            ['name' => 'Debit'],
            ['name' => 'Transfer'],
            ['name' => 'App Merchant'],
            ['name' => 'Pembayaran Lainnya'],
        ];
        foreach ($paymentMethods as $pm) {
            PaymentMethod::create($pm);
        }

        // 4. Master Bahan Baku
        $pisang = Ingredient::create(['name' => 'Pisang Kepok', 'unit' => 'pcs', 'stock' => 200, 'min_stock' => 30, 'cost_per_unit' => 1500]);
        $cokelat = Ingredient::create(['name' => 'Cokelat Glaze', 'unit' => 'gram', 'stock' => 5000, 'min_stock' => 500, 'cost_per_unit' => 50]);
        $keju = Ingredient::create(['name' => 'Keju Cheddar', 'unit' => 'gram', 'stock' => 3000, 'min_stock' => 400, 'cost_per_unit' => 100]);
        $box = Ingredient::create(['name' => 'Box Kemasan', 'unit' => 'pcs', 'stock' => 150, 'min_stock' => 25, 'cost_per_unit' => 1000]);

        // 5. Master Menu + Resep Otomatis
        $menuCokelatKeju = Menu::create([
            'name' => 'Pisang Blenger Cokelat Keju',
            'category' => 'Signature',
            'price' => 18000,
            'is_available' => true,
        ]);
        $menuCokelatKeju->ingredients()->attach([
            $pisang->id => ['quantity_needed' => 2],
            $cokelat->id => ['quantity_needed' => 30],
            $keju->id => ['quantity_needed' => 20],
            $box->id => ['quantity_needed' => 1],
        ]);

        $menuCokelat = Menu::create([
            'name' => 'Pisang Blenger Full Cokelat',
            'category' => 'Original',
            'price' => 15000,
            'is_available' => true,
        ]);
        $menuCokelat->ingredients()->attach([
            $pisang->id => ['quantity_needed' => 2],
            $cokelat->id => ['quantity_needed' => 40],
            $box->id => ['quantity_needed' => 1],
        ]);
    }
}