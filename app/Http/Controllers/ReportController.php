<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineStockItem; // <-- نموذج المخزون
use App\Models\SalesInvoiceItem;
use App\Models\SalesReturnItem;
use App\Models\StockEntryItem;
use App\Models\Warehouse;       // <-- نموذج المخازن (للفلتر)
use Carbon\Carbon;
use Illuminate\Http\Request;     // <-- لاستقبال الفلاتر
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * عرض تقرير المخزون الحالي.
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function currentStock(Request $request)
    {
        $this->authorize('view inventory reports');

        // جلب الفلاتر من الطلب
        $filters = $request->only(['warehouse_id']);

        // الاستعلام الأساسي عن بنود المخزون
        $stockItemsQuery = MedicineStockItem::query()
            ->where('quantity', '>', 0) // جلب البنود ذات الكمية الأكبر من صفر فقط
            ->with([ // تحميل العلاقات اللازمة بكفاءة
                'warehouse', // المخزن
                'medicine' => function ($query) {
                    $query->with(['unit', 'category']); // تحميل الوحدة والتصنيف للدواء
                }
            ]);

        // تطبيق الفلاتر
        if (!empty($filters['warehouse_id'])) {
            $stockItemsQuery->where('warehouse_id', $filters['warehouse_id']);
        }

        // ترتيب النتائج (اختياري)
        // يمكنك الترتيب حسب اسم الدواء ثم تاريخ الانتهاء مثلاً
        $stockItemsQuery->orderBy(
            \App\Models\Medicine::select('trade_name')
                ->whereColumn('medicines.id', 'medicine_stock_items.medicine_id')
                ->orderBy('trade_name')
                ->limit(1)
        )->orderBy('expiry_date', 'asc');


        // جلب البيانات
        $stockItems = $stockItemsQuery->get(); // استخدام get() للحصول على كل النتائج للتقرير الحالي

        // حساب المجاميع الإجمالية (اختياري، يمكن حسابه في الواجهة أيضاً)
        $totalCostValue = $stockItems->sum(function ($item) {
            return $item->quantity * ($item->cost_price ?? 0);
        });
        $totalSellingValue = $stockItems->sum(function ($item) {
            return $item->quantity * $item->selling_price; // افترض أن سعر البيع موجود دائماً
        });

        // جلب قائمة المخازن لاستخدامها في الفلتر بالواجهة
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // إرجاع العرض مع البيانات والفلاتر المستخدمة
        return Inertia::render('Reports/Inventory/CurrentStock', [
            'stockItems' => $stockItems,
            'warehouses' => $warehouses, // لملء قائمة الفلتر
            'filters' => $filters,         // لإظهار الفلاتر الحالية المستخدمة
            'summary' => [                // تمرير المجاميع الإجمالية
                'totalCostValue' => $totalCostValue,
                'totalSellingValue' => $totalSellingValue,
            ],
        ]);
    }

    /**
     * عرض تقرير الأدوية قريبة الانتهاء.
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function nearExpiryStock(Request $request)
    {
        $this->authorize('view inventory reports');

        // القيم الافتراضية للفلاتر
        $defaultMonths = 3; // الافتراضي: عرض الأدوية التي تنتهي خلال 3 أشهر
        $today = Carbon::now()->startOfDay(); // تاريخ اليوم (بداية اليوم)

        // جلب الفلاتر وتحديد القيم الافتراضية
        $filters = [
            'warehouse_id' => $request->input('warehouse_id'),
            // التأكد من أن قيمة الشهور رقم صحيح موجب، وإلا استخدم الافتراضي
            'months' => filter_var($request->input('months', $defaultMonths), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: $defaultMonths,
        ];

        // حساب تاريخ الانتهاء المستهدف
        $targetExpiryDate = Carbon::now()->addMonths($filters['months'])->endOfDay();

        // الاستعلام الأساسي
        $nearExpiryQuery = MedicineStockItem::query()
            ->where('quantity', '>', 0) // الكمية أكبر من صفر
            ->whereNotNull('expiry_date') // تاريخ الانتهاء غير فارغ
            // تاريخ الانتهاء يقع بين اليوم والتاريخ المستهدف
            ->whereBetween('expiry_date', [$today, $targetExpiryDate])
            ->with([ // تحميل العلاقات
                'warehouse',
                'medicine' => function ($query) {
                    $query->select('id', 'trade_name', 'strength', 'unit_id') // اختر الأعمدة اللازمة فقط
                    ->with(['unit:id,name']); // تحميل الوحدة للدواء
                }
            ]);

        // تطبيق فلتر المخزن
        if (!empty($filters['warehouse_id'])) {
            $nearExpiryQuery->where('warehouse_id', $filters['warehouse_id']);
        }

        // ترتيب النتائج حسب تاريخ الانتهاء الأقرب أولاً
        $nearExpiryItems = $nearExpiryQuery->orderBy('expiry_date', 'asc')->get();

        // جلب المخازن للفلتر
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // إرجاع العرض مع البيانات والفلاتر
        return Inertia::render('Reports/Inventory/NearExpiryStock', [
            'nearExpiryItems' => $nearExpiryItems,
            'warehouses' => $warehouses,
            'filters' => $filters, // تمرير الفلاتر المستخدمة (بما في ذلك الشهور)
        ]);
    }

    /**
     * عرض تقرير الأدوية منتهية الصلاحية.
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function expiredStock(Request $request)
    {
        $this->authorize('view inventory reports');

        // تاريخ اليوم (نهاية اليوم ليشمل ما ينتهي اليوم)
        // بناءً على الوقت الحالي: 2025-04-11
        $today = Carbon::now()->endOfDay();

        // جلب الفلاتر
        $filters = $request->only(['warehouse_id']);

        // الاستعلام الأساسي
        $expiredQuery = MedicineStockItem::query()
            ->where('quantity', '>', 0) // الكمية أكبر من صفر
            ->whereNotNull('expiry_date') // تاريخ الانتهاء غير فارغ
            ->where('expiry_date', '<=', $today) // تاريخ الانتهاء قبل أو يساوي تاريخ اليوم
            ->with([ // تحميل العلاقات
                'warehouse',
                'medicine' => function ($query) {
                    $query->select('id', 'trade_name', 'strength', 'unit_id')
                        ->with(['unit:id,name']);
                }
            ]);

        // تطبيق فلتر المخزن
        if (!empty($filters['warehouse_id'])) {
            $expiredQuery->where('warehouse_id', $filters['warehouse_id']);
        }

        // ترتيب النتائج حسب تاريخ الانتهاء الأقدم أولاً
        $expiredItems = $expiredQuery->orderBy('expiry_date', 'asc')->get();

        // جلب المخازن للفلتر
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // إرجاع العرض مع البيانات والفلاتر
        return Inertia::render('Reports/Inventory/ExpiredStock', [
            'expiredItems' => $expiredItems,
            'warehouses' => $warehouses,
            'filters' => $filters,
        ]);
    }

    /**
     * عرض تقرير الأدوية منخفضة المخزون (التي وصلت حد الطلب أو أقل).
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function lowStock(Request $request)
    {
        $this->authorize('view inventory reports');

        // جلب الفلاتر من الطلب
        $filters = $request->only(['category_id']); // يمكنك إضافة فلاتر أخرى هنا

        // الاستعلام الأساسي عن الأدوية
        $medicinesQuery = Medicine::query()
            ->where('is_active', true)
            ->whereNotNull('low_stock_threshold')
            ->where('low_stock_threshold', '>', 0)
            ->with(['unit:id,name', 'category:id,name']) // تحميل العلاقات اللازمة فقط
            // حساب مجموع المخزون الحالي (كمية > 0)
            ->withSum(['stockItems' => fn ($query) => $query->where('quantity', '>', 0)], 'quantity');

        // تطبيق فلتر التصنيف (إذا تم تحديده)
        if (!empty($filters['category_id'])) {
            $medicinesQuery->where('category_id', $filters['category_id']);
        }

        // --- تطبيق فلتر المخزون المنخفض على مستوى قاعدة البيانات ---
        // نستخدم havingRaw لمقارنة المجموع المحسوب (stock_items_sum_quantity) مع حد الطلب
        // COALESCE تعالج حالة عدم وجود أي بند مخزون (يكون المجموع null)، فتعتبره صفر
        $medicinesQuery->havingRaw('COALESCE(stock_items_sum_quantity, 0) <= low_stock_threshold');

        // تطبيق Pagination
        $lowStockMedicines = $medicinesQuery->orderBy('trade_name') // ترتيب حسب اسم الدواء
        ->paginate(20) // عرض 20 نتيجة في الصفحة
        ->withQueryString(); // للحفاظ على الفلاتر عند التنقل بين الصفحات

        // جلب التصنيفات للفلتر
        $categories = MedicineCategory::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Reports/Inventory/LowStock', [
            'lowStockMedicines' => $lowStockMedicines, // <-- تمرير كائن الـ Pagination
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    /**
     * عرض تقرير حركة صنف (Stock Ledger).
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function stockLedger(Request $request)
    {
        $this->authorize('view inventory reports');
        // --- جلب الفلاتر المحتملة أولاً ---
        $medicineId = $request->input('medicine_id');
        $startDateStr = $request->input('start_date');
        $endDateStr = $request->input('end_date');
        $warehouseId = $request->input('warehouse_id');

        $reportData = null; // نهيئ بيانات التقرير بـ null مبدئياً
        // نحافظ على الفلاتر الحالية لتمريرها للواجهة للحفاظ على حالة الفورم
        $filters = $request->only(['medicine_id', 'start_date', 'end_date', 'warehouse_id']);

        // --- التحقق من الصحة وجلب البيانات فقط إذا كانت الفلاتر المطلوبة موجودة ---
        if ($medicineId && $startDateStr && $endDateStr) {
            // الآن نقوم بالتحقق من الفلاتر المرسلة
            $validatedFilters = $request->validate([
                'medicine_id' => 'required|integer|exists:medicines,id',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            ]);

            // إعادة تعيين المتغيرات بالقيم المتحقق منها (للتأكيد)
            $medicineId = $validatedFilters['medicine_id'];
            $startDate = Carbon::parse($validatedFilters['start_date'])->startOfDay();
            $endDate = Carbon::parse($validatedFilters['end_date'])->endOfDay();
            $warehouseId = $validatedFilters['warehouse_id'] ?? null;

            // --- بداية: منطق حساب الرصيد وجلب الحركات (نفس الكود السابق) ---
            try {
                // 1. حساب الرصيد الافتتاحي
                $qtyInBefore = StockEntryItem::where('medicine_id', $medicineId)
                    ->whereHas('stockEntry', function ($q) use ($startDate, $warehouseId) {
                        $q->where('entry_date', '<', $startDate)
                            ->when($warehouseId, fn($q2) => $q2->where('warehouse_id', $warehouseId));
                    })->sum('quantity');
                // ... (بقية حسابات الرصيد الافتتاحي لـ Returns و Sales)
                $qtyReturnedBefore = SalesReturnItem::where('medicine_id', $medicineId) /* ... */ ->sum('quantity');
                $qtySoldBefore = SalesInvoiceItem::where('medicine_id', $medicineId) /* ... */ ->sum('quantity');
                $openingBalance = ($qtyInBefore + $qtyReturnedBefore) - $qtySoldBefore;


                // --- 2. جلب الحركات خلال الفترة المحددة ---

                $stockEntriesQuery = DB::table('stock_entry_items as sei')
                    ->join('stock_entries as se', 'sei.stock_entry_id', '=', 'se.id')
                    ->where('sei.medicine_id', $medicineId)
                    ->whereBetween('se.entry_date', [$startDate, $endDate])
                    ->when($warehouseId, fn($q) => $q->where('se.warehouse_id', $warehouseId))
                    ->select(
                        'se.entry_date as transaction_date',
                        DB::raw("'إدخال مخزون' as type"), // استخدام اسم بسيط بدون مسافات قد يكون أفضل
                        'se.reference as reference_number',
                        'sei.quantity as quantity_in',
                        DB::raw("0 as quantity_out"),
                        'sei.created_at' // استخدام created_at من جدول البنود
                    );

                $salesQuery = DB::table('sales_invoice_items as sii')
                    ->join('sales_invoices as si', 'sii.sales_invoice_id', '=', 'si.id')
                    ->where('sii.medicine_id', $medicineId)
                    ->whereBetween('si.invoice_date', [$startDate, $endDate])
                    ->when($warehouseId, fn($q) => $q->where('si.warehouse_id', $warehouseId))
                    ->select(
                        'si.invoice_date as transaction_date',
                        DB::raw("'مبيعات' as type"),
                        'si.invoice_number as reference_number',
                        DB::raw("0 as quantity_in"),
                        'sii.quantity as quantity_out',
                        'sii.created_at' // استخدام created_at من جدول البنود
                    );

                $returnsQuery = DB::table('sales_return_items as sri')
                    ->join('sales_returns as sr', 'sri.sales_return_id', '=', 'sr.id')
                    ->where('sri.medicine_id', $medicineId)
                    ->whereBetween('sr.return_date', [$startDate, $endDate])
                    ->when($warehouseId, fn($q) => $q->where('sr.warehouse_id', $warehouseId))
                    ->select(
                        'sr.return_date as transaction_date',
                        DB::raw("'مرتجع مبيعات' as type"),
                        'sr.return_number as reference_number',
                        'sri.quantity as quantity_in',
                        DB::raw("0 as quantity_out"),
                        'sri.created_at' // استخدام created_at من جدول البنود
                    );

// دمج الاستعلامات
// نبدأ بأحد الاستعلامات ثم ندمج البقية معه
                $transactionsQuery = $stockEntriesQuery // ابدأ بهذا مثلاً
                ->unionAll($salesQuery)
                    ->unionAll($returnsQuery)
                    ->orderBy('transaction_date')
                    ->orderBy('created_at'); // الفرز النهائي

                $transactions = $transactionsQuery->get();

                // 3. حساب الرصيد المرحل والختامي
                $runningBalance = $openingBalance;
                $processedTransactions = [];
                foreach ($transactions as $transaction) {
                    $runningBalance += $transaction->quantity_in;
                    $runningBalance -= $transaction->quantity_out;
                    $processedTransactions[] = (object)[
                        'transaction_date' => Carbon::parse($transaction->transaction_date)->toDateString(),
                        'type' => $transaction->type,
                        'reference_number' => $transaction->reference_number ?? '-',
                        'quantity_in' => $transaction->quantity_in,
                        'quantity_out' => $transaction->quantity_out,
                        'balance' => $runningBalance,
                    ];
                }
                $closingBalance = $runningBalance;

                // 4. تجهيز بيانات التقرير النهائية
                $reportData = [
                    'openingBalance' => $openingBalance,
                    'transactions' => $processedTransactions,
                    'closingBalance' => $closingBalance,
                ];

            } catch (\Exception $e) {
                // في حالة حدوث خطأ أثناء جلب البيانات
                Log::error("Stock Ledger Calculation Error: " . $e->getMessage());
                // يمكنك تمرير رسالة خطأ للواجهة إذا أردت
                // return redirect()->back()->withErrors(['general' => 'حدث خطأ أثناء توليد التقرير.']);
                $reportData = ['error' => 'حدث خطأ أثناء توليد بيانات التقرير.']; // تمرير الخطأ كجزء من البيانات
            }
            // --- نهاية: منطق حساب الرصيد وجلب الحركات ---

        } // نهاية التحقق من وجود الفلاتر

        // --- جلب البيانات اللازمة للفلاتر دائماً ---
        $selectedMedicine = $medicineId ? Medicine::find($medicineId) : null;
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        // ملاحظة: جلب كل الأدوية هنا قد يكون بطيئاً جداً للقوائم الكبيرة.
        $medicines = Medicine::where('is_active', true)->orderBy('trade_name')->select('id', 'trade_name', 'strength')->get();


        return Inertia::render('Reports/Inventory/StockLedger', [
            'reportData' => $reportData, // سيكون null أو يحتوي على خطأ عند التحميل الأولي
            'medicines' => $medicines,
            'warehouses' => $warehouses,
            'selectedMedicine' => $selectedMedicine,
            'filters' => $filters, // تمرير الفلاتر الحالية دائماً للحفاظ على حالة الفورم
        ]);
    }

    /**
     * عرض تقرير ملخص المبيعات مجمعاً حسب الدواء.
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function salesSummaryByMedicine(Request $request)
    {
        $this->authorize('view sales reports');
        // القيم الافتراضية للتواريخ (الشهر الحالي)
        $today = Carbon::now();
        $defaultStartDate = $today->copy()->startOfMonth()->toDateString();
        $defaultEndDate = $today->copy()->endOfMonth()->toDateString();

        // التحقق من صحة الفلاتر وتحديد القيم الافتراضية
        $validatedFilters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id,is_active,true',
            'category_id' => 'nullable|integer|exists:medicine_categories,id',
        ]);

        $filters = [
            'start_date' => $validatedFilters['start_date'] ?? $defaultStartDate,
            'end_date' => $validatedFilters['end_date'] ?? $defaultEndDate,
            'warehouse_id' => $validatedFilters['warehouse_id'] ?? null,
            'category_id' => $validatedFilters['category_id'] ?? null,
        ];

        $startDate = Carbon::parse($filters['start_date'])->startOfDay();
        $endDate = Carbon::parse($filters['end_date'])->endOfDay();

        // --- بناء الاستعلام لتجميع المبيعات حسب الدواء ---
        $salesSummaryQuery = DB::table('sales_invoice_items as sii')
            ->join('medicines as m', 'sii.medicine_id', '=', 'm.id')
            ->join('sales_invoices as si', 'sii.sales_invoice_id', '=', 'si.id')
            // الانضمام لجلب اسم الوحدة والتصنيف (اختياري ولكن مفيد للعرض)
            ->leftJoin('medicine_units as mu', 'm.unit_id', '=', 'mu.id')
            ->leftJoin('medicine_categories as mc', 'm.category_id', '=', 'mc.id')
            // الفلترة بناءً على تاريخ الفاتورة
            ->whereBetween('si.invoice_date', [$startDate, $endDate])
            // تطبيق الفلاتر الاختيارية
            ->when($filters['warehouse_id'], function ($query, $warehouseId) {
                return $query->where('si.warehouse_id', $warehouseId);
            })
            ->when($filters['category_id'], function ($query, $categoryId) {
                return $query->where('m.category_id', $categoryId);
            })
            // تحديد الأعمدة المطلوبة والتجميع
            ->select(
                'm.id as medicine_id',
                'm.trade_name',
                'm.strength',
                'mu.name as unit_name',
                'mc.name as category_name',
                DB::raw('SUM(sii.quantity) as total_quantity_sold'), // مجموع الكمية المباعة
                DB::raw('SUM(sii.line_total) as total_sales_amount') // مجموع قيمة المبيعات لهذا الدواء
            // يمكنك إضافة SUM لتكاليف البنود هنا لاحقاً لحساب الربح
            )
            ->groupBy('m.id', 'm.trade_name', 'm.strength', 'mu.name', 'mc.name') // التجميع حسب تفاصيل الدواء
            ->orderBy('total_sales_amount', 'desc'); // ترتيب حسب الأعلى مبيعاً مثلاً

        // تطبيق Pagination
        $salesSummary = $salesSummaryQuery->paginate(25)->withQueryString();

        // جلب بيانات الفلاتر
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $categories = MedicineCategory::orderBy('name')->get(['id', 'name']);

        // حساب إجمالي المبيعات الكلي المعروض في الصفحة الحالية (اختياري)
        // $grandTotalSales = $salesSummary->sum('total_sales_amount');
        // ملاحظة: لحساب الإجمالي الكلي لكل النتائج (ليس فقط الصفحة الحالية)،
        // ستحتاج لتشغيل استعلام إضافي بدون pagination أو تجميع في الواجهة.

        return Inertia::render('Reports/Sales/SummaryByMedicine', [
            'salesSummary' => $salesSummary, // <-- تمرير كائن Pagination
            'warehouses' => $warehouses,
            'categories' => $categories,
            'filters' => $filters,
            // 'grandTotalSales' => $grandTotalSales // يمكنك تمريره إذا حسبته
        ]);
    }

}