<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule; // استيراد Rule

class UpdateMedicineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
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
        $medicineId = $this->route('medicine')->id; // الحصول على ID الدواء الحالي من المسار

        return [
            'trade_name' => 'required|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'requires_prescription' => 'required|boolean',
            // --- قواعد الحقول الجديدة ---
            'category_id' => 'nullable|integer|exists:medicine_categories,id',
            'unit_id' => 'nullable|integer|exists:medicine_units,id',
            'strength' => 'nullable|string|max:100',
            'storage_conditions' => 'nullable|string|max:500',
            // تعديل قاعدة الباركود: يجب أن يكون فريداً، مع تجاهل الدواء الحالي
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('medicines', 'barcode')->ignore($medicineId),
            ],
            'low_stock_threshold' => 'nullable|integer|min:0',
            'is_active' => 'required|boolean',
            // ---------------------------
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        // يمكن نسخ نفس مصفوفة attributes من StoreMedicineRequest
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
            // 'is_active.boolean' => 'حقل الحالة يجب ان يكون من النوع boolean.',
        ];
    }
}
