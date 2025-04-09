<?php namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWarehouseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $warehouseId = $this->route('warehouse')->id; // الحصول على ID المخزن الحالي

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('warehouses', 'name')->ignore($warehouseId), // تجاهل السجل الحالي عند التحقق من التفرد
            ],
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