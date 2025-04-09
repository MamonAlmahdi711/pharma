<?php namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class StoreSalesInvoiceRequest extends FormRequest {
    public function authorize(): bool { return true; }

    public function rules(): array {
        return [
            'invoice_date' => 'required|date',
            'warehouse_id' => 'required|integer|exists:warehouses,id', // التأكد أن المخزن موجود ونشط
            'customer_id' => 'nullable|integer|exists:customers,id', // افترض وجود جدول customers لاحقاً
            'notes' => 'nullable|string',
            'discount_amount' => 'nullable|numeric|min:0', // اختياري مبدئياً
            'tax_amount' => 'nullable|numeric|min:0',    // اختياري مبدئياً

            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|integer|exists:medicines,id', // تأكد أن الدواء موجود ونشط
            'items.*.quantity' => 'required|integer|min:1',
            // لا نضع سعر هنا، سيتم تحديده من المخزون
        ];
    }
    public function attributes(): array {
        return [
            'invoice_date' => 'تاريخ الفاتورة',
            'warehouse_id' => 'المخزن',
            'customer_id' => 'العميل',
            'discount_amount' => 'مبلغ الخصم',
            'tax_amount' => 'مبلغ الضريبة',
            'items' => 'البنود',
            'items.*.medicine_id' => 'الدواء',
            'items.*.quantity' => 'الكمية',
        ];
    }

    public function messages()
    {
        return [
            'warehouse_id.exists' => 'المخزن غير موجود.',
            'customer_id.exists' => 'العميل غير موجود.',
            'items.*.medicine_id.exists' => 'الدواء غير موجود.',
            'items.*.quantity.required' => 'الكمية مطلوبة.',
            'items.*.quantity.integer' => 'الكمية يجب ان تكون رقم.',
            'items.*.quantity.min' => 'الكمية يجب ان تكون اكبر من 0.',
            'items.required' => 'مطلوب بند واحد على الأقل.',
            'items.*.required' => 'مطلوب بند واحد على الأقل.',
            'items.*.medicine_id.required' => 'مطلوب دواء واحد على الأقل.',
        ];
    }
}