<?php

namespace App\Http\Controllers;

// استيراد النماذج و FormRequest
use App\Models\StockEntry;
use App\Models\StockEntryItem;
use App\Models\MedicineStockItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Medicine;
use App\Http\Requests\StoreStockEntryRequest; // <-- استخدام Form Request
// use App\Http\Requests\UpdateStockEntryRequest; // ليس لدينا تعديل الآن
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // للوصول للمستخدم الحالي
use Illuminate\Support\Facades\DB; // لاستخدام Transactions
use Inertia\Inertia;

class StockEntryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view stock entries');
        $stockEntries = StockEntry::with(['supplier', 'warehouse', 'creator']) // تحميل العلاقات
        ->withCount('items') // <-- إضافة عدد البنود بكفاءة
        ->latest() // الترتيب حسب تاريخ الإدخال الأحدث
        ->paginate(15);

        // سيتم الآن إضافة حقل افتراضي باسم items_count لكل إدخال

        return Inertia::render('StockEntries/Index', [
            'stockEntries' => $stockEntries,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create stock entry');
        // جلب البيانات للقوائم المنسدلة
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        // جلب الأدوية - قد تحتاج لطريقة أفضل إذا كانت القائمة كبيرة جداً (مثل البحث)
        $medicines = Medicine::where('is_active', true)->orderBy('trade_name')->get(['id', 'trade_name', 'strength']); // جلب التركيز أيضاً للتمييز

        return Inertia::render('StockEntries/Create', [
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'medicines' => $medicines,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStockEntryRequest $request)
    {
        $this->authorize('create stock entry');
        $validatedData = $request->validated();

        // --- بداية Transaction ---
        // هذا يضمن أنه إذا فشلت أي خطوة، يتم التراجع عن كل الخطوات
        try {
            DB::beginTransaction();

            // 1. إنشاء سجل إدخال المخزون الرئيسي
            $stockEntry = StockEntry::create([
                'supplier_id' => $validatedData['supplier_id'],
                'warehouse_id' => $validatedData['warehouse_id'],
                'entry_date' => $validatedData['entry_date'],
                'reference' => $validatedData['reference'],
                'notes' => $validatedData['notes'],
                'created_by' => Auth::id(), // المستخدم الحالي
            ]);

            // 2. المرور على كل بند دواء وإضافته
            foreach ($validatedData['items'] as $itemData) {
                // أ. إنشاء سجل بند الإدخال (للتتبع)
                $stockEntry->items()->create([
                    'medicine_id' => $itemData['medicine_id'],
                    'batch_number' => $itemData['batch_number'],
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $itemData['quantity'],
                    'cost_price' => $itemData['cost_price'],
                    'selling_price' => $itemData['selling_price'],
                ]);

                // ب. تحديث أو إنشاء سجل المخزون الفعلي (MedicineStockItem)
                // البحث عن سجل بنفس الدواء، المخزن، التشغيلة، وتاريخ الانتهاء
                $stockItem = MedicineStockItem::firstOrNew([
                    'medicine_id' => $itemData['medicine_id'],
                    'warehouse_id' => $validatedData['warehouse_id'], // نفس مخزن الإدخال
                    'batch_number' => $itemData['batch_number'],
                    // التعامل مع تاريخ الانتهاء NULL بشكل صحيح
                    // لا يمكن استخدام firstOrNew مباشرة مع NULL expiry_date بنفس الطريقة في كل قواعد البيانات
                    // الطريقة ألأضمن هي فصل البحث
                ]);

                // تحسين البحث ليشمل تاريخ الانتهاء NULL
                $query = MedicineStockItem::where('medicine_id', $itemData['medicine_id'])
                    ->where('warehouse_id', $validatedData['warehouse_id'])
                    ->where('batch_number', $itemData['batch_number']);

                if (is_null($itemData['expiry_date'])) {
                    $query->whereNull('expiry_date');
                } else {
                    $query->where('expiry_date', $itemData['expiry_date']);
                }
                $stockItem = $query->first();

                if ($stockItem) {
                    // إذا وجد سجل: زيادة الكمية (ويمكن تحديث الأسعار إذا أردت)
                    $stockItem->quantity += $itemData['quantity'];
                    // تحديث اختياري للأسعار (مثلاً لآخر سعر شراء/بيع)
                    $stockItem->cost_price = $itemData['cost_price'] ?? $stockItem->cost_price; // استخدام السعر الجديد إن وجد
                    $stockItem->selling_price = $itemData['selling_price']; // تحديث سعر البيع
                } else {
                    // إذا لم يوجد سجل: إنشاء سجل جديد
                    $stockItem = new MedicineStockItem();
                    $stockItem->fill([
                        'medicine_id' => $itemData['medicine_id'],
                        'warehouse_id' => $validatedData['warehouse_id'],
                        'batch_number' => $itemData['batch_number'],
                        'expiry_date' => $itemData['expiry_date'],
                        'quantity' => $itemData['quantity'],
                        'cost_price' => $itemData['cost_price'],
                        'selling_price' => $itemData['selling_price'],
                    ]);
                }
                $stockItem->save(); // حفظ السجل (سواء كان جديداً أو تم تحديثه)
            }

            // --- إنهاء Transaction بنجاح ---
            DB::commit();

            return redirect()->route('stock-entries.index')->with('success', 'تمت إضافة إدخال المخزون بنجاح.');

        } catch (\Exception $e) {
            // --- التراجع عن كل شيء في حالة حدوث خطأ ---
            DB::rollBack();
            // تسجيل الخطأ للمطورين
            logger()->error('Stock Entry Error: ' . $e->getMessage());
            // إرجاع المستخدم مع رسالة خطأ عامة
            return redirect()->back()
                ->withInput() // إعادة البيانات المدخلة للفورم
                ->withErrors(['general' => 'حدث خطأ غير متوقع أثناء حفظ إدخال المخزون. يرجى المحاولة مرة أخرى.']);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(StockEntry $stockEntry)
    {
        $this->authorize('view stock entries');
        // تحميل البنود مع بيانات الدواء المرتبط بها
        $stockEntry->load(['supplier', 'warehouse', 'creator', 'items.medicine']);
        return Inertia::render('StockEntries/Show', [
            'stockEntry' => $stockEntry,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     * (التعديل غير مدعوم حالياً - قد يكون معقداً بسبب تحديث المخزون)
     */
    public function edit(StockEntry $stockEntry)
    {
        abort(404); // أو توجيه لصفحة العرض
    }

    /**
     * Update the specified resource in storage.
     * (التعديل غير مدعوم حالياً)
     */
    public function update(Request $request, StockEntry $stockEntry) // لا نستخدم FormRequest هنا الآن
    {
        abort(404);
    }

    /**
     * Remove the specified resource from storage.
     * (الحذف قد يكون معقداً ويتطلب التراجع عن تحديثات المخزون - يفضل عدم السماح به مبدئياً)
     */
    public function destroy(StockEntry $stockEntry)
    {
        // يمكنك إضافة منطق للحذف الناعم (Soft Delete) للسجل الرئيسي إذا أردت
//        return redirect()->route('stock-entries.index')->withErrors(['general' => 'حذف إدخالات المخزون غير مسموح به حالياً.']);
         abort(403, 'Deleting stock entries is not allowed.');
    }
}