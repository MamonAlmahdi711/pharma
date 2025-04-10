<?php namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\SalesInvoiceItem; // للتحقق من الكمية الأصلية
use App\Models\SalesReturnItem;
use Illuminate\Validation\Rule;

// للتحقق من الكميات المرتجعة سابقاً

class StoreSalesReturnRequest extends FormRequest {
    public function authorize(): bool { return true; }

    public function rules(): array {
        return [
            'return_date' => 'required|date',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'original_sales_invoice_id' => 'nullable|integer|exists:sales_invoices,id', // رابط الفاتورة الأصلية
            'customer_id' => 'nullable|integer|exists:customers,id', // لاحقاً
            'reason' => 'nullable|string',
            'notes' => 'nullable|string',

            'items' => 'required|array|min:1',
            // يجب أن نرسل بند الفاتورة الأصلي والكمية المرتجعة
            'items.*.sales_invoice_item_id' => [
                'required',
                'integer',
                Rule::exists('sales_invoice_items', 'id')->where(function ($query) {
                    // تأكد أن البند يتبع الفاتورة الأصلية المحددة (إذا تم تحديدها)
                    if ($this->input('original_sales_invoice_id')) {
                        $query->where('sales_invoice_id', $this->input('original_sales_invoice_id'));
                    }
                }),
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                // --- التحقق المخصص للكمية ---
                function ($attribute, $value, $fail) {
                    // استخراج index البند الحالي
                    $index = explode('.', $attribute)[1];
                    // الحصول على ID بند الفاتورة الأصلي لهذا البند
                    $originalItemId = $this->input("items.{$index}.sales_invoice_item_id");

                    if (!$originalItemId) return; // لا يمكن التحقق بدون ID البند الأصلي

                    // جلب بند الفاتورة الأصلي
                    $originalItem = SalesInvoiceItem::find($originalItemId);
                    if (!$originalItem) {
                        $fail("البند الأصلي للفاتورة (ID: {$originalItemId}) غير موجود.");
                        return;
                    }

                    // حساب إجمالي الكمية المرتجعة سابقاً لهذا البند
                    $previouslyReturnedQty = SalesReturnItem::where('sales_invoice_item_id', $originalItemId)->sum('quantity');

                    // الكمية المتاحة للإرجاع = الكمية الأصلية - الكمية المرتجعة سابقاً
                    $availableToReturn = $originalItem->quantity - $previouslyReturnedQty;

                    if ($value > $availableToReturn) {
                        $fail("الكمية المرتجعة المطلوبة ({$value}) أكبر من الكمية المتاحة للإرجاع ({$availableToReturn}) للبند.");
                    }
                },
                // --- نهاية التحقق المخصص ---
            ],
        ];
    }
    public function attributes(): array {
        return [
            'return_date' => 'تاريخ الإرجاع',
            'warehouse_id' => 'المخزن المستقبل',
            'original_sales_invoice_id' => 'الفاتورة الأصلية',
            'customer_id' => 'العميل',
            'reason' => 'سبب الإرجاع',
            'items' => 'البنود المرتجعة',
            'items.*.sales_invoice_item_id' => 'بند الفاتورة الأصلي',
            'items.*.quantity' => 'الكمية المرتجعة',
        ];
    }

    public function messages()
    {
        return [
            'original_sales_invoice_id.exists' => 'الفاتورة الأصلية المحددة غير موجودة.',
            'items.*.sales_invoice_item_id.exists' => 'بند الفاتورة الأصلي المحدد غير موجود.',
            'items.*.quantity.required' => 'الكمية مطلوبة.',
            'items.*.quantity.integer' => 'الكمية يجب ان تكون رقم.',
            'items.*.quantity.min' => 'الكمية يجب ان تكون اكبر من 0.',
            'items.required' => 'مطلوب بند واحد على الأقل.',
            'items.*.required' => 'مطلوب بند واحد على الأقل.',
            'items.*.sales_invoice_item_id.required' => 'مطلوب بند واحد على الأقل.',
        ];
    }
}