<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private User $crew;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crew = User::factory()->create(['role' => 'crew']);
    }

    private function bahan(string $nama, float $stock, string $unit = 'pcs'): Ingredient
    {
        return Ingredient::create([
            'name' => $nama, 'unit' => $unit, 'stock' => $stock, 'min_stock' => 10, 'cost_per_unit' => 1000,
        ]);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/stock-opnames')->assertRedirect('/login');
        $this->get('/stock-opnames/create')->assertRedirect('/login');
        $this->post('/stock-opnames', [])->assertRedirect('/login');
    }

    public function test_form_opname_menampilkan_semua_bahan(): void
    {
        $this->bahan('Pisang Kepok', 200);
        $this->bahan('Keju Cheddar', 3000, 'gram');

        $this->actingAs($this->crew)->get('/stock-opnames/create')
            ->assertOk()
            ->assertSee('Pisang Kepok')
            ->assertSee('Keju Cheddar');
    }

    public function test_selisih_kurang_stok_disesuaikan_dan_riwayat_tersimpan(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);

        $this->actingAs($this->crew)
            ->post('/stock-opnames', ['items' => [$pisang->id => ['physical_stock' => 195, 'note' => 'ada yang busuk']]])
            ->assertRedirect('/stock-opnames')
            ->assertSessionHas('success');

        $this->assertEquals(195, $pisang->fresh()->stock);

        $opname = StockOpname::firstOrFail();
        $this->assertSame($this->crew->id, $opname->user_id);
        $this->assertSame($pisang->id, $opname->ingredient_id);
        $this->assertEquals(200, $opname->system_stock);
        $this->assertEquals(195, $opname->physical_stock);
        $this->assertEquals(-5, $opname->difference);
        $this->assertSame('ada yang busuk', $opname->note);
        $this->assertSame(now('Asia/Jakarta')->toDateString(), $opname->opname_date->toDateString());
    }

    public function test_selisih_lebih(): void
    {
        $keju = $this->bahan('Keju Cheddar', 3000, 'gram');

        $this->actingAs($this->crew)->post('/stock-opnames', ['items' => [$keju->id => ['physical_stock' => 3050.5]]]);

        $this->assertEquals(3050.5, (float) $keju->fresh()->stock);
        $this->assertEquals(50.5, (float) StockOpname::firstOrFail()->difference);
    }

    public function test_stok_sesuai_tetap_dicatat_dengan_selisih_nol(): void
    {
        $box = $this->bahan('Box Kemasan', 150);

        $this->actingAs($this->crew)->post('/stock-opnames', ['items' => [$box->id => ['physical_stock' => 150]]]);

        $this->assertEquals(150, $box->fresh()->stock);
        $this->assertEquals(0, StockOpname::firstOrFail()->difference);
    }

    public function test_stok_fisik_nol_diperbolehkan(): void
    {
        $box = $this->bahan('Box Kemasan', 150);

        $this->actingAs($this->crew)->post('/stock-opnames', ['items' => [$box->id => ['physical_stock' => 0]]]);

        $this->assertEquals(0, $box->fresh()->stock);
        $this->assertEquals(-150, StockOpname::firstOrFail()->difference);
    }

    public function test_baris_kosong_dilewati(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);
        $keju = $this->bahan('Keju Cheddar', 3000, 'gram');

        $this->actingAs($this->crew)->post('/stock-opnames', ['items' => [
            $pisang->id => ['physical_stock' => 190, 'note' => ''],
            $keju->id => ['physical_stock' => '', 'note' => ''],
        ]]);

        $this->assertDatabaseCount('stock_opnames', 1);
        $this->assertEquals(190, $pisang->fresh()->stock);
        $this->assertEquals(3000, $keju->fresh()->stock); // tidak disentuh
    }

    public function test_semua_baris_kosong_ditolak(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);

        $this->actingAs($this->crew)
            ->post('/stock-opnames', ['items' => [$pisang->id => ['physical_stock' => '']]])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('stock_opnames', 0);
        $this->assertEquals(200, $pisang->fresh()->stock);
    }

    public function test_tanpa_items_ditolak(): void
    {
        $this->actingAs($this->crew)->post('/stock-opnames', [])->assertSessionHasErrors('items');
    }

    public function test_stok_fisik_negatif_atau_bukan_angka_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);
        $keju = $this->bahan('Keju Cheddar', 3000, 'gram');

        // Satu baris valid + satu baris tidak valid => semuanya harus batal.
        $this->actingAs($this->crew)
            ->post('/stock-opnames', ['items' => [
                $pisang->id => ['physical_stock' => 190],
                $keju->id => ['physical_stock' => -1],
            ]])
            ->assertSessionHasErrors('items.'.$keju->id.'.physical_stock');

        $this->actingAs($this->crew)
            ->post('/stock-opnames', ['items' => [$pisang->id => ['physical_stock' => 'abc']]])
            ->assertSessionHasErrors('items.'.$pisang->id.'.physical_stock');

        $this->assertDatabaseCount('stock_opnames', 0);
        $this->assertEquals(200, $pisang->fresh()->stock);
        $this->assertEquals(3000, $keju->fresh()->stock);
    }

    public function test_bahan_yang_tidak_ada_menggagalkan_seluruh_proses(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);

        $this->actingAs($this->crew)
            ->post('/stock-opnames', ['items' => [
                $pisang->id => ['physical_stock' => 190],
                99999 => ['physical_stock' => 5],
            ]])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('stock_opnames', 0);
        $this->assertEquals(200, $pisang->fresh()->stock);
    }

    public function test_stok_sistem_diambil_dari_database_bukan_dari_input_pengguna(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);

        $this->actingAs($this->crew)->post('/stock-opnames', ['items' => [$pisang->id => [
            'physical_stock' => 190,
            'system_stock' => 999,   // dipalsukan
            'difference' => 12345,   // dipalsukan
        ]]]);

        $opname = StockOpname::firstOrFail();
        $this->assertEquals(200, $opname->system_stock);
        $this->assertEquals(-10, $opname->difference);
    }

    public function test_owner_juga_dapat_melakukan_opname(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);

        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->post('/stock-opnames', ['items' => [$pisang->id => ['physical_stock' => 180]]])
            ->assertRedirect('/stock-opnames');

        $this->assertEquals(180, $pisang->fresh()->stock);
    }

    public function test_riwayat_menampilkan_data_dan_dapat_difilter(): void
    {
        $pisang = $this->bahan('Pisang Kepok', 200);
        $keju = $this->bahan('Keju Cheddar', 3000, 'gram');

        // Catatan dibuat unik per baris karena nama bahan juga muncul di dropdown filter.
        $base = ['user_id' => $this->crew->id, 'system_stock' => 10, 'physical_stock' => 9, 'difference' => -1];
        StockOpname::create($base + ['opname_date' => '2026-12-01', 'ingredient_id' => $pisang->id, 'note' => 'catatan-baris-pisang']);
        StockOpname::create($base + ['opname_date' => '2026-12-02', 'ingredient_id' => $keju->id, 'note' => 'catatan-baris-keju']);

        $this->actingAs($this->crew);

        $this->get('/stock-opnames')->assertOk()->assertSee('catatan-baris-pisang')->assertSee('catatan-baris-keju');
        $this->get('/stock-opnames?ingredient_id='.$pisang->id)
            ->assertSee('catatan-baris-pisang')->assertDontSee('catatan-baris-keju');
        $this->get('/stock-opnames?date=2026-12-02')
            ->assertSee('catatan-baris-keju')->assertDontSee('catatan-baris-pisang');
    }

    public function test_riwayat_kosong(): void
    {
        $this->actingAs($this->crew)->get('/stock-opnames')->assertOk()->assertSee('Belum ada riwayat stock opname.');
    }
}
