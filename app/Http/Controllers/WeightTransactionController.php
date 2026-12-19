<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\WeightTransaction;
use App\Traits\SectorFilter;
use App\Models\UserManagesSectors;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
                'vendor' => [],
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
         $vendors = DB::table('w_vendor')
            ->whereNull('deleted_at')
            ->whereRaw('TRIM(COALESCE("vName", \'\')) <> \'\'')
            ->selectRaw('MIN(id) as id, TRIM("vName") as text')
            ->groupBy(DB::raw('TRIM("vName")'))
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
            'vendors'   => $vendors,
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


public function datatable(Request $request)
{
    $totalQuery = $this->transactionQuery($request, false);
    $query = $this->transactionQuery($request, true);
    $recordsTotal = (clone $totalQuery)->count();
    $recordsFiltered = (clone $query)->count();

    $length = (int) $request->input('length', 25);
    $length = in_array($length, [10, 25, 50, 100], true) ? $length : 25;
    $start = max(0, (int) $request->input('start', 0));
    $sortColumns = [0 => 'id', 3 => 'created_at', 4 => 'customer_name', 5 => 'transaction_id', 6 => 'weight_type', 7 => 'vehicle_no', 8 => 'material', 9 => 'gross_weight', 10 => 'tare_weight', 11 => 'deduction', 12 => 'gross_weight', 13 => 'price', 14 => 'sector_name', 15 => 'username', 16 => 'status'];
    $orderIndex = (int) $request->input('order.0.column', 3);
    $orderBy = $sortColumns[$orderIndex] ?? 'created_at';
    $direction = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

    $rows = (clone $query)
        ->with([
            'imagesById:id,weighing_id,image_path,storage_backend,mode,captured_at,sector_id',
            'imagesByTxn:id,transaction_id,image_path,storage_backend,mode,captured_at,sector_id',
        ])
        ->orderBy($orderBy, $direction)
        ->orderByDesc('id')
        ->skip($start)
        ->take($length)
        ->get();

    return response()->json([
        'draw' => (int) $request->input('draw', 0),
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $this->formatTransactionRows($rows, true),
    ]);
}

public function quickSearch(Request $request)
{
    $rows = $this->transactionQuery($request, true)
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->limit(8)
        ->get();

    return response()->json([
        'data' => $rows->map(function (WeightTransaction $row) {
            return [
                'id' => (int) $row->id,
                'transaction_id' => $row->transaction_id,
                'customer' => $row->customer_name,
                'vendor' => $row->vendor_name,
                'material' => $row->material,
                'net' => $row->real_net !== null ? (float) $row->real_net : null,
                'status' => $row->status,
                'created_at' => $row->created_at ? $row->created_at->format('Y-m-d H:i') : null,
                'url' => route('weight_transactions.show', $row->id),
            ];
        })->values(),
    ])->header('Cache-Control', 'no-store');
}

public function printData(Request $request)
{
    $input = $request->validate([
        'start' => ['required', 'integer', 'min:1'],
        'end' => ['required', 'integer', 'min:1'],
        'limit' => ['required', 'integer', 'in:10,25,50,100,500,1000,2000'],
    ]);

    $query = $this->transactionQuery($request, true);
    $total = (clone $query)->count();
    $start = (int) $input['start'];
    $end = min($total, max($start, (int) $input['end']));
    $limit = (int) $input['limit'];
    $sortColumns = [0 => 'id', 3 => 'created_at', 4 => 'customer_name', 5 => 'transaction_id', 6 => 'weight_type', 7 => 'vehicle_no', 8 => 'material', 9 => 'gross_weight', 10 => 'tare_weight', 11 => 'deduction', 12 => 'gross_weight', 13 => 'price', 14 => 'sector_name', 15 => 'username', 16 => 'status'];
    $orderIndex = (int) $request->input('order_index', 3);
    $orderBy = $sortColumns[$orderIndex] ?? 'created_at';
    $direction = strtolower((string) $request->input('order_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
    $rows = (clone $query)->orderBy($orderBy, $direction)->orderByDesc('id')->skip($start - 1)->take(max(0, min($limit, $end - $start + 1)))->get();

    return response()->json([
        'data' => $this->formatTransactionRows($rows, false),
        'total' => $total,
        'start' => $start,
        'end' => $start + $rows->count() - 1,
    ])->header('Cache-Control', 'no-store');
}

private function transactionQuery(Request $request, bool $includeFilters)
{
    $query = WeightTransaction::query()->select([
        'id','transaction_id','weight_type','transfer_type','select_mode','vehicle_type','vehicle_no',
        'material','productType','gross_weight','tare_weight','real_net','deduction','volume','price',
        'discount','amount','customer_name','vendor_name','sale_id','purchase_id','sector_id',
        'sector_name','username','status','created_at',
    ]);

    $currentUserId = $this->currentUserId();
    $isAdmin = $this->isAdminUser($currentUserId);
    $allowedSectorIds = $this->allowedSectorIds($currentUserId);
    if (!$isAdmin) {
        $query->whereIn('sector_id', $allowedSectorIds ?: [-1]);
    }

    if (!$includeFilters) return $query;

    $requestedSectorId = (int) $request->get('sector_id');
    if ($requestedSectorId > 0) {
        if (!$isAdmin && !in_array($requestedSectorId, $allowedSectorIds, true)) {
            $query->whereRaw('1=0');
        } else {
            $query->where('sector_id', $requestedSectorId);
        }
    }

    if ($search = trim((string) $request->get('search_text'))) {
        $query->where(function ($where) use ($search) {
            $where->where('transaction_id', 'ilike', "%{$search}%")
                ->orWhere('vehicle_no', 'ilike', "%{$search}%")
                ->orWhere('customer_name', 'ilike', "%{$search}%")
                ->orWhere('vendor_name', 'ilike', "%{$search}%")
                ->orWhere('material', 'ilike', "%{$search}%")
                ->orWhere('sector_name', 'ilike', "%{$search}%")
                ->orWhere('username', 'ilike', "%{$search}%");
        });
    }

    foreach ([
        'customer_id' => ['table' => 'w_customer', 'label' => 'cName', 'column' => 'customer_name'],
        'vendor_id' => ['table' => 'w_vendor', 'label' => 'vName', 'column' => 'vendor_name'],
        'material_id' => ['table' => 'w_material', 'label' => 'mName', 'column' => 'material'],
    ] as $requestKey => $filter) {
        $id = (int) $request->get($requestKey);
        if (!$id) continue;
        $label = trim((string) DB::table($filter['table'])->where('id', $id)->value($filter['label']));
        $label !== ''
            ? $query->whereRaw('LOWER(TRIM(' . $filter['column'] . ')) = LOWER(?)', [$label])
            : $query->whereRaw('1=0');
    }

    if ($userId = (int) $request->get('user_id')) {
        $user = DB::table('users')->select('name', 'username')->where('id', $userId)->first();
        $candidates = $user ? array_values(array_unique(array_filter([
            trim((string) ($user->name ?? '')),
            trim((string) ($user->username ?? '')),
        ]))) : [];
        if ($candidates) {
            $query->where(function ($where) use ($candidates) {
                foreach ($candidates as $candidate) {
                    $where->orWhereRaw('LOWER(TRIM(username)) = LOWER(?)', [$candidate]);
                }
            });
        } else {
            $query->whereRaw('1=0');
        }
    }

    $from = $request->get('from_date');
    $to = $request->get('to_date');
    if ($from || $to) {
        $query->whereBetween('created_at', [($from ?: '1970-01-01') . ' 00:00:00', ($to ?: '2999-12-31') . ' 23:59:59']);
    }
    foreach (['weight_type', 'transfer_type', 'status'] as $filter) {
        if ($value = $request->get($filter)) $query->where($filter, $value);
    }
    if ($vehicle = trim((string) $request->get('vehicle_no'))) {
        $query->where('vehicle_no', 'ilike', "%{$vehicle}%");
    }

    return $query;
}

private function formatTransactionRows($rows, bool $includePhotos): array
{
    return $rows->map(function ($transaction) use ($includePhotos) {
        $photos = [];
        if ($includePhotos) {
            $images = $transaction->imagesById->isNotEmpty() ? $transaction->imagesById : $transaction->imagesByTxn;
            $photos = $images->map(fn ($image) => [
                'url' => $image->url,
                'mode' => $image->mode,
                'at' => optional($image->captured_at)->toIso8601String(),
            ])->filter(fn ($photo) => !empty($photo['url']))->values()->all();
        }

        return [
            'id' => $transaction->id,
            'transaction_id' => $transaction->transaction_id,
            'weight_type' => $transaction->weight_type,
            'transfer_type' => $transaction->transfer_type,
            'select_mode' => $transaction->select_mode,
            'vehicle_type' => $transaction->vehicle_type,
            'vehicle_no' => $transaction->vehicle_no,
            'material' => $transaction->material,
            'productType' => $transaction->productType,
            'gross_weight' => $transaction->gross_weight,
            'tare_weight' => $transaction->tare_weight,
            'real_net' => $transaction->real_net,
            'deduction' => $transaction->deduction,
            'volume' => $transaction->volume,
            'price' => $transaction->price,
            'discount' => $transaction->discount,
            'amount' => $transaction->amount,
            'customer_name' => $transaction->customer_name,
            'vendor_name' => $transaction->vendor_name,
            'sale_id' => $transaction->sale_id,
            'purchase_id' => $transaction->purchase_id,
            'sector_id' => $transaction->sector_id,
            'sector_name' => $transaction->sector_name,
            'username' => $transaction->username,
            'status' => $transaction->status,
            'created_at' => $transaction->created_at,
            'photos' => $photos,
            'photo_urls' => array_column($photos, 'url'),
            'thumb' => $photos[0]['url'] ?? null,
        ];
    })->all();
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


    public function indexold(Request $request)
    {
        $q = WeightTransaction::query();

        // simple search
        if ($s = $request->get('s')) {
            $q->where(function ($sub) use ($s) {
                $sub->where('transaction_id', 'like', "%$s%")
                    ->orWhere('vehicle_no', 'like', "%$s%")
                    ->orWhere('customer_name', 'like', "%$s%");
            });
        }

        // status filter
        if ($st = $request->get('status')) {
            $q->where('status', $st);
        }

        $transactions = $q->latest()->paginate(10);
        $transactions->appends($request->query()); // preserve filters

        return view('weight_transactions.index', compact('transactions'));
    }

     public function index()
    {
        return view('weight_transactions.index'); // the Blade below
    }

    public function datatableold(Request $request)
    {
        $q = WeightTransaction::query()->select([
            'id',
            'transaction_id',
            'weight_type','transfer_type','select_mode',
            'vehicle_type','vehicle_no',
            'material','productType',
            'gross_weight','tare_weight','real_net',
            'volume','price','discount','amount',
            'customer_name',
            'sale_id','purchase_id',
            'sector_name','username',
            'status','created_at',
        ]);

        // ---- 6 filters ----
        // 1) global text
        if ($s = trim((string)$request->get('search_text'))) {
            $q->where(function($x) use ($s){
                $x->where('transaction_id','like',"%$s%")
                  ->orWhere('vehicle_no','like',"%$s%")
                  ->orWhere('customer_name','like',"%$s%")
                //   ->orWhere('vendor_name','like',"%$s%")
                  ->orWhere('material','like',"%$s%")
                  ->orWhere('sector_name','like',"%$s%")
                  ->orWhere('username','like',"%$s%");
            });
        }

        // 2) date range
        if ($from = $request->get('from_date')) {
            $to = $request->get('to_date') ?: $from;
            $q->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
        }

        // 3) weight type
        if ($wt = $request->get('weight_type')) $q->where('weight_type', $wt);

        // 4) transfer type
        if ($tt = $request->get('transfer_type')) $q->where('transfer_type', $tt);

        // 5) status
        if ($st = $request->get('status')) $q->where('status', $st);

        // 6) vehicle no
        if ($vno = trim((string)$request->get('vehicle_no'))) {
            $q->where('vehicle_no','like',"%$vno%");
        }

        $rows = $q->orderByDesc('created_at')->limit(200)->get(); // cap for speed
        return response()->json(['data' => $rows]);
    }



    public function create()
    {
        $statuses = ['Unfinished', 'Finished', 'Reject'];
        return view('weight_transactions.create', compact('statuses'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        // derives
        $data['amount']   = $this->calcAmount($data['volume'] ?? null, $data['price'] ?? null);
        $data['real_net'] = $this->calcRealNet($data['gross_weight'] ?? null, $data['tare_weight'] ?? null, $data['discount'] ?? null);

        $t = WeightTransaction::create($data);

        return redirect()->route('weight_transactions.show', $t->id)
            ->with('success', 'Transaction created.');
    }

    public function show($id)
    {
        $transaction = WeightTransaction::findOrFail($id);
        return view('weight_transactions.show', compact('transaction'));
    }

    // public function edit($id)
    // {
    //     $transaction = WeightTransaction::findOrFail($id);
    //     $statuses = ['Unfinished', 'Finished', 'Reject'];
    //     return view('weight_transactions.edit', compact('transaction', 'statuses'));
    // }
    public function edit($id)
{
    $transaction = WeightTransaction::findOrFail($id);
    $statuses = ['Unfinished','Finished','Reject'];

    // previous URL সেশন-এ রাখা (edit পেজ না হলে)
    $prev = url()->previous();
    if (!str_contains($prev, '/weight_transactions/'.$id.'/edit')) {
        session(['wt_return' => $prev]);
    }

    return view('weight_transactions.edit', compact('transaction','statuses'));
}

    public function update(Request $request, $id)
    {
        $t = WeightTransaction::findOrFail($id);
        $data = $this->validatePayload($request);

        // derive with fallback to existing
        $volume = $data['volume'] ?? $t->volume;
        $price  = $data['price']  ?? $t->price;
        $gross  = $data['gross_weight'] ?? $t->gross_weight;
        $tare   = $data['tare_weight']  ?? $t->tare_weight;
        $disc   = $data['discount']     ?? $t->discount;

        $data['amount']   = $this->calcAmount($volume, $price);
        $data['real_net'] = $this->calcRealNet($gross, $tare, $disc);

        $t->update($data);

        return redirect()->route('weight_transactions.show', $t->id)
            ->with('success', 'Transaction updated.');
    }

    public function destroy($id)
    {
        WeightTransaction::findOrFail($id)->delete();
        return redirect()->route('weight_transactions.index')
            ->with('success', 'Transaction deleted.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'transaction_id' => ['nullable','string','max:100'],
            'weight_type'    => ['nullable','string','max:50'],
            'transfer_type'  => ['nullable','string','max:50'],
            'select_mode'    => ['nullable','string','max:50'],

            'vehicle_type'   => ['nullable','string','max:50'],
            'vehicle_no'     => ['nullable','string','max:50'],
            'material'       => ['nullable','string','max:100'],
            'productType'    => ['nullable','string','max:100'],

            'gross_weight'   => ['nullable','numeric'],
            'gross_time'     => ['nullable','date'],
            'gross_operator' => ['nullable','string','max:100'],

            'tare_weight'    => ['nullable','numeric'],
            'tare_time'      => ['nullable','date'],
            'tare_operator'  => ['nullable','string','max:100'],

            'volume'         => ['nullable','numeric'],
            'price'          => ['nullable','numeric'],
            'amount'         => ['nullable','numeric'],
            'discount'       => ['nullable','numeric'],
            'real_net'       => ['nullable','numeric'],

            'customer_id'    => ['nullable','integer'],
            'vendor_id'      => ['nullable','integer'],
            'customer_name'  => ['nullable','string','max:150'],
            'sale_id'        => ['nullable','string','max:100'],
            'purchase_id'    => ['nullable','string','max:100'],

            'sector_id'      => ['nullable','integer'],
            'sector_name'    => ['nullable','string','max:150'],

            'note'           => ['nullable','string'],
            'others'         => ['nullable','string'],
            'username'       => ['nullable','string','max:100'],
            'status'         => ['nullable', Rule::in(['Unfinished','Finished','Reject'])],
        ]);
    }

    private function calcAmount($volume, $price): ?float
    {
        if ($volume === null || $price === null) return null;
        return round(((float)$volume) * ((float)$price), 2);
    }

    private function calcRealNet($gross, $tare, $disc): ?float
    {
        if ($gross === null || $tare === null) return null;
        $d = $disc ?? 0;
        return round(((float)$gross - (float)$tare) - (float)$d, 2);
    }

//     public function showTable()
// {
//     return redirect()->route('dashboard-table');
// }
}
