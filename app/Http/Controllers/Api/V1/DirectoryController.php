<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WCustomerRequest;
use App\Http\Requests\WMaterialRequest;
use App\Http\Requests\WVendorRequest;
use App\Http\Resources\WCustomerResource;
use App\Http\Resources\WMaterialResource;
use App\Http\Resources\WVendorResource;
use App\Models\WCustomer;
use App\Models\WMaterial;
use App\Models\WVendor;
use App\Models\Sector;
use App\Models\UserManagesSectors;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DirectoryController extends Controller
{
    public function customers(Request $request)
    {
        return $this->listing($request, WCustomer::query(), WCustomerResource::class, [
            'cId', 'oldcId', 'cName', 'cNameBangla', 'phone', 'address',
        ], [
            'customer_id' => 'cId',
            'old_c_id' => 'oldcId',
            'c_name' => 'cName',
            'phone' => 'phone',
            'address' => 'address',
        ]);
    }

    public function customer(string $id)
    {
        $customer = WCustomer::query()->find($id);
        if (! $customer) {
            return $this->notFound('Customer');
        }

        return new WCustomerResource($customer);
    }

    public function storeCustomer(WCustomerRequest $request)
    {
        return $this->createRecord(WCustomer::class, WCustomerResource::class, $request->validated());
    }

    public function updateCustomer(WCustomerRequest $request, string $id)
    {
        return $this->updateRecord(WCustomer::class, WCustomerResource::class, $id, $request->validated());
    }

    public function deleteCustomer(string $id)
    {
        return $this->deleteRecord(WCustomer::class, $id);
    }

    public function vendors(Request $request)
    {
        return $this->listing($request, WVendor::query(), WVendorResource::class, [
            'vId', 'oldvId', 'vName', 'vNamebangla', 'phone', 'address',
        ], [
            'vId' => 'vId',
            'v_id' => 'vId',
            'oldvId' => 'oldvId',
            'old_v_id' => 'oldvId',
            'vName' => 'vName',
            'v_name' => 'vName',
            'vNamebangla' => 'vNamebangla',
            'v_name_bangla' => 'vNamebangla',
            'phone' => 'phone',
            'address' => 'address',
        ]);
    }

    public function vendor(string $id)
    {
        $vendor = WVendor::query()->find($id);
        if (! $vendor) {
            return $this->notFound('Vendor');
        }

        return new WVendorResource($vendor);
    }

    public function storeVendor(WVendorRequest $request)
    {
        return $this->createRecord(WVendor::class, WVendorResource::class, $request->validated());
    }

    public function updateVendor(WVendorRequest $request, string $id)
    {
        return $this->updateRecord(WVendor::class, WVendorResource::class, $id, $request->validated());
    }

    public function deleteVendor(string $id)
    {
        return $this->deleteRecord(WVendor::class, $id);
    }

    public function materials(Request $request)
    {
        return $this->listing($request, WMaterial::query(), WMaterialResource::class, [
            'mId', 'oldmId', 'mName', 'mNameBangla', 'categoryType', 'note',
        ], [
            'm_id' => 'mId',
            'old_m_id' => 'oldmId',
            'm_name' => 'mName',
            'm_name_bangla' => 'mNameBangla',
            'category_type' => 'categoryType',
            'note' => 'note',
            'mId' => 'mId',
            'oldmId' => 'oldmId',
            'mName' => 'mName',
            'mNameBangla' => 'mNameBangla',
            'categoryType' => 'categoryType',
        ]);
    }

    public function material(string $id)
    {
        $material = WMaterial::query()->find($id);
        if (! $material) {
            return $this->notFound('Material');
        }

        return new WMaterialResource($material);
    }

    public function storeMaterial(WMaterialRequest $request)
    {
        return $this->createRecord(WMaterial::class, WMaterialResource::class, $request->validated());
    }

    public function updateMaterial(WMaterialRequest $request, string $id)
    {
        return $this->updateRecord(WMaterial::class, WMaterialResource::class, $id, $request->validated());
    }

    public function deleteMaterial(string $id)
    {
        return $this->deleteRecord(WMaterial::class, $id);
    }

    public function filterOptions(Request $request)
    {
        $user = $request->user();
        $isAdmin = $this->toBool($user->isAdmin) || $this->toBool($user->isSuperAdmin);
        $sectorQuery = Sector::query()->select(['id', 'name'])->orderBy('name');

        if (! $isAdmin) {
            $sectorIds = UserManagesSectors::query()
                ->where('userId', $user->getKey())
                ->pluck('sectorId');
            $sectorQuery->whereIn('id', $sectorIds);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'customers' => WCustomer::query()->select(['id', 'cId', 'cName'])->orderBy('cName')->get(),
                'vendors' => WVendor::query()->select(['id', 'vId', 'vName'])->orderBy('vName')->get(),
                'materials' => WMaterial::query()->select(['id', 'mId', 'mName'])->orderBy('mName')->get(),
                'sectors' => $sectorQuery->get(),
                'users' => User::query()->select(['id', 'name', 'username'])->orderBy('name')->get(),
                'statuses' => ['Unfinished', 'Finished', 'Reject'],
                'weight_types' => ['Purchase', 'Sales'],
                'transfer_types' => ['in', 'out'],
            ],
        ]);
    }

    private function listing(
        Request $request,
        Builder $query,
        string $resource,
        array $searchable,
        array $columnFilters = []
    ): mixed
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            's' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
        foreach ($columnFilters as $parameter => $column) {
            $rules[$parameter] = ['nullable', 'string', 'max:100'];
        }

        $filters = $request->validate($rules);

        $search = $filters['q'] ?? $filters['s'] ?? null;
        if ($search !== null && $search !== '') {
            $query->where(function (Builder $searchQuery) use ($searchable, $search): void {
                foreach ($searchable as $column) {
                    $searchQuery->orWhere($column, 'ilike', '%' . $search . '%');
                }
            });
        }

        foreach ($columnFilters as $parameter => $column) {
            if (isset($filters[$parameter]) && $filters[$parameter] !== '') {
                $query->where($column, 'ilike', '%' . $filters[$parameter] . '%');
            }
        }

        $records = $query
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        return $resource::collection($records);
    }

    private function createRecord(string $model, string $resource, array $data)
    {
        $record = DB::transaction(fn () => $model::create($data));

        return (new $resource($record))->response()->setStatusCode(201);
    }

    private function updateRecord(string $model, string $resource, string $id, array $data)
    {
        $record = $model::query()->findOrFail($id);
        DB::transaction(fn () => $record->update($data));

        return new $resource($record->fresh());
    }

    private function deleteRecord(string $model, string $id)
    {
        $record = $model::query()->findOrFail($id);
        $record->delete();

        return response()->json([
            'success' => true,
            'message' => 'Record deleted successfully.',
        ]);
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'on'], true);
    }

    private function notFound(string $resource)
    {
        return response()->json([
            'success' => false,
            'message' => $resource . ' not found for the given database ID.',
            'errors' => [
                'id' => ['No ' . strtolower($resource) . ' record exists with this ID.'],
            ],
        ], 404);
    }
}
