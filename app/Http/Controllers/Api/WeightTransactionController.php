<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\WeightTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Traits\SectorFilter;
use App\Models\UserManagesSectors;
use App\Models\User;

class WeightTransactionController extends Controller
{

    use SectorFilter;

private function currentUserId(): ?int
{
    if (auth()->check() && auth()->id()) {
        return (int) auth()->id();
    }

    foreach (['user_id', 'userId', 'auth_user_id', 'jwt_user_id', 'login_user_id'] as $k) {
        $v = session($k);
        if (is_numeric($v)) return (int) $v;
    }

    $id = data_get(session('user'), 'id'); // array/object safe
    return is_numeric($id) ? (int) $id : null;
}
public function filterOptions(Request $request)
{
    try {
        $userId = $this->currentUserId();
        if (!$userId) {
            return response()->json([
                'customers' => [],
                'materials' => [],
                'sectors'   => [],
                'users'     => [],
                'message'   => 'User session not found',
            ], 200);
        }

        $isAdmin = $this->isAdminUser($userId);
        $allowedSectorIds = $this->allowedSectorIds($userId);

        // customers
        $customers = DB::table('w_customer')
            ->whereNull('deleted_at')
            ->whereRaw('TRIM(COALESCE("cName", \'\')) <> \'\'')
            ->selectRaw('MIN(id) as id, TRIM("cName") as text')
            ->groupBy(DB::raw('TRIM("cName")'))
            ->orderBy('text', 'asc') // <-- FIX
            ->get();

        // materials
        $materials = DB::table('w_material')
            ->whereNull('deleted_at')
            ->whereRaw('TRIM(COALESCE("mName", \'\')) <> \'\'')
            ->selectRaw('MIN(id) as id, TRIM("mName") as text')
            ->groupBy(DB::raw('TRIM("mName")'))
            ->orderBy('text', 'asc') // <-- FIX
            ->get();

        // sectors
        $sectorsQ = DB::table('sectors')
            ->whereNull('deleted_at')
            ->whereRaw("TRIM(COALESCE(name, '')) <> ''")
            ->selectRaw('id, TRIM(name) as text');

        if (!$isAdmin) {
            if (empty($allowedSectorIds)) {
                $sectorsQ->whereRaw('1=0');
            } else {
                $sectorsQ->whereIn('id', $allowedSectorIds);
            }
        }

        $sectors = $sectorsQ
            ->orderBy('text', 'asc') // <-- FIX
            ->get();

        // users
        $users = DB::table('users')
            ->whereNull('deleted_at')
            ->whereRaw("TRIM(COALESCE(name, '')) <> ''")
            ->selectRaw("
                id,
                CASE
                    WHEN TRIM(COALESCE(username, '')) <> ''
                        THEN TRIM(name) || ' (' || TRIM(username) || ')'
                    ELSE TRIM(name)
                END as text
            ")
            ->orderBy('text', 'asc') // <-- FIX
            ->get();

        return response()->json([
            'customers' => $customers,
            'materials' => $materials,
            'sectors'   => $sectors,
            'users'     => $users,
        ]);
    } catch (\Throwable $e) {
        Log::error('weight_transactions.filterOptions failed', [
            'message' => $e->getMessage(),
        ]);

        return response()->json([
            'customers' => [],
            'materials' => [],
            'sectors'   => [],
            'users'     => [],
            'message'   => 'Filter options error',
            'error'     => $e->getMessage(),
        ], 500);
    }
}
    private function toBool($value): bool
    {
        if (is_bool($value)) return $value;
        $v = strtolower(trim((string) $value));
        return in_array($v, ['1','true','yes','y','on'], true);
    }

    private function isAdminUser(?int $userId): bool
    {
        if (!$userId) return false;
        $u = User::find($userId);
        if (!$u) return false;

        return $this->toBool($u->isAdmin ?? null) || $this->toBool($u->isSuperAdmin ?? null);
    }

    private function allowedSectorIds(?int $userId): array
    {
        if (!$userId) return [];

        return UserManagesSectors::query()
            ->where('userId', $userId)
            ->pluck('sectorId')
            ->map(fn($x) => (int)$x)
            ->unique()
            ->values()
            ->toArray();
    }


    public function showTable(Request $request)
    {
        $search = $request->input('search');

        $transactions = WeightTransaction::query()
            ->leftJoin('w_customer', 'weight_transactions.customer_id', '=', 'w_customer.id')
            ->leftJoin('w_vendor', 'weight_transactions.vendor_id', '=', 'w_vendor.id')
            ->leftJoin('sectors', 'weight_transactions.sector_id', '=', 'sectors.id')
            ->select(
                'weight_transactions.*',
                'w_customer.cName as customer_name',
                'w_vendor.vName as vendor_name',
                'sectors.name as sector_name'
            )
            ->when($search, function ($query, $search) {
                $query->where('weight_transactions.transaction_id', 'like', "%{$search}%")
                      ->orWhere('weight_transactions.vehicle_no', 'like', "%{$search}%")
                      ->orWhere('w_customer.cName', 'like', "%{$search}%")
                      ->orWhere('w_vendor.vName', 'like', "%{$search}%");
            })
            ->orderByDesc('weight_transactions.id')
            ->paginate(10); // Pagination

        return view('dashboard', compact('transactions', 'search'));
    }

    public function printA4($id)
    {
        $transaction = WeightTransaction::with(['customer', 'vendor', 'sector'])->findOrFail($id);
        return view('print.transaction_a4', compact('transaction'));
    }

    public function printPOS($id)
    {
        $transaction = WeightTransaction::with(['customer', 'vendor', 'sector'])->findOrFail($id);
        return view('print.transaction_pos', compact('transaction'));
    }


    // ✅ List with optional filters
    public function index(Request $request)
    {
        $query = WeightTransaction::query();

        // Join customer, vendor, and sector tables
        $query->leftJoin('w_customer', 'weight_transactions.customer_id', '=', 'w_customer.id')
              ->leftJoin('w_vendor', 'weight_transactions.vendor_id', '=', 'w_vendor.id')
              ->leftJoin('sectors', 'weight_transactions.sector_id', '=', 'sectors.id')
              ->select(
                  'weight_transactions.*',
                  'w_customer.cName as customer_name',
                  'w_vendor.vName as vendor_name',
                  'sectors.name as sector_name'
              );

        // Filters
        if ($request->filled('transaction_id')) {
            $query->where('weight_transactions.transaction_id', $request->transaction_id);
        }
        if ($request->filled('vehicle_no')) {
            $query->where('weight_transactions.vehicle_no', 'ilike', "%{$request->vehicle_no}%");
        }
        if ($request->filled('status')) {
            $query->where('weight_transactions.status', $request->status);
        }
        if ($request->filled('sector_id')) {
            $query->where('weight_transactions.sector_id', $request->sector_id);
        }
        if ($request->filled('vendor_id')) {
            $query->where('weight_transactions.vendor_id', $request->vendor_id);
        }
        if ($request->filled('customer_id')) {
            $query->where('weight_transactions.customer_id', $request->customer_id);
        }
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('weight_transactions.created_at', [$request->from_date, $request->to_date]);
        }

        return response()->json($query->orderByDesc('weight_transactions.id')->get());
    }


public function indexBurimari(Request $request)
{
    try {
        $query = WeightTransaction::query();

        // Join customer, vendor, and sector tables
        $query->leftJoin('w_customer', 'weight_transactions.customer_id', '=', 'w_customer.id')
            ->leftJoin('w_vendor', 'weight_transactions.vendor_id', '=', 'w_vendor.id')
            ->leftJoin('sectors', 'weight_transactions.sector_id', '=', 'sectors.id')
            ->select(
                'weight_transactions.*',
                'w_customer.cName as customer_name',
                'w_vendor.vName as vendor_name',
                'sectors.name as sector_name'
            );

        /*
        |--------------------------------------------------------------------------
        | Fixed Burimari Sector Filter
        |--------------------------------------------------------------------------
        | This API will always show only sector_id = 25 data
        */
        $query->where('weight_transactions.sector_id', 25);

        // Filters
        if ($request->filled('transaction_id')) {
            $query->where('weight_transactions.transaction_id', $request->transaction_id);
        }

        if ($request->filled('vehicle_no')) {
            $query->where('weight_transactions.vehicle_no', 'ilike', '%' . $request->vehicle_no . '%');
        }

        if ($request->filled('status')) {
            $query->where('weight_transactions.status', $request->status);
        }

        // sector_id filter ekhane rakhle user onno sector search dite pare.
        // Tai Burimari API te sector_id filter remove rakha better.
        // if ($request->filled('sector_id')) {
        //     $query->where('weight_transactions.sector_id', $request->sector_id);
        // }

        if ($request->filled('vendor_id')) {
            $query->where('weight_transactions.vendor_id', $request->vendor_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('weight_transactions.customer_id', $request->customer_id);
        }

       if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('weight_transactions.created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ]);
        }

        return response()->json(
            $query
                ->orderByDesc('weight_transactions.id')
                ->limit(150)
                ->get()
        );

    } catch (\Throwable $e) {
        Log::error('indexBurimari failed', [
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
            'file'    => $e->getFile(),
        ]);

        return response()->json([
            'message' => 'Weight transaction list error',
            'error'   => $e->getMessage(),
        ], 500);
    }
}

public function indexthk(Request $request)
{
    try {
        $query = WeightTransaction::query();

        // Join customer, vendor, and sector tables
        $query->leftJoin('w_customer', 'weight_transactions.customer_id', '=', 'w_customer.id')
            ->leftJoin('w_vendor', 'weight_transactions.vendor_id', '=', 'w_vendor.id')
            ->leftJoin('sectors', 'weight_transactions.sector_id', '=', 'sectors.id')
            ->select(
                'weight_transactions.*',
                'w_customer.cName as customer_name',
                'w_vendor.vName as vendor_name',
                'sectors.name as sector_name'
            );

        /*
        |--------------------------------------------------------------------------
        | Fixed Burimari Sector Filter
        |--------------------------------------------------------------------------
        | This API will always show only sector_id = 25 data
        */
        $query->where('weight_transactions.sector_id', 26);

        // Filters
        if ($request->filled('transaction_id')) {
            $query->where('weight_transactions.transaction_id', $request->transaction_id);
        }

        if ($request->filled('vehicle_no')) {
            $query->where('weight_transactions.vehicle_no', 'ilike', '%' . $request->vehicle_no . '%');
        }

        if ($request->filled('status')) {
            $query->where('weight_transactions.status', $request->status);
        }

        // sector_id filter ekhane rakhle user onno sector search dite pare.
        // Tai Burimari API te sector_id filter remove rakha better.
        // if ($request->filled('sector_id')) {
        //     $query->where('weight_transactions.sector_id', $request->sector_id);
        // }

        if ($request->filled('vendor_id')) {
            $query->where('weight_transactions.vendor_id', $request->vendor_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('weight_transactions.customer_id', $request->customer_id);
        }

       if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('weight_transactions.created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ]);
        }

        return response()->json(
            $query
                ->orderByDesc('weight_transactions.id')
                ->limit(150)
                ->get()
        );

    } catch (\Throwable $e) {
        Log::error('indexBurimari failed', [
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
            'file'    => $e->getFile(),
        ]);

        return response()->json([
            'message' => 'Weight transaction list error',
            'error'   => $e->getMessage(),
        ], 500);
    }
}
    public function indexnew(Request $request)
    {
        $userId = $this->currentUserId();

        if (!$userId) {
            return response()->json([]);
        }

        $isAdmin = $this->isAdminUser($userId);
        $allowedSectorIds = $this->allowedSectorIds($userId);

        if (!$isAdmin && empty($allowedSectorIds)) {
            return response()->json([]);
        }

        $limit = (int) $request->query('limit', 500);
        if ($limit <= 0) {
            $limit = 500;
        }
        if ($limit > 500) {
            $limit = 500;
        }

        $query = WeightTransaction::query()
            ->leftJoin('w_customer', 'weight_transactions.customer_id', '=', 'w_customer.id')
            ->leftJoin('w_vendor', 'weight_transactions.vendor_id', '=', 'w_vendor.id')
            ->leftJoin('sectors', 'weight_transactions.sector_id', '=', 'sectors.id')
            ->select(
                'weight_transactions.*',
                'w_customer.cName as customer_name',
                'w_vendor.vName as vendor_name',
                'sectors.name as sector_name'
            );

        // sector access filter
        if (!$isAdmin) {
            $query->whereIn('weight_transactions.sector_id', $allowedSectorIds);
        }

        if ($request->filled('transaction_id')) {
            $query->where('weight_transactions.transaction_id', $request->transaction_id);
        }

        if ($request->filled('vehicle_no')) {
            $query->where('weight_transactions.vehicle_no', 'ilike', '%' . trim($request->vehicle_no) . '%');
        }

        if ($request->filled('status')) {
            $query->where('weight_transactions.status', trim($request->status));
        }

        if ($request->filled('sector_id')) {
            $sectorId = (int) $request->sector_id;

            if (!$isAdmin && !in_array($sectorId, $allowedSectorIds, true)) {
                return response()->json([]);
            }

            $query->where('weight_transactions.sector_id', $sectorId);
        }

        if ($request->filled('vendor_id')) {
            $query->where('weight_transactions.vendor_id', (int) $request->vendor_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('weight_transactions.customer_id', (int) $request->customer_id);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('weight_transactions.created_at', [
                $request->from_date,
                $request->to_date,
            ]);
        }

        $data = $query->orderByDesc('weight_transactions.id')
            ->limit($limit)
            ->get();

        return response()->json($data);
    }



    // ✅ Show one
    public function show($id)
    {
        $transaction = WeightTransaction::findOrFail($id);
        return response()->json($transaction);
    }

    public function store(Request $request)
    {
        $rid = (string) Str::uuid();
        Log::withContext(['rid' => $rid]);

        $filesMeta = [];
        try {
            foreach ($request->allFiles() as $key => $fileOrArray) {
                if (is_array($fileOrArray)) {
                    foreach ($fileOrArray as $file) {
                        $filesMeta[] = [
                            'field' => $key,
                            'name'  => $file->getClientOriginalName(),
                            'size'  => $file->getSize(),
                            'mime'  => $file->getMimeType(),
                        ];
                    }
                } else {
                    $file = $fileOrArray;
                    $filesMeta[] = [
                        'field' => $key,
                        'name'  => $file->getClientOriginalName(),
                        'size'  => $file->getSize(),
                        'mime'  => $file->getMimeType(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $filesMeta = ['error' => $e->getMessage()];
        }

        $rawBody = $request->getContent();
        if (mb_strlen($rawBody) > 20000) {
            $rawBody = mb_substr($rawBody, 0, 20000) . '...[truncated]';
        }

        $logChannel = config('logging.channels.requests')
            ? 'requests'
            : config('logging.default', 'stack');

        Log::channel($logChannel)->info('WeightTransaction.store: incoming request', [
            'url'     => $request->fullUrl(),
            'method'  => $request->method(),
            'ip'      => $request->ip(),
            'user_id' => optional($request->user())->id,
            'headers' => $request->headers->all(),
            'query'   => $request->query(),
            'input'   => $request->except(['password', 'password_confirmation', 'token', 'authorization']),
            'json'    => $request->isJson() ? $request->json()->all() : null,
            'files'   => $filesMeta,
            'raw'     => $rawBody,
        ]);

        $normalize = function ($value) {
            if (is_string($value)) {
                $value = trim($value);
                return $value === '' ? null : $value;
            }
            return $value;
        };

        $data = [
            'transaction_id' => $normalize($request->input('transaction_id')),
            'weight_type'    => $normalize($request->input('weight_type')),
            'transfer_type'  => $normalize($request->input('transfer_type')),
            'select_mode'    => $normalize($request->input('select_mode')),
            'vehicle_type'   => $normalize($request->input('vehicle_type')),
            'vehicle_no'     => $normalize($request->input('vehicle_no')),
            'material'       => $normalize($request->input('material')),
            'productType'    => $normalize($request->input('productType')),

            'gross_weight'   => (float) ($request->input('gross_weight') ?? 0),
            'gross_time'     => $normalize($request->input('gross_time')),
            'gross_operator' => $normalize($request->input('gross_operator')),

            'tare_weight'    => (float) ($request->input('tare_weight') ?? 0),
            'tare_time'      => $normalize($request->input('tare_time')),
            'tare_operator'  => $normalize($request->input('tare_operator')),

            'volume'         => (float) ($request->input('volume') ?? 0),
            'price'          => (float) ($request->input('price') ?? 0),
            'discount'       => (float) ($request->input('discount') ?? 0),
            'deduction'      => (float) ($request->input('deduction') ?? 0),

            'customer_id'    => $normalize($request->input('customer_id')),
            'vendor_id'      => $normalize($request->input('vendor_id')),
            'sale_id'        => $normalize($request->input('sale_id')),
            'purchase_id'    => $normalize($request->input('purchase_id')),
            'sector_id'      => $normalize($request->input('sector_id')),

            'note'           => $normalize($request->input('note')),
            'others'         => $normalize($request->input('others')),
            'username'       => $normalize($request->input('username')),
            'status'         => $normalize($request->input('status')),
            'detection'      => $normalize($request->input('detection')),
            // 'isSynced'    => filter_var($request->input('isSynced', false), FILTER_VALIDATE_BOOLEAN),
        ];

        $gross    = (float) ($data['gross_weight'] ?? 0);
        $tare     = (float) ($data['tare_weight'] ?? 0);
        $net      = $gross - $tare;
        $price    = (float) ($data['price'] ?? 0);
        $discount = (float) ($data['discount'] ?? 0);

        $data['amount']   = $net * $price;
        $data['real_net'] = $data['amount'] - $discount;

        if (!empty($data['customer_id'])) {
            $customer = DB::table('w_customer')
                ->select('cName')
                ->where('id', $data['customer_id'])
                ->first();

            $data['customer_name'] = $customer->cName ?? null;
        } else {
            $data['customer_name'] = null;
        }

        if (!empty($data['vendor_id'])) {
            $vendor = DB::table('w_vendor')
                ->select('vName')
                ->where('id', $data['vendor_id'])
                ->first();

            $data['vendor_name'] = $vendor->vName ?? null;
        } else {
            $data['vendor_name'] = null;
        }

        if (!empty($data['sector_id'])) {
            $sector = DB::table('sectors')
                ->select('name')
                ->where('id', $data['sector_id'])
                ->first();

            $data['sector_name'] = $sector->name ?? null;
        } else {
            $data['sector_name'] = $normalize($request->input('sector_name'));
        }

        $now = now();
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        try {
            $id = DB::table('weight_transactions')->insertGetId($data);
            $transaction = WeightTransaction::find($id);

            Log::channel($logChannel)->info('WeightTransaction.store: created', [
                'id'             => $id,
                'transaction_id' => $transaction->transaction_id ?? $data['transaction_id'] ?? null,
                'table'          => 'weight_transactions',
            ]);

            return response()->json([
                'status' => 'created',
                'data'   => $transaction,
                'rid'    => $rid,
            ], 201);

        } catch (\Throwable $e) {
            Log::channel($logChannel)->error('WeightTransaction.store: insert failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Failed to create transaction.',
                'error'   => $e->getMessage(),
                'rid'     => $rid,
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $rid = (string) \Illuminate\Support\Str::uuid();


        Log::info('WeightTransaction.update: request received', [
            'id'      => $id,
            'method'  => $request->method(),
            'url'     => $request->fullUrl(),
            'ip'      => $request->ip(),
            'user_id' => optional($request->user())->id,
            'input'   => $request->except(['password', 'password_confirmation', 'token', 'authorization']),
            'json'    => $request->isJson() ? $request->json()->all() : null,
        ]);

        try {
            $transaction = WeightTransaction::findOrFail($id);

            Log::info('WeightTransaction.update: transaction found', [
                'id' => $id,
                'existing_transaction_id' => $transaction->transaction_id ?? null,
            ]);

            $validated = $request->validate([
                'transaction_id' => 'nullable|string',
                'weight_type'    => 'nullable|string',
                'transfer_type'  => 'nullable|string',
                'select_mode'    => 'nullable|string',
                'vehicle_type'   => 'nullable|string',
                'vehicle_no'     => 'nullable|string',
                'material'       => 'nullable|string',
                'productType'    => 'nullable|string',
                'gross_weight'   => 'nullable|numeric',
                'gross_time'     => 'nullable|date',
                'gross_operator' => 'nullable|string',
                'tare_weight'    => 'nullable|numeric',
                'tare_time'      => 'nullable|date',
                'tare_operator'  => 'nullable|string',
                'volume'         => 'nullable|numeric',
                'price'          => 'nullable|numeric',
                'discount'       => 'nullable|numeric',
                'deduction'      => 'nullable|numeric',
                'customer_id'    => 'nullable|integer',
                'vendor_id'      => 'nullable|integer',
                'sale_id'        => 'nullable|string',
                'purchase_id'    => 'nullable|string',
                'sector_id'      => 'nullable|integer',
                'note'           => 'nullable|string',
                'others'         => 'nullable|string',
                'username'       => 'nullable|string',
                'status'         => 'nullable|string',
                'detection'      => 'nullable|string',
            ]);

            foreach ($validated as $key => $value) {
                if (is_string($value)) {
                    $value = trim($value);
                    $validated[$key] = ($value === '') ? null : $value;
                }
            }

            $gross    = array_key_exists('gross_weight', $validated) ? (float) $validated['gross_weight'] : (float) ($transaction->gross_weight ?? 0);
            $tare     = array_key_exists('tare_weight', $validated) ? (float) $validated['tare_weight'] : (float) ($transaction->tare_weight ?? 0);
            $price    = array_key_exists('price', $validated) ? (float) $validated['price'] : (float) ($transaction->price ?? 0);
            $discount = array_key_exists('discount', $validated) ? (float) $validated['discount'] : (float) ($transaction->discount ?? 0);

            $net = $gross - $tare;
            $validated['amount']   = $net * $price;
            $validated['real_net'] = $validated['amount'] - $discount;

            if (array_key_exists('customer_id', $validated)) {
                if (!empty($validated['customer_id'])) {
                    $customer = \DB::table('w_customer')->find($validated['customer_id']);
                    $validated['customer_name'] = $customer->cName ?? null;
                } else {
                    $validated['customer_name'] = null;
                }
            }

            if (array_key_exists('vendor_id', $validated)) {
                if (!empty($validated['vendor_id'])) {
                    $vendor = \DB::table('w_vendor')->find($validated['vendor_id']);
                    $validated['vendor_name'] = $vendor->vName ?? null;
                } else {
                    $validated['vendor_name'] = null;
                }
            }

            if (array_key_exists('sector_id', $validated)) {
                if (!empty($validated['sector_id'])) {
                    $sector = \DB::table('sectors')->find($validated['sector_id']);
                    $validated['sector_name'] = $sector->name ?? null;
                } else {
                    $validated['sector_name'] = null;
                }
            }

            Log::info('WeightTransaction.update: final payload ready', [
                'id' => $id,
                'payload' => $validated,
            ]);

            try {
                $transaction->fill($validated);

                $dirtyBeforeSave = $transaction->getDirty();



                $saved = $transaction->save();

            } catch (\Illuminate\Database\QueryException $e) {


                return response()->json([
                    'message' => 'Failed to update transaction due to database error.',
                    'error'   => $e->getMessage(),
                ], 500);
            }

        $transaction = $transaction->fresh();
    Log::info('transaction ready', [

                'transaction' => $transaction,
            ]);
        return response()->json([
            'status' => 'updated',
            'data'   => $transaction,
        ]);

        } catch (\Illuminate\Validation\ValidationException $e) {

            throw $e;
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

            return response()->json([
                'message' => 'Transaction not found.',
            ], 404);
        } catch (\Throwable $e) {

            return response()->json([
                'message' => 'Failed to update transaction.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    // ✅ Delete
    public function destroy($id)
    {
        $transaction = WeightTransaction::findOrFail($id);
        $transaction->delete();

        return response()->json([
            'message' => 'Transaction deleted successfully'
        ]);
    }
}
