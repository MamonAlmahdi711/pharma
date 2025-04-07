<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // السماح للمستخدم المصادق عليه
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255|unique:suppliers,email',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'vat_number' => 'nullable|string|max:100|unique:suppliers,vat_number',
            'notes' => 'nullable|string',
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array // لأسماء الحقول بالعربية في رسائل الخطأ
    {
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
        return [
            'email.unique' => 'البريد الإلكتروني موجود بالفعل.',
            'vat_number.unique' => 'الرقم الضريبي/السجل التجاري موجود بالفعل.',
        ];
    }
}