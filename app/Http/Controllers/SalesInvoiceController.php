<?php

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Medicine;
use App\Models\Warehouse;
use App\Models\MedicineStockItem;
 use App\Models\Customer; // لاحقاً
use App\Http\Requests\StoreSalesInvoiceRequest;
// use App\Http\Requests\UpdateSalesInvoiceRequest; // التعديل معقد
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Exception; // لاستخدام الاستثناءات

class SalesInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view sales invoices');
        $salesInvoices = SalesInvoice::with(['warehouse', 'customer', 'creator'])
            ->latest('invoice_date')
            ->paginate(15);
        return Inertia::render('SalesInvoices/Index', [
            'salesInvoices' => $salesInvoices,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create sales invoice');
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);
         $customers = Customer::orderBy('name')->get(['id', 'name']); // لاحقاً

        // --- جلب الأدوية المتاحة للبيع ---
        // جلب الأدوية التي لديها رصيد متاح (> 0) في أي من المخازن النشطة
        // هذا الاستعلام قد يكون معقداً إذا كان عدد الأدوية كبيراً جداً
        // طريقة مبسطة: جلب كل الأدوية النشطة، والتحقق من الرصيد سيتم لاحقاً عند الحفظ أو عبر API
        $medicines = Medicine::where('is_active', true)
            ->orderBy('trade_name')
            ->select('id', 'trade_name', 'strength')
            ->get();
        // طريقة أفضل: استخدام API endpoint لجلب الأدوية مع بحث ورصيد عند الحاجة في الفورم

        return Inertia::render('SalesInvoices/Create', [
            'warehouses' => $warehouses,
            'customers' => $customers,
            'medicinesForSelect' => $medicines, // قائمة أولية للاختيار
        ]);
    }

    /**
     * Store a newly created resource in storage.
     * ---- هذا هو الجزء الأكثر تعقيداً ----
     */
    public function store(StoreSalesInvoiceRequest $request)
    {
        $this->authorize('create sales invoice');
        $validatedData = $request->validated();
        $warehouseId = $validatedData['warehouse_id'];
        $invoiceItemsData = $validatedData['items'];

        $grandTotal = 0;
        $subtotal = 0;
        $processedItems = []; // لتخزين تفاصيل البنود بعد معالجة المخزون

        // --- بدء Transaction ---
        try {
            DB::beginTransaction();

            // 1. المرور على البنود للتحقق من المخزون وحساب التكاليف (قبل إنشاء الفاتورة الرئيسية)
            foreach ($invoiceItemsData as $index => $itemData) {
                $medicineId = $itemData['medicine_id'];
                $medicineName = Medicine::find($medicineId)->trade_name;
                $requestedQuantity = $itemData['quantity'];
                $quantityFulfilled = 0;
                $itemSubtotal = 0;

                // --- تطبيق منطق FEFO (First Expiry, First Out) ---
                $availableStockItems = MedicineStockItem::where('medicine_id', $medicineId)
                    ->where('warehouse_id', $warehouseId)
                    ->where('quantity', '>', 0)
                    ->orderBy('expiry_date', 'asc') // الأقدم انتهاءً أولاً
                    ->get();

                if ($availableStockItems->sum('quantity') < $requestedQuantity) {
                    // كمية غير كافية في المخزون
                    throw new Exception(  " الكمية المطلوبة للدواء (  {$medicineName}) غير متوفرة في المخزن المحدد. المتوفر: " . $availableStockItems->sum('quantity'));
                }

                // المرور على دفعات المخزون المتاحة حسب الأقدم انتهاءً
                foreach ($availableStockItems as $stockItem) {
                    $qtyToDeduct = min($requestedQuantity - $quantityFulfilled, $stockItem->quantity);

                    if ($qtyToDeduct <= 0) continue; // إذا تم تلبية الكمية بالفعل

                    // تخزين تفاصيل هذا الخصم للمعالجة لاحقاً
                    $processedItems[] = [
                        'medicine_id' => $medicineId,
                        'medicine_stock_item_id' => $stockItem->id,
                        'quantity' => $qtyToDeduct,
                        'unit_price' => $stockItem->selling_price, // استخدام سعر البيع من سجل المخزون
                        'line_total' => $qtyToDeduct * $stockItem->selling_price,
                        'original_item_index' => $index, // للحفاظ على ترتيب الفاتورة الأصلي إن أردت
                    ];

                    $quantityFulfilled += $qtyToDeduct;
                    $itemSubtotal += $qtyToDeduct * $stockItem->selling_price;

                    if ($quantityFulfilled >= $requestedQuantity) {
                        break; // تم تلبية الكمية المطلوبة لهذا الدواء
                    }
                }
                $subtotal += $itemSubtotal; // إضافة مجموع البند للمجموع الفرعي للفاتورة
            } // نهاية حلقة البنود للتحقق والحساب

            // 2. حساب المجموع النهائي (مع الخصم والضريبة إن وجد)
            $discount = $validatedData['discount_amount'] ?? 0;
            $tax = $validatedData['tax_amount'] ?? 0; // يمكن حسابها كنسبة لاحقاً
            $grandTotal = ($subtotal - $discount) + $tax;

            // 3. إنشاء سجل الفاتورة الرئيسي
            $salesInvoice = SalesInvoice::create([
                'invoice_date' => $validatedData['invoice_date'],
                'customer_id' => $validatedData['customer_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'grand_total' => $grandTotal,
                'notes' => $validatedData['notes'] ?? null,
                'created_by' => Auth::id(),
                // invoice_number سيتم توليده تلقائياً بواسطة boot() method في النموذج
            ]);

            // 4. إنشاء بنود الفاتورة وخصم الكميات من المخزون
            foreach ($processedItems as $procItem) {
                // أ. إنشاء بند الفاتورة
                $salesInvoice->items()->create([
                    'medicine_id' => $procItem['medicine_id'],
                    'medicine_stock_item_id' => $procItem['medicine_stock_item_id'],
                    'quantity' => $procItem['quantity'],
                    'unit_price' => $procItem['unit_price'],
                    'line_total' => $procItem['line_total'],
                ]);

                // ب. خصم الكمية من سجل المخزون
                // استخدام قفل متشائم (Pessimistic Locking) لضمان عدم حدوث تضارب إذا حاول مستخدمان البيع من نفس الدفعة بنفس اللحظة
                $stockItemToUpdate = MedicineStockItem::where('id', $procItem['medicine_stock_item_id'])->lockForUpdate()->first();
                if ($stockItemToUpdate && $stockItemToUpdate->quantity >= $procItem['quantity']) {
                    $stockItemToUpdate->decrement('quantity', $procItem['quantity']);
                } else {
                    // هذا لا يجب أن يحدث بسبب التحقق المسبق، ولكنه إجراء احترازي
                    throw new Exception("خطأ في تحديث المخزون للدفعة ID: " . $procItem['medicine_stock_item_id']);
                }
            }

            // --- إنهاء Transaction بنجاح ---
            DB::commit();

            // توجيه المستخدم لصفحة عرض الفاتورة الجديدة
            return redirect()->route('sales-invoices.show', $salesInvoice->id)->with('success', 'تم إنشاء فاتورة المبيعات بنجاح.');

        } catch (\Exception $e) {
            // --- التراجع عن كل شيء في حالة الخطأ ---
            DB::rollBack();
            logger()->error('Sales Invoice Error: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            return redirect()->back()
                ->withInput()
                ->withErrors(['general' => 'حدث خطأ: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SalesInvoice $salesInvoice)
    {
        $this->authorize('view sales invoices');
        // تحميل العلاقات اللازمة لعرض التفاصيل
        $salesInvoice->load([
            'warehouse',
            'customer', // لاحقاً
            'creator',
            'items.medicine', // بيانات الدواء لكل بند
            'items.medicineStockItem' // بيانات دفعة المخزون لكل بند (للحصول على التشغيلة/الانتهاء إذا أردت)
        ]);

        return Inertia::render('SalesInvoices/Show', [
            'salesInvoice' => $salesInvoice,
        ]);
    }

    // --- دوال التعديل والحذف ستكون معقدة جداً بسبب المخزون، يفضل تجنبها مبدئياً ---
    public function edit(SalesInvoice $salesInvoice) { abort(404); }
    public function update(Request $request, SalesInvoice $salesInvoice) { abort(404); }
    public function destroy(SalesInvoice $salesInvoice) { abort(403, 'Deleting sales invoices is not allowed.'); }
}