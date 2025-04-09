<?php namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWarehouseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:warehouses,name', // الاسم مطلوب وفريد
            'location' => 'nullable|string|max:500',
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم المخزن',
            'location' => 'الموقع',
            'is_active' => 'الحالة (نشط)',
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => 'اسم المخزن موجود بالفعل.',
            'name.required' => 'يجب ادحال اسم المخزن.',
        ];
    }
}