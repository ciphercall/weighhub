<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WeightTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'weight_type' => ['nullable', 'string', 'max:50'],
            'transfer_type' => ['nullable', 'string', 'max:50'],
            'select_mode' => ['nullable', 'string', 'max:50'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'material' => ['nullable', 'string', 'max:100'],
            'productType' => ['nullable', 'string', 'max:100'],
            'gross_weight' => ['nullable', 'numeric', 'min:0'],
            'gross_time' => ['nullable', 'date'],
            'gross_operator' => ['nullable', 'string', 'max:100'],
            'tare_weight' => ['nullable', 'numeric', 'min:0'],
            'tare_time' => ['nullable', 'date'],
            'tare_operator' => ['nullable', 'string', 'max:100'],
            'volume' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer', Rule::exists('w_customer', 'id')->whereNull('deleted_at')],
            'vendor_id' => ['nullable', 'integer', Rule::exists('w_vendor', 'id')->whereNull('deleted_at')],
            'sale_id' => ['nullable', 'string', 'max:100'],
            'purchase_id' => ['nullable', 'string', 'max:100'],
            'sector_id' => ['nullable', 'integer', Rule::exists('sectors', 'id')->whereNull('deleted_at')],
            'status' => ['nullable', Rule::in(['Unfinished', 'Finished', 'Reject'])],
            'note' => ['nullable', 'string', 'max:5000'],
            'others' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
