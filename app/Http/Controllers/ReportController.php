<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Outlet;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function getFilteredData(Request $request)
    {
        $startDate = $request->input(
            'start_date',
            now()->startOfMonth()->toDateString()
        );

        $endDate = $request->input(
            'end_date',
            now()->toDateString()
        );

        $cashier = trim($request->input('cashier', ''));

        // Hanya transaksi yang selesai dan sudah dibayar
        $query = Transaction::with([
                'channel',
                'paymentMethod',
                'user.outlet'
            ])
            ->where('status', 'selesai')
            ->where('payment_status', 'paid')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($request->filled('channel_id')) {
            $query->where('channel_id', $request->channel_id);
        }

        if ($request->filled('outlet_id')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('outlet_id', $request->outlet_id);
            });
        }

        if ($cashier !== '') {
            $query->whereHas('user', function ($q) use ($cashier) {
                $q->where('name', 'like', "%{$cashier}%");
            });
        }

        $transactions = $query->latest()->get();

        $totalOmzet = $transactions->sum('total_amount');
        $totalHpp = $transactions->sum('total_hpp');
        $totalProfit = $totalOmzet - $totalHpp;

        $byChannel = $transactions
            ->groupBy(fn ($t) => $t->channel?->name ?? 'Tidak diketahui')
            ->map(function ($group) {
                $omzet = $group->sum('total_amount');
                $hpp = $group->sum('total_hpp');

                return [
                    'count' => $group->count(),
                    'omzet' => $omzet,
                    'hpp' => $hpp,
                    'profit' => $omzet - $hpp,
                ];
            });

        $byOutlet = $transactions
            ->groupBy(fn ($t) => $t->user?->outlet?->name ?? $t->user?->outlet_name ?? 'Outlet Utama')
            ->map(function ($group) {
                $omzet = $group->sum('total_amount');
                $hpp = $group->sum('total_hpp');

                return [
                    'count' => $group->count(),
                    'omzet' => $omzet,
                    'hpp' => $hpp,
                    'profit' => $omzet - $hpp,
                ];
            });

        // Traffic Jam Ramai Outlet
        $peakHours = $transactions
            ->groupBy(fn ($t) => $t->created_at->format('H'))
            ->sortKeys()
            ->map(function ($group, $hour) {
                return [
                    'hour' => $hour . ':00',
                    'count' => $group->count(),
                    'omzet' => $group->sum('total_amount'),
                ];
            });

        $hours = $peakHours->pluck('hour')->values()->all();
        $orderCounts = $peakHours->pluck('count')->values()->all();
        $maxOrderCount = max($orderCounts ?: [1]);

        return compact(
            'transactions',
            'totalOmzet',
            'totalHpp',
            'totalProfit',
            'byChannel',
            'byOutlet',
            'peakHours',
            'hours',
            'orderCounts',
            'maxOrderCount',
            'startDate',
            'endDate',
            'cashier'
        );
    }

    public function index(Request $request)
    {
        if (!auth()->user()->isOwner()) {
            abort(403, 'Akses khusus Owner.');
        }

        $data = $this->getFilteredData($request);
        $data['channels'] = Channel::where('is_active', true)->get();
        $data['outlets'] = Outlet::where('is_active', true)->orderBy('name')->get();

        return view('reports.index', $data);
    }

    public function exportCsv(Request $request)
    {
        if (!auth()->user()->isOwner()) {
            abort(403);
        }

        $data = $this->getFilteredData($request);

        $filename = "Laporan_PisangBlenger_{$data['startDate']}_sd_{$data['endDate']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Kode Invoice',
                'Waktu',
                'Outlet',
                'Channel',
                'Metode Bayar',
                'Kasir',
                'Omzet (Rp)',
                'HPP (Rp)',
                'Profit (Rp)'
            ]);

            foreach ($data['transactions'] as $trx) {
                fputcsv($handle, [
                    $trx->invoice_code,
                    $trx->created_at->format('Y-m-d H:i:s'),
                    $trx->user?->outlet?->name ?? $trx->user?->outlet_name ?? 'Outlet Utama',
                    $trx->channel?->name ?? '-',
                    $trx->paymentMethod?->name ?? '-',
                    $trx->user?->name ?? '-',
                    $trx->total_amount,
                    $trx->total_hpp,
                    $trx->total_amount - $trx->total_hpp,
                ]);
            }

            fputcsv($handle, []);

            fputcsv($handle, [
                'TOTAL RINGKASAN',
                '',
                '',
                '',
                '',
                '',
                $data['totalOmzet'],
                $data['totalHpp'],
                $data['totalProfit']
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['TRAFFIC JAM RAMAI OUTLET']);
            fputcsv($handle, ['Jam', 'Jumlah Order', 'Omzet (Rp)']);

            foreach ($data['peakHours'] as $row) {
                fputcsv($handle, [
                    $row['hour'],
                    $row['count'],
                    $row['omzet'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv'
        ]);
    }

    public function exportPdf(Request $request)
    {
        if (!auth()->user()->isOwner()) {
            abort(403);
        }

        $data = $this->getFilteredData($request);

        $pdf = Pdf::loadView('reports.pdf', $data);

        return $pdf->download(
            "Laporan_PisangBlenger_{$data['startDate']}_sd_{$data['endDate']}.pdf"
        );
    }
}