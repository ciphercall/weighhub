<?php

namespace App\Http\Controllers;

use App\Http\Requests\WCustomerRequest;
use App\Models\WCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WCustomerController extends Controller
{
    public function index(Request $request)
    {
        $pageSizes = [10, 25, 50, 100];
        $requestedSize = $request->query('per_page');
        $perPage = in_array($requestedSize, array_map('strval', $pageSizes), true)
            ? (int) $requestedSize
            : 25;

        $q = WCustomer::query();

        if ($s = $request->get('s')) {
            $q->where(function ($sub) use ($s) {
                $sub->where('cName', 'like', "%$s%")
                    ->orWhere('cId', 'like', "%$s%")
                    ->orWhere('phone', 'like', "%$s%");
            });
        }

        $customers = $q->latest()->paginate($perPage);
        $customers->appends($request->query());

        return view('w_customers.index', compact('customers', 'pageSizes'));
    }

    public function create()
    {
        return view('w_customers.create');
    }

    public function store(WCustomerRequest $request)
    {
        DB::transaction(fn () => WCustomer::create($request->validated()));

        return redirect()
            ->route('w_customers.index')
            ->with('success', 'Customer created successfully.');
    }

    public function show($id)
    {
        $customer = WCustomer::findOrFail($id);
        return view('w_customers.show', compact('customer'));
    }

    public function edit($id)
    {
        $customer = WCustomer::findOrFail($id);
        return view('w_customers.edit', compact('customer'));
    }

    public function update(WCustomerRequest $request, $id)
    {
        $customer = WCustomer::findOrFail($id);
        $customer->update($request->validated());

        return redirect()
            ->route('w_customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy($id)
    {
        WCustomer::findOrFail($id)->delete(); // soft delete
        return redirect()
            ->route('w_customers.index')
            ->with('success', 'Customer deleted.');
    }
}
