<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserManagesSectors;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        if (!empty($filters['from']) && !empty($filters['to'])
            && Carbon::parse($filters['to'])->lt(Carbon::parse($filters['from']))) {
            return response()->json([
                'success' => false,
                'message' => 'The to date must be on or after the from date.',
                'errors' => ['to' => ['The to date must be on or after the from date.']],
            ], 422);
        }

        $latest = DB::table('weight_transactions')->max('created_at');
        $end = $latest ? Carbon::parse($latest)->endOfMonth() : now()->endOfMonth();
        $start = $end->copy()->startOfMonth()->subMonths(11);
        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : $start->startOfDay();
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'])->endOfDay()
            : (isset($filters['from']) && Carbon::parse($filters['from'])->gt($end)
                ? Carbon::parse($filters['from'])->endOfDay()
                : $end->endOfDay());
        $user = $request->user();
        $admin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);
        $sectorIds = $admin ? [] : UserManagesSectors::query()
            ->where('userId', $user->getKey())
            ->pluck('sectorId')
            ->map(fn ($id) => (int) $id)
            ->all();

        $base = DB::table('weight_transactions')->whereBetween('created_at', [$from, $to]);
        if (! $admin) {
            $base->whereIn('sector_id', $sectorIds);
        }

        $monthlyRows = (clone $base)
            ->selectRaw("TO_CHAR(created_at, 'YYYY-MM') AS month_key")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->selectRaw('COALESCE(SUM(real_net), 0) AS net_weight')
            ->groupByRaw("TO_CHAR(created_at, 'YYYY-MM')")
            ->get()
            ->keyBy('month_key');

        $months = collect(range(0, (int) $from->copy()->startOfMonth()->diffInMonths($to->copy()->startOfMonth())))
            ->map(fn ($offset) => $from->copy()->startOfMonth()->addMonths($offset));

        $statuses = (clone $base)
            ->selectRaw("COALESCE(NULLIF(TRIM(status), ''), 'Unknown') AS label")
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        $materials = (clone $base)
            ->selectRaw("COALESCE(NULLIF(TRIM(material), ''), 'Unspecified') AS label")
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $recent = (clone $base)
            ->select([
                'id', 'transaction_id', 'vehicle_no', 'customer_name', 'vendor_name',
                'material', 'real_net', 'status', 'created_at',
            ])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'date_range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'totals' => [
                    'transactions' => (clone $base)->count(),
                    'net_weight' => (float) (clone $base)->sum('real_net'),
                    'customers' => DB::table('w_customer')->whereNull('deleted_at')->count(),
                    'vendors' => DB::table('w_vendor')->whereNull('deleted_at')->count(),
                ],
                'monthly_activity' => $months->map(fn ($month) => [
                    'month' => $month->format('Y-m'),
                    'label' => $month->format('M y'),
                    'transactions' => (int) ($monthlyRows[$month->format('Y-m')]->transaction_count ?? 0),
                    'net_weight' => (float) ($monthlyRows[$month->format('Y-m')]->net_weight ?? 0),
                ])->values(),
                'statuses' => $statuses,
                'materials' => $materials,
                'recent_transactions' => $recent,
            ],
        ]);
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
