<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WMaterialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'oldmId' => 'nullable|string|max:255',
            'mName' => 'required|string|max:255',
            'mNameBangla' => 'nullable|string|max:255',
            'categoryType' => 'nullable',
            'note' => 'nullable|string|max:500',
        ];
    }
}
