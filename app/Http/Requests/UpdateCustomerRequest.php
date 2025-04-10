<?php namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest {
    public function authorize(): bool { return true; }

    public function rules(): array {
        $customerId = $this->route('customer')->id;

        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customerId)],
            'address' => 'nullable|string',
            'customer_type' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_active' => 'required|boolean',
        ];
    }
    public function attributes(): array {
        // نفس مصفوفة attributes السابقة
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