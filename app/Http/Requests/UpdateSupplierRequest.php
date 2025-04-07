<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // السماح للمستخدم المصادق عليه
    }

    public function rules(): array
    {
        $supplierId = $this->route('supplier')->id; // الحصول على ID المورد الحالي

        return [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email')->ignore($supplierId), // تجاهل السجل الحالي عند التحقق من التفرد
            ],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'vat_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('suppliers', 'vat_number')->ignore($supplierId), // تجاهل السجل الحالي
            ],
            'notes' => 'nullable|string',
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        // يمكن نسخ نفس مصفوفة attributes من StoreSupplierRequest
        return [
            'name' => 'اسم المورد',
            'contact_person' => 'اسم جهة الاتصال',
            'email' => 'البريد الإلكتروني',
            'phone' => 'الهاتف',
            'address' => 'العنوان',
            'vat_number' => 'الرقم الضريبي/السجل التجاري',
            'notes' => 'الملاحظات',
            'is_active' => 'الحالة (نشط)',
        ];
    }

    public function messages()
    {
        // يمكن نسخ نفس مصفوفة messages من StoreSupplierRequest
        return [
            'email.unique' => 'البريد الإلكتروني موجود بالفعل.',
            'vat_number.unique' => 'الرقم الضريبي/السجل التجاري موجود بالفعل.',
        ];
    }
}