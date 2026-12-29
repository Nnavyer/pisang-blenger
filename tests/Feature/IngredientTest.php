<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function crew(): User
    {
        return User::factory()->create(['role' => 'crew']);
    }

    private function bahan(array $attrs = []): Ingredient
    {
        return Ingredient::create($attrs + [
            'name' => 'Pisang Kepok', 'unit' => 'pcs', 'stock' => 200, 'min_stock' => 30, 'cost_per_unit' => 1500,
        ]);
    }

    private function dataBaru(array $override = []): array
    {
        return $override + [
            'name' => 'Susu Kental Manis', 'unit' => 'ml', 'stock' => 1000, 'min_stock' => 200, 'cost_per_unit' => 25,
        ];
    }

    // ---------------- Hak akses ----------------

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/ingredients')->assertRedirect('/login');
        $this->get('/ingredients/create')->assertRedirect('/login');
    }

    public function test_owner_dan_crew_dapat_melihat_daftar_bahan(): void
    {
        $this->bahan();

        $this->actingAs($this->owner())->get('/ingredients')->assertOk()->assertSee('Pisang Kepok');
        $this->actingAs($this->crew())->get('/ingredients')->assertOk()->assertSee('Pisang Kepok');
    }

    public function test_crew_tidak_melihat_tombol_tambah_edit_hapus(): void
    {
        $this->bahan();

        $this->actingAs($this->crew())->get('/ingredients')
            ->assertDontSee('Tambah Bahan')
            ->assertDontSee('Edit Bahan')
            ->assertDontSee('Hapus Bahan');
    }

    public function test_crew_ditolak_membuka_atau_mengubah_master_bahan(): void
    {
        $bahan = $this->bahan();
        $this->actingAs($this->crew());

        $this->get('/ingredients/create')->assertForbidden();
        $this->post('/ingredients', $this->dataBaru())->assertForbidden();
        $this->get("/ingredients/{$bahan->id}/edit")->assertForbidden();
        $this->put("/ingredients/{$bahan->id}", $this->dataBaru())->assertForbidden();
        $this->delete("/ingredients/{$bahan->id}")->assertForbidden();

        $this->assertDatabaseCount('ingredients', 1);
        $this->assertSame('Pisang Kepok', $bahan->fresh()->name);
    }

    // ---------------- CRUD (owner) ----------------

    public function test_owner_dapat_menambah_bahan(): void
    {
        $this->actingAs($this->owner())
            ->post('/ingredients', $this->dataBaru())
            ->assertRedirect('/ingredients')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ingredients', ['name' => 'Susu Kental Manis', 'unit' => 'ml']);
    }

    public function test_validasi_tambah_bahan(): void
    {
        $this->bahan(['name' => 'Keju']);
        $this->actingAs($this->owner());

        $this->post('/ingredients', $this->dataBaru(['name' => '']))->assertSessionHasErrors('name');
        $this->post('/ingredients', $this->dataBaru(['name' => 'Keju']))->assertSessionHasErrors('name'); // duplikat
        $this->post('/ingredients', $this->dataBaru(['unit' => 'karung']))->assertSessionHasErrors('unit');
        $this->post('/ingredients', $this->dataBaru(['stock' => -1]))->assertSessionHasErrors('stock');
        $this->post('/ingredients', $this->dataBaru(['min_stock' => 'abc']))->assertSessionHasErrors('min_stock');
        $this->post('/ingredients', $this->dataBaru(['cost_per_unit' => -5]))->assertSessionHasErrors('cost_per_unit');

        $this->assertDatabaseCount('ingredients', 1);
    }

    public function test_owner_dapat_mengubah_bahan_tetapi_stok_tidak_ikut_berubah(): void
    {
        $bahan = $this->bahan();

        $this->actingAs($this->owner())
            ->put("/ingredients/{$bahan->id}", [
                'name' => 'Pisang Ambon', 'unit' => 'pcs', 'min_stock' => 50, 'cost_per_unit' => 2000,
                'stock' => 99999, // upaya mengubah stok lewat edit
            ])
            ->assertRedirect('/ingredients');

        $bahan->refresh();
        $this->assertSame('Pisang Ambon', $bahan->name);
        $this->assertEquals(2000, $bahan->cost_per_unit);
        $this->assertEquals(200, $bahan->stock); // stok tetap
    }

    public function test_edit_boleh_memakai_nama_sendiri_tetapi_tidak_nama_bahan_lain(): void
    {
        $a = $this->bahan(['name' => 'A']);
        $this->bahan(['name' => 'B']);
        $this->actingAs($this->owner());

        $this->put("/ingredients/{$a->id}", ['name' => 'A', 'unit' => 'pcs', 'min_stock' => 1, 'cost_per_unit' => 1])
            ->assertSessionHasNoErrors();
        $this->put("/ingredients/{$a->id}", ['name' => 'B', 'unit' => 'pcs', 'min_stock' => 1, 'cost_per_unit' => 1])
            ->assertSessionHasErrors('name');
    }

    public function test_owner_dapat_menghapus_bahan_yang_belum_dipakai(): void
    {
        $bahan = $this->bahan();

        $this->actingAs($this->owner())
            ->delete("/ingredients/{$bahan->id}")
            ->assertRedirect('/ingredients')
            ->assertSessionHas('success');

        $this->assertModelMissing($bahan);
    }

    public function test_bahan_yang_dipakai_resep_tidak_boleh_dihapus(): void
    {
        $bahan = $this->bahan();
        $menu = Menu::create(['name' => 'Menu Uji', 'category' => 'Original', 'price' => 15000, 'is_available' => true]);
        $menu->ingredients()->attach($bahan->id, ['quantity_needed' => 2]);

        $this->actingAs($this->owner())
            ->delete("/ingredients/{$bahan->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($bahan);
        $this->assertDatabaseCount('menu_ingredients', 1);
    }

    public function test_bahan_yang_punya_riwayat_opname_tidak_boleh_dihapus(): void
    {
        $bahan = $this->bahan();
        $user = $this->crew();
        StockOpname::create([
            'opname_date' => now()->toDateString(), 'user_id' => $user->id, 'ingredient_id' => $bahan->id,
            'system_stock' => 200, 'physical_stock' => 198, 'difference' => -2,
        ]);

        $this->actingAs($this->owner())
            ->delete("/ingredients/{$bahan->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($bahan);
    }

    // ---------------- Pencarian & filter ----------------

    public function test_pencarian_nama_dan_filter_stok_menipis(): void
    {
        $this->bahan(['name' => 'Pisang Kepok', 'stock' => 200, 'min_stock' => 30]);
        $this->bahan(['name' => 'Keju Cheddar', 'stock' => 100, 'min_stock' => 400]); // menipis
        $this->actingAs($this->owner());

        $this->get('/ingredients?search=keju')->assertSee('Keju Cheddar')->assertDontSee('Pisang Kepok');
        $this->get('/ingredients?status=menipis')->assertSee('Keju Cheddar')->assertDontSee('Pisang Kepok');
        $this->get('/ingredients?status=aman')->assertSee('Pisang Kepok')->assertDontSee('Keju Cheddar');
    }

    public function test_stok_tepat_di_batas_minimum_dihitung_menipis(): void
    {
        $this->bahan(['name' => 'Tepat Batas', 'stock' => 30, 'min_stock' => 30]);

        $this->actingAs($this->owner())->get('/ingredients?status=menipis')->assertSee('Tepat Batas');
    }
}
