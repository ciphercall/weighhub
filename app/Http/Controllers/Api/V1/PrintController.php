<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserManagesSectors;
use App\Models\WeightTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PrintController extends Controller
{
    private const REPORT_COLUMNS = [
        'id' => '#',
        'transaction_id' => 'Transaction ID',
        'date' => 'Date',
        'customer' => 'Customer',
        'vendor' => 'Vendor',
        'weight_type' => 'Weight Type',
        'transfer_type' => 'Transfer',
        'vehicle_no' => 'Vehicle',
        'material' => 'Material / Product',
        'gross_weight' => 'Gross',
        'tare_weight' => 'Tare',
        'deduction' => 'Deduction',
        'net_weight' => 'Net',
        'price' => 'Price',
        'amount' => 'Amount',
        'sector' => 'Sector',
        'username' => 'User',
        'status' => 'Status',
    ];

    public function invoice(Request $request, string $id)
    {
        $transaction = $this->findAccessibleTransaction($request, $id);
        $pdf = Pdf::loadView('print.invoice', compact('transaction'));

        return $pdf->stream('Invoice_' . ($transaction->transaction_id ?: $transaction->id) . '.pdf');
    }

    public function receipt(Request $request, string $id)
    {
        $transaction = $this->findAccessibleTransaction($request, $id);

        return view('print.pos', compact('transaction'));
    }

    public function report(Request $request)
    {
        $input = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'columns' => ['required', 'array', 'min:1', 'max:18'],
            'columns.*' => ['required', 'string', Rule::in(array_keys(self::REPORT_COLUMNS))],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'sector_id' => ['nullable', 'integer', 'min:1'],
            'transaction_ids' => ['nullable', 'array', 'max:2000'],
            'transaction_ids.*' => ['integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'array', 'max:15'],
            'notes.*' => ['nullable', 'string', 'max:1200'],
        ]);

        if (!empty($input['from_date']) && !empty($input['to_date'])
            && Carbon::parse($input['to_date'])->lt(Carbon::parse($input['from_date']))) {
            return response()->json([
                'success' => false,
                'message' => 'The to_date must be on or after from_date.',
                'errors' => ['to_date' => ['The to_date must be on or after from_date.']],
            ], 422);
        }

        $user = $request->user();
        $admin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);
        $allowedSectors = $admin ? [] : UserManagesSectors::query()
            ->where('userId', $user->getKey())
            ->pluck('sectorId')
            ->map(fn ($id) => (int) $id)
            ->all();

        $query = WeightTransaction::query()->with(['customer', 'vendor', 'sector']);
        if (!$admin) {
            $query->whereIn('sector_id', $allowedSectors);
        }
        if (!empty($input['sector_id'])) {
            if (!$admin && !in_array((int) $input['sector_id'], $allowedSectors, true)) {
                return response()->json(['success' => false, 'message' => 'You are not allowed to access this sector.'], 403);
            }
            $query->where('sector_id', $input['sector_id']);
        }
        if (!empty($input['transaction_ids'])) {
            $query->whereIn('id', $input['transaction_ids']);
        }
        if (!empty($input['from_date'])) {
            $query->whereDate('created_at', '>=', $input['from_date']);
        }
        if (!empty($input['to_date'])) {
            $query->whereDate('created_at', '<=', $input['to_date']);
        }
        if (!empty($input['q'])) {
            $search = $input['q'];
            $query->where(function ($searchQuery) use ($search): void {
                foreach (['transaction_id', 'vehicle_no', 'customer_name', 'vendor_name', 'material'] as $column) {
                    $searchQuery->orWhere($column, 'ilike', '%' . $search . '%');
                }
            });
        }

        $transactions = $query->orderByDesc('id')->limit(2000)->get();
        $columns = array_map(fn ($key) => self::REPORT_COLUMNS[$key], $input['columns']);
        $rows = $transactions->map(fn ($transaction) => array_map(
            fn ($key) => $this->reportValue($transaction, $key),
            $input['columns']
        ))->all();

        return Pdf::loadView('print.table-report', [
            'title' => $input['title'],
            'orientation' => $input['orientation'],
            'columns' => $columns,
            'rows' => $rows,
            'notes' => $input['notes'] ?? [],
            'details' => [],
        ])->setPaper('a4', $input['orientation'])->stream('weight-transactions.pdf');
    }

    private function findAccessibleTransaction(Request $request, string $id): WeightTransaction
    {
        $transaction = WeightTransaction::query()->with(['customer', 'vendor', 'sector'])->findOrFail($id);
        $user = $request->user();
        $admin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);

        if (!$admin && !UserManagesSectors::query()
            ->where('userId', $user->getKey())
            ->where('sectorId', $transaction->sector_id)
            ->exists()) {
            abort(403, 'You are not allowed to access this transaction.');
        }

        return $transaction;
    }

    private function reportValue(WeightTransaction $transaction, string $key): string
    {
        return match ($key) {
            'id' => (string) $transaction->id,
            'transaction_id' => (string) ($transaction->transaction_id ?? ''),
            'date' => optional($transaction->created_at)->format('d-m-Y H:i') ?? '',
            'customer' => (string) ($transaction->customer?->cName ?? $transaction->customer_name ?? ''),
            'vendor' => (string) ($transaction->vendor?->vName ?? $transaction->vendor_name ?? ''),
            'weight_type' => (string) ($transaction->weight_type ?? ''),
            'transfer_type' => (string) ($transaction->transfer_type ?? ''),
            'vehicle_no' => trim(($transaction->vehicle_type ? $transaction->vehicle_type . ' ' : '') . ($transaction->vehicle_no ?? '')),
            'material' => trim(($transaction->material ?? '') . ($transaction->productType ? ' / ' . $transaction->productType : '')),
            'gross_weight' => number_format((float) $transaction->gross_weight, 2),
            'tare_weight' => number_format((float) $transaction->tare_weight, 2),
            'deduction' => number_format((float) $transaction->deduction, 2),
            'net_weight' => number_format((float) $transaction->real_net, 2),
            'price' => number_format((float) $transaction->price, 2),
            'amount' => number_format((float) $transaction->amount, 2),
            'sector' => (string) ($transaction->sector?->name ?? $transaction->sector_name ?? ''),
            'username' => (string) ($transaction->username ?? ''),
            'status' => (string) ($transaction->status ?? ''),
        };
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
