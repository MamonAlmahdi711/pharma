<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineStockItem;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon; // لاستخدام التواريخ
use Illuminate\Support\Facades\DB; // قد نحتاجه لحسابات معقدة لاحقاً

class DashboardController extends Controller
{
    /**
     * عرض لوحة التحكم الرئيسية مع الإحصائيات.
     *
     * @param Request $request
     * @return \Inertia\Response
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();
        $endOfMonth = $today->copy()->endOfMonth();
        $startDate30Days = $today->copy()->subDays(29)->startOfDay(); // آخر 30 يوم بما فيهم اليوم

        // --- 1. حساب الإحصائيات السريعة ---
        $lowStockMedicinesCount = Medicine::where('is_active', true)
            ->whereNotNull('low_stock_threshold')->where('low_stock_threshold', '>', 0)
            ->withSum(['stockItems' => fn ($q) => $q->where('quantity', '>', 0)], 'quantity')
            ->get()->filter(fn ($m) => ($m->stock_items_sum_quantity ?? 0) <= $m->low_stock_threshold)->count();

        $nearExpiryMonths = 3;
        $targetExpiryDate = Carbon::now()->addMonths($nearExpiryMonths)->endOfDay();
        // قريب الانتهاء (لا يشمل ما انتهى اليوم أو قبله)
        $nearExpiryCount = MedicineStockItem::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [Carbon::now()->addDay()->startOfDay(), $targetExpiryDate])
            ->count();

        // منتهي الصلاحية (يشمل ما انتهى اليوم)
        $expiredCount = MedicineStockItem::where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', Carbon::now()->endOfDay())
            ->count();

        $salesToday = SalesInvoice::whereDate('invoice_date', $today)->sum('grand_total');

        $stats = [
            'lowStockCount' => $lowStockMedicinesCount,
            'nearExpiryCount' => $nearExpiryCount,
            'expiredCount' => $expiredCount,
            'salesToday' => $salesToday,
        ];

        // --- 2. بيانات رسم مبيعات آخر 30 يوم ---
        $salesTrend = SalesInvoice::query()
            ->whereBetween('invoice_date', [$startDate30Days, $today->copy()->endOfDay()])
            ->selectRaw('DATE(invoice_date) as date, SUM(grand_total) as total')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('total', 'date'); // الحصول على النتائج كـ [date => total]

        // إنشاء مصفوفة لكل الأيام في الفترة للتأكد من عدم وجود فجوات
        $allDates = collect();
        for ($date = $startDate30Days->copy(); $date->lte($today); $date->addDay()) {
            $allDates->put($date->toDateString(), 0);
        }
        // دمج النتائج الفعلية مع كل التواريخ (مع ملء الأيام المفقودة بصفر)
        $salesTrendData = $allDates->merge($salesTrend);

        $salesChartData = [
            'categories' => $salesTrendData->keys()->all(), // التواريخ للمحور السيني
            'series' => [
                ['name' => 'المبيعات', 'data' => $salesTrendData->values()->all()] // قيم المبيعات للمحور الصادي
            ],
        ];


        // --- 3. بيانات أفضل 5 أدوية مبيعاً (الشهر الحالي) ---
        $topMedicines = DB::table('sales_invoice_items as sii')
            ->join('medicines as m', 'sii.medicine_id', '=', 'm.id')
            ->join('sales_invoices as si', 'sii.sales_invoice_id', '=', 'si.id')
            ->whereBetween('si.invoice_date', [$startOfMonth, $endOfMonth])
            ->selectRaw('m.trade_name, SUM(sii.line_total) as total_sold_value')
            ->groupBy('m.trade_name')
            ->orderBy('total_sold_value', 'desc')
            ->limit(5)
            ->pluck('total_sold_value', 'trade_name'); // [name => value]

        $topMedicinesData = [
            'labels' => $topMedicines->keys()->all(),
            'series' => $topMedicines->values()->all(),
        ];

        // --- 4. بيانات حالة المخزون ---
        $totalActiveStockItems = MedicineStockItem::where('quantity', '>', 0)->count();
        // الـ nearExpiryCount و expiredCount تم حسابها سابقاً
        $goodStockCount = $totalActiveStockItems - $nearExpiryCount - $expiredCount;
        // تأكد أن العدد ليس سالباً (حالة نادرة جداً)
        $goodStockCount = max(0, $goodStockCount);

        $stockStatusData = [
            'series' => [$goodStockCount, $nearExpiryCount, $expiredCount],
            'labels' => ['جيد', 'قريب الانتهاء', 'منتهي الصلاحية'],
        ];


        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'salesChartData' => $salesChartData,         // <-- بيانات الرسم الأول
            'topMedicinesData' => $topMedicinesData,     // <-- بيانات الرسم الثاني
            'stockStatusData' => $stockStatusData,      // <-- بيانات الرسم الثالث
        ]);
    }
}