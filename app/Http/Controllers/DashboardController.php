<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $rules = [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];
        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }
        $validated = $request->validate($rules);
        $now = now();
        $latestTransactionDate = DB::table('weight_transactions')->max('created_at');
        $defaultEnd = $latestTransactionDate
            ? Carbon::parse($latestTransactionDate)->endOfMonth()
            : $now->copy()->endOfMonth();
        $defaultStart = $defaultEnd->copy()->startOfMonth()->subMonths(11);
        $fromDate = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : $defaultStart->copy()->startOfDay();
        $toDate = isset($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : $defaultEnd->copy()->endOfDay();
        $chartMonthStart = $fromDate->copy()->startOfMonth();
        $chartMonthEnd = $toDate->copy()->startOfMonth();
        $chartMonths = collect(range(0, (int) $chartMonthStart->diffInMonths($chartMonthEnd)))->map(
            fn ($offset) => $chartMonthStart->copy()->addMonths($offset)
        );

        $rangeTransactions = DB::table('weight_transactions')
            ->whereBetween('created_at', [$fromDate, $toDate]);

        $monthlyRows = DB::table('weight_transactions')
            ->selectRaw("TO_CHAR(created_at, 'YYYY-MM') AS month_key")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->selectRaw('COALESCE(SUM(real_net), 0) AS net_weight')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->groupByRaw("TO_CHAR(created_at, 'YYYY-MM')")
            ->get()
            ->keyBy('month_key');

        $recentTransactions = DB::table('weight_transactions')
            ->select(['id', 'transaction_id', 'vehicle_no', 'customer_name', 'vendor_name', 'material', 'real_net', 'status', 'created_at'])
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $statusRows = DB::table('weight_transactions')
            ->selectRaw("COALESCE(NULLIF(TRIM(status), ''), 'Unknown') AS status_name")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->groupBy('status_name')
            ->orderByDesc('transaction_count')
            ->get();

        $materialRows = DB::table('weight_transactions')
            ->selectRaw("COALESCE(NULLIF(TRIM(material), ''), 'Unspecified') AS material_name")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->groupBy('material_name')
            ->orderByDesc('transaction_count')
            ->limit(6)
            ->get();

        return view('dashboard', [
            'transactionCount' => (clone $rangeTransactions)->count(),
            'netWeight' => (float) (clone $rangeTransactions)->sum('real_net'),
            'customerCount' => DB::table('w_customer')->whereNull('deleted_at')->count(),
            'vendorCount' => DB::table('w_vendor')->whereNull('deleted_at')->count(),
            'chartPeriod' => $fromDate->format('d M Y').' – '.$toDate->format('d M Y'),
            'fromDate' => $fromDate->format('Y-m-d'),
            'toDate' => $toDate->format('Y-m-d'),
            'monthLabels' => $chartMonths->map(fn ($month) => $month->format('M y'))->values(),
            'monthlyTransactions' => $chartMonths->map(fn ($month) => (int) ($monthlyRows[$month->format('Y-m')]->transaction_count ?? 0))->values(),
            'monthlyNetWeight' => $chartMonths->map(fn ($month) => (float) ($monthlyRows[$month->format('Y-m')]->net_weight ?? 0))->values(),
            'statusLabels' => $statusRows->pluck('status_name')->values(),
            'statusCounts' => $statusRows->pluck('transaction_count')->map(fn ($count) => (int) $count)->values(),
            'materialLabels' => $materialRows->pluck('material_name')->values(),
            'materialCounts' => $materialRows->pluck('transaction_count')->map(fn ($count) => (int) $count)->values(),
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
