<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // GET /api/reports/summary?period=hari|minggu|bulan
    public function summary(Request $request)
    {
        $query = Transaction::where('status', 'SUKSES');
        $query = $this->applyPeriod($query, $request->period ?? 'hari');

        $totalPenjualan  = (int) $query->sum('total');
        $totalTransaksi  = $query->count();
        $totalModal      = (int) $query->join('transaction_items', 'transactions.id', '=', 'transaction_items.transaction_id')
                                       ->join('products', 'transaction_items.product_id', '=', 'products.id')
                                       ->sum(DB::raw('transaction_items.qty * products.capital_price'));
        $labaBersih      = $totalPenjualan - $totalModal;
        $growth          = $this->calcGrowth($request->period ?? 'hari');

        return response()->json([
            'total_penjualan' => $totalPenjualan,
            'total_transaksi' => $totalTransaksi,
            'laba_bersih'     => $labaBersih,
            'growth'          => $growth,
            'period'          => $request->period ?? 'hari',
        ]);
    }

    // GET /api/reports/chart?period=hari|minggu|bulan
    public function chart(Request $request)
    {
        $period = $request->period ?? 'hari';

        if ($period === 'hari') {
            // Hourly breakdown today
            $data = Transaction::where('status', 'SUKSES')
                ->whereDate('created_at', today())
                ->selectRaw('HOUR(created_at) as hour, SUM(total) as penjualan')
                ->groupBy('hour')
                ->orderBy('hour')
                ->get()
                ->map(fn($row) => [
                    'label'     => str_pad($row->hour, 2, '0', STR_PAD_LEFT) . ':00',
                    'penjualan' => (int) $row->penjualan,
                ]);
        } elseif ($period === 'minggu') {
            // Daily breakdown this week
            $data = Transaction::where('status', 'SUKSES')
                ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->selectRaw('DATE(created_at) as date, SUM(total) as penjualan')
                ->groupBy('date')
                ->orderBy('date')
                ->get()
                ->map(fn($row) => [
                    'label'     => \Carbon\Carbon::parse($row->date)->translatedFormat('D'),
                    'penjualan' => (int) $row->penjualan,
                ]);
        } else {
            // Weekly breakdown this month
            $data = Transaction::where('status', 'SUKSES')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->selectRaw('WEEK(created_at, 1) as week, SUM(total) as penjualan')
                ->groupBy('week')
                ->orderBy('week')
                ->get()
                ->map(fn($row) => [
                    'label'     => 'Minggu ' . ($row->week % 4 + 1),
                    'penjualan' => (int) $row->penjualan,
                ]);
        }

        return response()->json($data);
    }

    // GET /api/reports/top-products?limit=5
    public function topProducts(Request $request)
    {
        $limit = min((int) ($request->limit ?? 5), 20);

        $products = TransactionItem::join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transactions.status', 'SUKSES')
            ->selectRaw('product_id, product_name, SUM(qty) as sold, SUM(transaction_items.subtotal) as revenue')
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('sold')
            ->limit($limit)
            ->get()
            ->map(fn($row) => [
                'product_id'   => $row->product_id,
                'product_name' => $row->product_name,
                'sold'         => (int) $row->sold,
                'revenue'      => (int) $row->revenue,
            ]);

        return response()->json($products);
    }

    private function applyPeriod($query, string $period)
    {
        return match($period) {
            'minggu' => $query->whereBetween('transactions.created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'bulan'  => $query->whereMonth('transactions.created_at', now()->month)->whereYear('transactions.created_at', now()->year),
            default  => $query->whereDate('transactions.created_at', today()),
        };
    }

    private function calcGrowth(string $period): float
    {
        $current  = $this->applyPeriod(Transaction::where('status', 'SUKSES'), $period)->sum('total');

        $previous = match($period) {
            'minggu' => Transaction::where('status', 'SUKSES')
                ->whereBetween('transactions.created_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()])
                ->sum('total'),
            'bulan'  => Transaction::where('status', 'SUKSES')
                ->whereMonth('transactions.created_at', now()->subMonth()->month)
                ->whereYear('transactions.created_at', now()->subMonth()->year)
                ->sum('total'),
            default  => Transaction::where('status', 'SUKSES')
                ->whereDate('transactions.created_at', today()->subDay())
                ->sum('total'),
        };

        if ($previous == 0) return 0;
        return round((($current - $previous) / $previous) * 100, 1);
    }
}
