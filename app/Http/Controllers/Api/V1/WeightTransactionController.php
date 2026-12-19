<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\WeightTransactionRequest as MobileWeightTransactionRequest;
use App\Http\Resources\Api\V1\WeightTransactionResource;
use App\Models\User;
use App\Models\UserManagesSectors;
use App\Models\WCustomer;
use App\Models\WVendor;
use App\Models\WeightTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WeightTransactionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'search_text' => ['nullable', 'string', 'max:100'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'weight_type' => ['nullable', 'string', 'max:50'],
            'transfer_type' => ['nullable', 'string', 'max:50'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'customer_id' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['nullable', 'integer', 'min:1'],
            'material_id' => ['nullable', 'integer', 'min:1'],
            'sector_id' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if (! empty($filters['from_date']) && ! empty($filters['to_date'])
            && Carbon::parse($filters['to_date'])->lt(Carbon::parse($filters['from_date']))) {
            return response()->json([
                'success' => false,
                'message' => 'The to_date must be on or after from_date.',
                'errors' => ['to_date' => ['The to_date must be on or after from_date.']],
            ], 422);
        }

        $user = $request->user();
        $isAdmin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);
        $query = WeightTransaction::query()->with([
            'customer', 'vendor', 'sector', 'imagesById', 'imagesByTxn',
        ]);
        $sectorIds = [];

        if (! $isAdmin) {
            $sectorIds = UserManagesSectors::query()
                ->where('userId', $user->getKey())
                ->pluck('sectorId')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $query->whereIn('sector_id', $sectorIds);
        }

        if (! empty($filters['sector_id'])) {
            if (! $isAdmin && ! in_array((int) $filters['sector_id'], $sectorIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not allowed to access this sector.',
                ], 403);
            }

            $query->where('sector_id', $filters['sector_id']);
        }

        $search = $filters['q'] ?? $filters['search_text'] ?? $filters['search'] ?? null;
        if ($search) {
            $query->where(function (Builder $searchQuery) use ($search): void {
                foreach ([
                    'transaction_id', 'vehicle_no', 'customer_name', 'vendor_name',
                    'material', 'productType', 'username',
                ] as $column) {
                    $searchQuery->orWhere($column, 'ilike', '%' . $search . '%');
                }
            });
        }

        if (! empty($filters['transaction_id'])) {
            $query->where('transaction_id', $filters['transaction_id']);
        }
        if (! empty($filters['weight_type'])) {
            $query->where('weight_type', $filters['weight_type']);
        }
        if (! empty($filters['transfer_type'])) {
            $query->where('transfer_type', $filters['transfer_type']);
        }
        if (! empty($filters['vehicle_no'])) {
            $query->where('vehicle_no', 'ilike', '%' . $filters['vehicle_no'] . '%');
        }
        if (! empty($filters['customer_id'])) {
            $this->applyCustomerFilter($query, trim($filters['customer_id']));
        }
        if (! empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }
        if (! empty($filters['material_id'])) {
            $materialName = DB::table('w_material')->where('id', $filters['material_id'])->value('mName');
            $materialName ? $query->where('material', $materialName) : $query->whereRaw('1 = 0');
        }
        if (! empty($filters['user_id'])) {
            $user = User::query()->find($filters['user_id']);
            $userNames = $user ? array_filter([$user->name, $user->username]) : [];
            $userNames ? $query->whereIn('username', $userNames) : $query->whereRaw('1 = 0');
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return WeightTransactionResource::collection(
            $query->orderByDesc('id')
                ->paginate((int) ($filters['per_page'] ?? 25))
                ->withQueryString()
        );
    }

    public function show(Request $request, string $id)
    {
        $transaction = WeightTransaction::query()->with([
            'customer', 'vendor', 'sector', 'imagesById', 'imagesByTxn',
        ])->find($id);
        if (! $transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Weight transaction not found for the given database ID.',
                'errors' => ['id' => ['No weight transaction record exists with this ID.']],
            ], 404);
        }
        $user = $request->user();
        $isAdmin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);

        if (! $isAdmin && ! UserManagesSectors::query()
            ->where('userId', $user->getKey())
            ->where('sectorId', $transaction->sector_id)
            ->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to access this transaction.',
            ], 403);
        }

        return new WeightTransactionResource($transaction);
    }

    public function store(MobileWeightTransactionRequest $request)
    {
        $data = $request->validated();
        $denied = $this->sectorAccessError($request, $data['sector_id'] ?? null, true);
        if ($denied) {
            return $denied;
        }

        $transaction = DB::transaction(function () use ($request, $data) {
            $this->syncSnapshots($data);
            $data['username'] = $request->user()->name ?: $request->user()->username;
            $data['amount'] = $this->amount($data['volume'] ?? null, $data['price'] ?? null);
            $data['real_net'] = $this->realNet(
                $data['gross_weight'] ?? null,
                $data['tare_weight'] ?? null,
                $data['discount'] ?? null
            );

            return WeightTransaction::create($data);
        });

        $transaction->load(['customer', 'vendor', 'sector', 'imagesById', 'imagesByTxn']);

        return (new WeightTransactionResource($transaction))->response()->setStatusCode(201);
    }

    public function update(MobileWeightTransactionRequest $request, string $id)
    {
        $transaction = WeightTransaction::query()->findOrFail($id);
        $currentAccess = $this->sectorAccessError($request, $transaction->sector_id, true);
        if ($currentAccess) {
            return $currentAccess;
        }

        $data = $request->validated();
        $targetSector = array_key_exists('sector_id', $data) ? $data['sector_id'] : $transaction->sector_id;
        $targetAccess = $this->sectorAccessError($request, $targetSector, true);
        if ($targetAccess) {
            return $targetAccess;
        }

        DB::transaction(function () use ($transaction, &$data) {
            $this->syncSnapshots($data);
            $volume = $data['volume'] ?? $transaction->volume;
            $price = $data['price'] ?? $transaction->price;
            $gross = $data['gross_weight'] ?? $transaction->gross_weight;
            $tare = $data['tare_weight'] ?? $transaction->tare_weight;
            $discount = $data['discount'] ?? $transaction->discount;
            $data['amount'] = $this->amount($volume, $price);
            $data['real_net'] = $this->realNet($gross, $tare, $discount);
            $transaction->update($data);
        });

        return new WeightTransactionResource(
            $transaction->fresh()->load(['customer', 'vendor', 'sector', 'imagesById', 'imagesByTxn'])
        );
    }

    public function destroy(Request $request, string $id)
    {
        $transaction = WeightTransaction::query()->findOrFail($id);
        $denied = $this->sectorAccessError($request, $transaction->sector_id, true);
        if ($denied) {
            return $denied;
        }

        $transaction->delete();

        return response()->json([
            'success' => true,
            'message' => 'Weight transaction deleted successfully.',
        ]);
    }

    private function syncSnapshots(array &$data): void
    {
        if (array_key_exists('customer_id', $data)) {
            $data['customer_name'] = $data['customer_id']
                ? WCustomer::query()->whereKey($data['customer_id'])->value('cName')
                : null;
        }

        if (array_key_exists('vendor_id', $data)) {
            $data['vendor_name'] = $data['vendor_id']
                ? WVendor::query()->whereKey($data['vendor_id'])->value('vName')
                : null;
        }

        if (array_key_exists('sector_id', $data)) {
            $data['sector_name'] = $data['sector_id']
                ? DB::table('sectors')->where('id', $data['sector_id'])->value('name')
                : null;
        }
    }

    private function applyCustomerFilter(Builder $query, string $value): void
    {
        $customerQuery = WCustomer::query();
        if (ctype_digit($value)) {
            $customerQuery->whereKey((int) $value);
        } else {
            $customerQuery->where(function (Builder $customerQuery) use ($value): void {
                $customerQuery->where('cId', $value)
                    ->orWhere('oldcId', $value)
                    ->orWhereRaw('LOWER(TRIM("cName")) = ?', [mb_strtolower($value)]);
            });
        }

        $customer = $customerQuery->first();
        if (! $customer) {
            if (ctype_digit($value)) {
                $query->where('customer_id', (int) $value);
            } else {
                $query->whereRaw('LOWER(TRIM(customer_name)) = ?', [mb_strtolower($value)]);
            }

            return;
        }

        $query->where(function (Builder $transactionQuery) use ($customer): void {
            $transactionQuery->where('customer_id', $customer->getKey())
                ->orWhere(function (Builder $legacyQuery) use ($customer): void {
                    $legacyQuery->where(function (Builder $missingIdQuery): void {
                        $missingIdQuery->whereNull('customer_id')->orWhere('customer_id', 0);
                    })->whereRaw('LOWER(TRIM(customer_name)) = ?', [mb_strtolower(trim($customer->cName))]);
                });
        });
    }

    private function sectorAccessError(Request $request, $sectorId, bool $requiredForOperator)
    {
        $user = $request->user();
        $isAdmin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);
        if ($isAdmin) {
            return null;
        }

        $allowed = UserManagesSectors::query()
            ->where('userId', $user->getKey())
            ->pluck('sectorId')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! $sectorId && $requiredForOperator) {
            return response()->json([
                'success' => false,
                'message' => 'sector_id is required for this account.',
                'errors' => ['sector_id' => ['Choose one of your assigned sectors.']],
            ], 422);
        }

        if ($sectorId && ! in_array((int) $sectorId, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to access this sector.',
            ], 403);
        }

        return null;
    }

    private function amount($volume, $price): ?float
    {
        return $volume === null || $price === null
            ? null
            : round((float) $volume * (float) $price, 2);
    }

    private function realNet($gross, $tare, $discount): ?float
    {
        return $gross === null || $tare === null
            ? null
            : round((float) $gross - (float) $tare - (float) ($discount ?? 0), 2);
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
