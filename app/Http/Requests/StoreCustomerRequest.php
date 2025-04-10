<?php namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest {
    public function authorize(): bool { return true; }

    public function rules(): array {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50', // يمكنك إضافة unique إذا أردت مع تجاهل القيم الفارغة
            'email' => 'nullable|email|max:255|unique:customers,email',
            'address' => 'nullable|string',
            'customer_type' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_active' => 'required|boolean',
        ];
    }
    public function attributes(): array {
        return [
            'name' => 'اسم العميل', 'phone' => 'الهاتف', 'email' => 'البريد الإلكتروني',
            'address' => 'العنوان', 'customer_type' => 'نوع العميل', 'notes' => 'الملاحظات',
            'is_active' => 'الحالة',
        ];
    }

    public function messages()
    {
        return [
            'email.unique' => 'البريد الإلكتروني مستخدم من قبل',
            'phone.unique' => 'الهاتف مستخدم من قبل',
            'name.required' => 'يجب ادحال اسم العميل',
        ];
    }
}