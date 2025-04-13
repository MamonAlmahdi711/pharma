<?php

namespace App\Http\Controllers;

use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\MedicineStockItem;
use App\Models\Warehouse;
 use App\Models\Customer;
use App\Http\Requests\StoreSalesReturnRequest; // <-- استخدام Form Request
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Exception;

class SalesReturnController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view sales returns');
        $salesReturns = SalesReturn::with([
            'original_sales_invoice' => function ($query) {
                 $query->with('customer'); // قم بتفعيل هذا السطر عند إنشاء وحدة العملاء والعلاقة
            },
            'warehouse',
            'customer', // يمكنك تحميل العميل مباشرة للمرتجع إذا كان الحقل مستقلاً
            'creator'
        ])
            ->latest('return_date')
            ->paginate(15);

        return Inertia::render('SalesReturns/Index', [
            'salesReturns' => $salesReturns,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create sales return');
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);
         $customers = Customer::orderBy('name')->get(['id', 'name']);

        // لا نمرر الفواتير أو البنود هنا، سيتم جلبها عبر API أو عند البحث في الواجهة
        return Inertia::render('SalesReturns/Create', [
            'warehouses' => $warehouses,
             'customers' => $customers,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSalesReturnRequest $request)
    {
        $this->authorize('create sales return');
        $validatedData = $request->validated();
        $warehouseId = $validatedData['warehouse_id']; // المخزن الذي يتم الإرجاع إليه
        $returnItemsData = $validatedData['items'];

        $totalCredit = 0;

        // --- بدء Transaction ---
        try {
            DB::beginTransaction();

            // 1. إنشاء سجل الإرجاع الرئيسي (بدون المبلغ الإجمالي الآن)
            $salesReturn = SalesReturn::create([
                'return_date' => $validatedData['return_date'],
                'original_sales_invoice_id' => $validatedData['original_sales_invoice_id'] ?? null,
                'customer_id' => $validatedData['customer_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'reason' => $validatedData['reason'] ?? null,
                'notes' => $validatedData['notes'] ?? null,
                'created_by' => Auth::id(),
                'total_credit_amount' => 0, // سيتم تحديثه لاحقاً
            ]);

            // 2. المرور على البنود المرتجعة
            foreach ($returnItemsData as $itemData) {
                $originalInvoiceItemId = $itemData['sales_invoice_item_id'];
                $returnedQuantity = $itemData['quantity'];

                // جلب بند الفاتورة الأصلي للحصول على التفاصيل
                $originalItem = SalesInvoiceItem::with('medicineStockItem')->findOrFail($originalInvoiceItemId);

                // التحقق المخصص تم في FormRequest، ولكن يمكن إضافة تحقق إضافي هنا إذا أردت

                // أ. إنشاء بند الإرجاع
                $returnItem = $salesReturn->items()->create([
                    'sales_invoice_item_id' => $originalInvoiceItemId,
                    'medicine_id' => $originalItem->medicine_id,
                    'medicine_stock_item_id' => $originalItem->medicine_stock_item_id, // <-- الأهم: نفس دفعة المخزون الأصلية
                    'quantity' => $returnedQuantity,
                    'unit_price' => $originalItem->unit_price, // السعر الأصلي
                    'line_total' => $returnedQuantity * $originalItem->unit_price,
                ]);

                // ب. إعادة الكمية إلى المخزون (زيادة الكمية)
                $stockItemToUpdate = MedicineStockItem::where('id', $originalItem->medicine_stock_item_id)
                    ->lockForUpdate() // قفل متشائم
                    ->firstOrFail(); // التأكد من وجوده

                $stockItemToUpdate->increment('quantity', $returnedQuantity);

                // ج. تحديث المجموع الكلي للإرجاع
                $totalCredit += $returnItem->line_total;
            }

            // 3. تحديث المجموع الكلي في سجل الإرجاع الرئيسي
            $salesReturn->update(['total_credit_amount' => $totalCredit]);

            // --- إنهاء Transaction بنجاح ---
            DB::commit();

            return redirect()->route('sales-returns.show', $salesReturn->id)->with('success', 'تم تسجيل مرتجع المبيعات بنجاح.');

        } catch (\Exception $e) {
            // --- التراجع عن كل شيء في حالة الخطأ ---
            DB::rollBack();
            logger()->error('Sales Return Error: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            return redirect()->back()
                ->withInput()
                ->withErrors(['general' => 'حدث خطأ أثناء تسجيل المرتجع: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SalesReturn $salesReturn)
    {
        $this->authorize('view sales returns');
        $salesReturn->load([
            'original_sales_invoice', 'warehouse', 'customer', 'creator',
            'items.medicine', // بيانات الدواء للبند المرتجع
            'items.medicine_stock_item', // بيانات دفعة المخزون التي تمت الإعادة إليها
            'items.original_sales_invoice_item' // بيانات بند الفاتورة الأصلي (اختياري)
        ]);

        return Inertia::render('SalesReturns/Show', [
            'salesReturn' => $salesReturn,
        ]);
    }

    // التعديل والحذف غير مدعوم حالياً
    public function edit(SalesReturn $salesReturn) { abort(404); }
    public function update(Request $request, SalesReturn $salesReturn) { abort(404); }
    public function destroy(SalesReturn $salesReturn) { abort(403, 'Deleting sales returns is not allowed.'); }


    // --- API Endpoint المقترح لجلب بنود فاتورة للإرجاع ---
    public function getInvoiceItemsForReturnByNumber(string $invoice_number)
    {
        // البحث عن الفاتورة باستخدام رقمها الفريد
        $salesInvoice = SalesInvoice::where('invoice_number', $invoice_number)
            ->with('customer')
            ->first(); // استخدام first() بدلاً من firstOrFail() للتحكم برسالة الخطأ

        // التحقق إذا تم العثور على الفاتورة
        if (!$salesInvoice) {
            return response()->json(['message' => 'لم يتم العثور على فاتورة بهذا الرقم.'], 404);
        }

        // تحميل البنود مع تفاصيل الدواء والمخزون الأصلي
        // وحساب الكمية المرتجعة سابقاً لكل بند
        $items = $salesInvoice->items()->with(['medicine', 'medicineStockItem'])
            ->withSum('salesReturnItems', 'quantity') // حساب مجموع الكميات المرتجعة سابقاً لهذا البند
            ->get()
            ->map(function ($item) {
                // حساب الكمية المتاحة للإرجاع
                $availableToReturn = $item->quantity - ($item->sales_return_items_sum_quantity ?? 0);
                return [
                    'id' => $item->id, // ID بند الفاتورة الأصلي
                    'medicine_name' => $item->medicine->trade_name . ($item->medicine->strength ? " ({$item->medicine->strength})" : ''),
                    'batch_number' => $item->medicineStockItem->batch_number ?? '-',
                    'expiry_date' => $item->medicineStockItem->expiry_date ? $item->medicineStockItem->expiry_date->toDateString() : '-',
                    'original_quantity_sold' => $item->quantity,
                    'previously_returned_quantity' => (int)($item->sales_return_items_sum_quantity ?? 0),
                    'available_to_return' => $availableToReturn > 0 ? $availableToReturn : 0,
                    'unit_price' => $item->unit_price,
                ];
            });

        // إرجاع بيانات العميل والفاتورة والبنود كـ JSON
        return response()->json([
            'invoice' => [
                'id' => $salesInvoice->id,
                'invoice_number' => $salesInvoice->invoice_number,
                'invoice_date' => $salesInvoice->invoice_date->toDateString(),
                'customer_id' => $salesInvoice->customer_id,
                'customer_name' => $salesInvoice->customer?->name, // لاحقاً
                'warehouse_id' => $salesInvoice->warehouse_id,
            ],
            'items' => $items,
        ]);
    }

}