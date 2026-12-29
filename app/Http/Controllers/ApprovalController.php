<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\RestockRequest;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApprovalController extends Controller
{
    // Owner melihat semua pengajuan, crew hanya miliknya.
    public function index()
    {
        $own = fn ($column) => fn ($q) => $q->where($column, auth()->id());
        $crew = ! auth()->user()->isOwner();

        return view('approvals.index', [
            'ingredients' => Ingredient::withoutGlobalScope('disetujui')->with('requester')
                ->whereNotNull('requested_by')->when($crew, $own('requested_by'))
                ->orderByRaw("approval_status = 'menunggu' desc")->latest()->limit(30)->get(),
            'restocks' => RestockRequest::with(['ingredient', 'user', 'reviewer'])
                ->when($crew, $own('user_id'))
                ->orderByRaw("status = 'menunggu' desc")->latest()->paginate(20),
        ]);
    }

    public function restock(Request $request, RestockRequest $restock)
    {
        $data = $request->validate([
            'action' => 'required|in:setuju,tolak',
            'quantity' => 'required_if:action,setuju|nullable|numeric|gt:0|max:99999999.99',
            'reason' => 'required_if:action,tolak|nullable|string|max:255',
        ], ['reason.required_if' => 'Alasan penolakan wajib diisi.']);

        DB::transaction(function () use ($restock, $data) {
            $locked = RestockRequest::lockForUpdate()->findOrFail($restock->id);
            abort_if($locked->status !== 'menunggu', 409, 'Pengajuan sudah diproses.');

            if ($data['action'] === 'setuju') {
                self::applyRestock($locked, (float) $data['quantity']);
            } else {
                $locked->update(['status' => 'ditolak', 'reject_reason' => $data['reason'],
                    'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
            }
        });

        return back()->with('success', 'Pengajuan restock diproses.');
    }

    // Satu-satunya jalur penambahan stok dari restock. Dipanggil di dalam transaksi DB.
    public static function applyRestock(RestockRequest $restock, float $quantity): void
    {
        $ingredient = Ingredient::lockForUpdate()->findOrFail($restock->ingredient_id);
        $before = (float) $ingredient->stock;
        $after = round($before + $quantity, 2);
        abort_if($after > 99999999.99, 422, 'Total stok melebihi batas.');

        $ingredient->update(['stock' => $after]);
        $restock->update(['status' => 'disetujui', 'approved_quantity' => $quantity,
            'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        StockMovement::create([
            'ingredient_id' => $ingredient->id, 'user_id' => $restock->user_id,
            'type' => 'masuk', 'quantity' => $quantity,
            'stock_before' => $before, 'stock_after' => $after,
            'note' => "Restock #{$restock->id}, disetujui " . auth()->user()->name,
        ]);
    }

    public function ingredient(Request $request, int $id)
    {
        $data = $request->validate([
            'action' => 'required|in:setuju,tolak',
            'reason' => 'required_if:action,tolak|nullable|string|max:255',
        ], ['reason.required_if' => 'Alasan penolakan wajib diisi.']);

        Ingredient::withoutGlobalScope('disetujui')->where('approval_status', 'menunggu')->findOrFail($id)->update([
            'approval_status' => $data['action'] === 'setuju' ? 'disetujui' : 'ditolak',
            'reject_reason' => $data['action'] === 'tolak' ? $data['reason'] : null,
            'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan bahan diproses.');
    }

    public function nota(RestockRequest $restock)
    {
        abort_unless(auth()->user()->isOwner() || $restock->user_id === auth()->id(), 403);

        return Storage::disk('local')->response($restock->proof_path);
    }
}
