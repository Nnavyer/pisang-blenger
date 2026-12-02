# Panduan Integrasi: Bahan Baku, Restock & Stock Opname

Modul ini terdiri dari **file baru** (aman, tidak menimpa pekerjaan teman) dan **2 edit kecil** di file yang sudah ada.

## 1. Salin file baru

Ekstrak ZIP ini **di folder root project** (`pisang-blenger`), sehingga struktur foldernya menyatu:

```
app/Http/Controllers/IngredientController.php
app/Http/Controllers/StockOpnameController.php
app/Support/Qty.php
routes/inventory.php
resources/views/ingredients/   (index, create, edit, _form, restock)
resources/views/stock-opnames/ (index, create)
tests/Feature/IngredientTest.php, RestockTest.php, StockOpnameTest.php
```

Tidak perlu migrasi baru: tabel `ingredients` dan `stock_opnames` sudah ada.

## 2. Edit `routes/web.php` (tambah 2 baris di paling bawah)

```php
// Bahan Baku, Restock & Stock Opname (lihat routes/inventory.php)
require __DIR__.'/inventory.php';
```

## 3. Edit `resources/views/layouts/app.blade.php` (navigasi bawah)

**a. Menu Owner**: cari baris ini (di bagian "Menu Khusus Owner", item "Bahan & Channel"):

```blade
<a href="#" class="item" onclick="alert('Modul Stok & Channel Beloman')">
```

ganti dengan:

```blade
<a href="{{ route('ingredients.index') }}" class="item {{ request()->routeIs('ingredients.*', 'stock-opnames.*') ? 'active' : '' }}">
```

**b. Menu Crew**: cari blok placeholder Stock Opname:

```blade
<a href="#" class="item" onclick="alert('Modul Stock Opname Beloman')">
    <div class="col">
        <ion-icon name="clipboard-outline"></ion-icon>
        <strong>Stock Opname</strong>
    </div>
</a>
```

ganti dengan dua item ini:

```blade
<a href="{{ route('ingredients.index') }}" class="item {{ request()->routeIs('ingredients.*') ? 'active' : '' }}">
    <div class="col">
        <ion-icon name="cube-outline"></ion-icon>
        <strong>Bahan</strong>
    </div>
</a>
<a href="{{ route('stock-opnames.create') }}" class="item {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
    <div class="col">
        <ion-icon name="clipboard-outline"></ion-icon>
        <strong>Stock Opname</strong>
    </div>
</a>
```

> Kalau muncul konflik Git di file layout ini (karena teman menambah menu di titik yang sama),
> pilih **Accept Both Changes** lalu hapus baris placeholder `alert('Modul Stock Opname Beloman')`.

## 4. Jalankan test

```bash
php artisan test --filter="IngredientTest|RestockTest|StockOpnameTest"
```

Hasil yang diharapkan: **37 test lulus**.
(`ExampleTest` bawaan Laravel akan gagal karena `/` kini redirect ke login. Itu bukan dari modul ini.
Perbaikannya: ubah `->assertStatus(200)` jadi `->assertRedirect('/login')` di `tests/Feature/ExampleTest.php`.)

## Hak akses

| Fitur | Owner | Crew |
|---|:-:|:-:|
| Lihat daftar bahan, Restock | ✓ | ✓ |
| Tambah / Edit / Hapus bahan | ✓ | — (403) |
| Stock Opname + riwayat | ✓ | ✓ |

## Aturan penting yang sudah diterapkan

- Stok **tidak bisa diubah lewat form Edit**; hanya lewat Restock (selalu menambah, harus > 0) atau Stock Opname (tercatat di riwayat).
- Bahan yang masih dipakai di resep menu atau punya riwayat opname **tidak bisa dihapus**.
- Opname: selisih = stok fisik − stok sistem, dihitung server dari stok di database (bukan dari input pengguna). Semua baris disimpan dalam satu transaksi: kalau satu baris tidak valid, tidak ada yang tersimpan.
- Peringatan "Menipis" memakai aturan yang sama dengan dashboard: `stok <= min_stock`.
