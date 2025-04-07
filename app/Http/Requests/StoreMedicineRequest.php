<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule; // استيراد Rule للتحقق من التفرد

class StoreMedicineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * سنفترض أن المستخدم المصادق عليه يمكنه القيام بذلك
     * يمكنك إضافة منطق صلاحيات أكثر تعقيداً هنا إذا لزم الأمر
     *
     * @return bool
     */
    public function authorize()
    {
        return true; // السماح للمستخدم المصادق عليه
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'trade_name' => 'required|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'requires_prescription' => 'required|boolean',
            // --- قواعد الحقول الجديدة ---
            'category_id' => 'nullable|integer|exists:medicine_categories,id', // يجب أن تكون القيمة موجودة في جدول التصنيفات
            'unit_id' => 'nullable|integer|exists:medicine_units,id',       // يجب أن تكون القيمة موجودة في جدول الوحدات
            'strength' => 'nullable|string|max:100',
            'storage_conditions' => 'nullable|string|max:500',
            'barcode' => 'nullable|string|max:100|unique:medicines,barcode', // يجب أن يكون الباركود فريداً في جدول الأدوية
            'low_stock_threshold' => 'nullable|integer|min:0',
            'is_active' => 'required|boolean',
            // ---------------------------
        ];
    }

    /**
     * Get custom attributes for validator errors.
     * (اختياري: لترجمة أسماء الحقول في رسائل الخطأ)
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'trade_name' => 'الاسم التجاري',
            'scientific_name' => 'الاسم العلمي',
            'manufacturer' => 'الشركة المصنعة',
            'requires_prescription' => 'يتطلب وصفة طبية',
            'category_id' => 'التصنيف',
            'unit_id' => 'الوحدة',
            'strength' => 'التركيز',
            'storage_conditions' => 'شروط التخزين',
            'barcode' => 'الباركود',
            'low_stock_threshold' => 'حد المخزون الأدنى',
            'is_active' => 'الحالة (نشط)',
        ];
    }

    public function messages()
    {
        return [
            'category_id.exists' => 'التصنيف غير موجود.',
            'unit_id.exists' => 'الوحدة غير موجودة.',
            'barcode.unique' => 'الباركود موجود بالفعل.',
            'low_stock_threshold.min' => 'حد المخزون الأدنى يجب ان يكون على الاقل 0.',
            'is_active.required' => 'حقل الحالة مطلوب.',
//            'is_active.boolean' => 'حقل الحالة يجب ان يكون من النوع boolean.',
        ];
    }
}
