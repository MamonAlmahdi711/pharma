<?php namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule; // <-- Import Rule

class StoreStockEntryRequest extends FormRequest {
    public function authorize(): bool { return true; } // السماح للمستخدم المصادق عليه

    public function rules(): array {
        return [
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'entry_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',

            // التحقق من مصفوفة البنود
            'items' => 'required|array|min:1', // يجب وجود بند واحد على الأقل
            // قواعد لكل عنصر في المصفوفة items
            'items.*.medicine_id' => 'required|integer|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.selling_price' => 'required|numeric|min:1',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date' => 'required|date|after_or_equal:today', // تاريخ الانتهاء لا يكون في الماضي
            'items.*.cost_price' => 'nullable|numeric|min:1',
        ];
    }
    public function attributes(): array { // لأسماء الحقول بالعربية
        return [
            'supplier_id' => 'المورد',
            'warehouse_id' => 'المخزن',
            'entry_date' => 'تاريخ الإدخال',
            'reference' => 'الرقم المرجعي',
            'items' => 'البنود',
            'items.*.medicine_id' => 'الدواء',
            'items.*.quantity' => 'الكمية',
            'items.*.selling_price' => 'سعر البيع',
            'items.*.batch_number' => 'رقم التشغيلة',
            'items.*.expiry_date' => 'تاريخ الانتهاء',
            'items.*.cost_price' => 'سعر التكلفة',
        ];
    }

    public function messages()
    {
        return [
            'items.*.expiry_date.after_or_equal' => 'تاريخ الانتهاء يجب ان يكون بعد تاريخ اليوم.',
            'items.*.cost_price.min' => 'سعر التكلفة يجب ان يكون اكبر من 0',
            'items.*.selling_price.min' => 'سعر البيع يجب ان يكون اكبر من 0',
            'items.*.quantity.min' => 'الكمية يجب ان يكون اكبر من 0',
            'items.*.medicine_id.exists' => 'الدواء غير موجود',
            'items.*.selling_price.required' => 'سعر البيع مطلوب',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.expiry_date.required' => 'تاريخ الانتهاء مطلوب',
            'items.*.batch_number.required' => 'رقم التشغيل مطلوب',
            'items.*.cost_price.required' => 'سعر التكلفة مطلوب',
            'items.*.medicine_id.required' => 'الدواء مطلوب',
            'items.*.expiry_date.date' => 'تاريخ الانتهاء يجب ان يكون بصيغة تاريخ',
            'items.*.cost_price.numeric' => 'سعر التكلفة يجب ان يكون رقم',
            'items.*.selling_price.numeric' => 'سعر البيع يجب ان يكون رقم',
            'items.*.quantity.integer' => 'الكمية يجب ان تكون رقم',
            'items.*.batch_number.string' => 'رقم التشغيل يجب ان يكون رقم',
            'items.required' => 'مطلوب بند واحد على الأقل',
            'warehouse_id.required' => 'يجب اختيار المخزن',
            'warehouse_id.exists' => 'المخزن غير موجود',
            'supplier_id.required' => 'يجب اختيار المورد',
            'supplier_id.exists' => 'المورد غير موجود',
            'entry_date.required' => 'مطلوب تاريخ الإدخال',
            'entry_date.date' => 'تاريخ الإدخال يجب ان يكون بصيغة تاريخ',
            'reference.required' => 'مطلوب رقم المرجع',

        ];
    }
}