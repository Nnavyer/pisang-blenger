<?php

namespace Tests\Feature;

use App\Models\{Ingredient, RestockRequest, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_persetujuan(): void
    {
        Storage::fake('local');
        $this->seed();
        $crew = User::where('role', 'crew')->first();
        $owner = User::where('role', 'owner')->first();
        $item = Ingredient::first();
        $before = (float) $item->stock;

        $this->actingAs($crew)->get('/ingredients')->assertOk();
        $this->post("/ingredients/{$item->id}/restock", ['quantity' => 5])->assertSessionHasErrors('proof');
        $this->post("/ingredients/{$item->id}/restock", ['quantity' => 5, 'proof' => UploadedFile::fake()->create('n.jpg', 10, 'image/jpeg')]);
        $this->assertEquals($before, (float) $item->fresh()->stock);

        $r = RestockRequest::first();
        $this->patch("/approvals/restocks/{$r->id}", ['action' => 'setuju', 'quantity' => 5])->assertForbidden();
        $this->post('/ingredients', ['name' => 'Bahan Uji', 'type' => 'pelengkap', 'unit' => 'pcs', 'stock' => 1, 'min_stock' => 1, 'cost_per_unit' => 1]);
        $this->assertNull(Ingredient::where('name', 'Bahan Uji')->first());

        $this->actingAs($owner)->get('/approvals')->assertOk();
        $this->patch("/approvals/restocks/{$r->id}", ['action' => 'setuju', 'quantity' => 4])->assertRedirect();
        $this->assertEquals($before + 4, (float) $item->fresh()->stock);
        $this->patch("/approvals/restocks/{$r->id}", ['action' => 'setuju', 'quantity' => 4])->assertStatus(409);
        $id = Ingredient::withoutGlobalScope('disetujui')->where('name', 'Bahan Uji')->value('id');
        $this->patch("/approvals/ingredients/{$id}", ['action' => 'setuju']);
        $this->assertNotNull(Ingredient::find($id));
        $this->actingAs($crew)->get('/pos')->assertOk();
    }
}
