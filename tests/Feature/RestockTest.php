<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestockTest extends TestCase
{
    use RefreshDatabase;

    private function bahan(float $stock = 200): Ingredient
    {
        return Ingredient::create([
            'name' => 'Pisang Kepok', 'unit' => 'pcs', 'stock' => $stock, 'min_stock' => 30, 'cost_per_unit' => 1500,
        ]);
    }

    private function crew(): User
    {
        return User::factory()->create(['role' => 'crew']);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $bahan = $this->bahan();

        $this->get("/ingredients/{$bahan->id}/restock")->assertRedirect('/login');
        $this->post("/ingredients/{$bahan->id}/restock", ['quantity' => 10])->assertRedirect('/login');
        $this->assertEquals(200, $bahan->fresh()->stock);
    }

    public function test_form_restock_tampil_dengan_stok_saat_ini(): void
    {
        $bahan = $this->bahan();

        $this->actingAs($this->crew())
            ->get("/ingredients/{$bahan->id}/restock")
            ->assertOk()
            ->assertSee('Pisang Kepok')
            ->assertSee('200');
    }

    public function test_crew_dapat_restock_dan_stok_bertambah(): void
    {
        $bahan = $this->bahan(200);

        $this->actingAs($this->crew())
            ->post("/ingredients/{$bahan->id}/restock", ['quantity' => 50])
            ->assertRedirect('/ingredients')
            ->assertSessionHas('success');

        $this->assertEquals(250, $bahan->fresh()->stock);
    }

    public function test_owner_juga_dapat_restock(): void
    {
        $bahan = $this->bahan(10);

        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->post("/ingredients/{$bahan->id}/restock", ['quantity' => 5])
            ->assertRedirect('/ingredients');

        $this->assertEquals(15, $bahan->fresh()->stock);
    }

    public function test_restock_desimal(): void
    {
        $bahan = $this->bahan(10);

        $this->actingAs($this->crew())->post("/ingredients/{$bahan->id}/restock", ['quantity' => 12.5]);

        $this->assertEquals(22.5, (float) $bahan->fresh()->stock);
    }

    public function test_restock_berkali_kali_terakumulasi(): void
    {
        $bahan = $this->bahan(0);
        $this->actingAs($this->crew());

        $this->post("/ingredients/{$bahan->id}/restock", ['quantity' => 10]);
        $this->post("/ingredients/{$bahan->id}/restock", ['quantity' => 15]);

        $this->assertEquals(25, $bahan->fresh()->stock);
    }

    public function test_jumlah_nol_negatif_atau_bukan_angka_ditolak(): void
    {
        $bahan = $this->bahan(200);
        $this->actingAs($this->crew());

        foreach ([0, -5, 'abc', ''] as $nilai) {
            $this->post("/ingredients/{$bahan->id}/restock", ['quantity' => $nilai])->assertSessionHasErrors('quantity');
        }

        $this->assertEquals(200, $bahan->fresh()->stock); // stok tidak berubah / tidak bisa dikurangi
    }

    public function test_restock_yang_melebihi_batas_kolom_ditolak(): void
    {
        $bahan = $this->bahan(99999990);

        $this->actingAs($this->crew())
            ->post("/ingredients/{$bahan->id}/restock", ['quantity' => 100])
            ->assertSessionHasErrors('quantity');

        $this->assertEquals(99999990, $bahan->fresh()->stock);
    }

    public function test_restock_bahan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->crew())->post('/ingredients/9999/restock', ['quantity' => 5])->assertNotFound();
    }
}
