<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DashboardTableController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $pageSizes = [10, 25, 50, 100];
        $requestedSize = $request->query('per_page');
        $perPage = in_array($requestedSize, array_map('strval', $pageSizes), true)
            ? (int) $requestedSize
            : 25;
        $query = $this->transactionQuery($search);

        $parameters = ['search' => $search, 'per_page' => $perPage];
        if ($request->query->has('after_id')) {
            return $this->newTransactions($request, $query, $perPage, $parameters);
        }

        $latestId = (string) ($query->max('id') ?? 0);
        $transactions = $query->orderByDesc('id')->paginate($perPage)->appends($parameters);

        return view('dashboard-table', [
            'transactions' => $transactions,
            'search' => $search,
            'pageSizes' => $pageSizes,
            'latestId' => $latestId,
        ]);
    }

    public function printData(Request $request)
    {
        $input = Validator::make($request->query(), [
            'start' => ['required', 'integer', 'min:1'],
            'limit' => ['required', 'integer', 'in:10,25,50,100,500,1000,2000'],
            'search' => ['nullable', 'string', 'max:150'],
        ])->validate();

        $query = $this->transactionQuery($input['search'] ?? null);
        $total = (clone $query)->count();
        $start = (int) $input['start'];
        $limit = (int) $input['limit'];
        $records = (clone $query)->orderByDesc('id')->offset($start - 1)->limit($limit)->get();
        $rows = $records->values()->map(fn ($transaction, $index) => view('partials.dashboard-table-row', [
            'transaction' => $transaction,
            'number' => $start + $index,
        ])->render())->implode('');

        return response()->json([
            'rows' => $rows,
            'total' => $total,
            'start' => $start,
            'end' => $start + $records->count() - 1,
        ])->header('Cache-Control', 'no-store');
    }

    private function transactionQuery(?string $search): Builder
    {
        $query = DB::table('weight_transactions');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%$search%")
                    ->orWhere('vehicle_no', 'like', "%$search%")
                    ->orWhere('customer_name', 'like', "%$search%")
                    ->orWhere('vendor_name', 'like', "%$search%");
            });
        }

        return $query;
    }

    private function newTransactions(Request $request, Builder $query, int $perPage, array $parameters)
    {
        $after = filter_var($request->query('after_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $through = filter_var($request->query('through_id') ?? $query->max('id') ?? 0, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);

        if ($after === false || $through === false) {
            return response()->json(['message' => 'Invalid transaction cursor.'], 422);
        }

        $batch = (clone $query)->where('id', '>', $after)->where('id', '<=', $through)
            ->orderBy('id')->limit(101)->get();
        $hasMore = $batch->count() > 100;
        $rows = $batch->take(100);
        $html = $rows->map(fn ($transaction) => view('partials.dashboard-table-row', [
            'transaction' => $transaction,
            'number' => '',
        ])->render())->implode('');

        $payload = [
            'rows' => $html,
            'cursor' => (string) ($hasMore ? $rows->last()->id : max($after, $through)),
            'through' => (string) $through,
            'has_more' => $hasMore,
        ];

        if (!$hasMore) {
            $total = $query->where('id', '<=', $through)->count();
            $pagination = new LengthAwarePaginator([], $total, $perPage, null, [
                'path' => route('dashboard-table'),
                'query' => $parameters,
            ]);
            $payload['total'] = $total;
            $payload['pagination'] = $pagination->hasPages() ? $pagination->onEachSide(1)->links()->render() : '';
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }
}
