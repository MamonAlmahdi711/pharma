<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineUnit;
use Illuminate\Http\Request;
use Inertia\Inertia; // لا ننسى استيراد Inertia

class MedicineController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view medicines');
        $medicines = Medicine::with(['category', 'unit']) // تحميل العلاقات
        // --- إضافة حساب مجموع المخزون ---
        ->withSum('stockItems', 'quantity')
            // ----------------------------------
            ->latest()
            ->paginate(10);

        // سيتم الآن إضافة حقل افتراضي باسم stock_items_sum_quantity لكل دواء

        return Inertia::render('Medicines/Index', [
            'medicines' => $medicines,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create medicines');
        // --- جلب البيانات للقوائم المنسدلة ---
        $categories = MedicineCategory::orderBy('name')->get(['id', 'name']); // جلب ID والاسم فقط
        $units = MedicineUnit::orderBy('name')->get(['id', 'name']);
        // ----------------------------------

        return Inertia::render('Medicines/Create', [
            // --- تمرير البيانات إلى Vue ---
            'categories' => $categories,
            'units' => $units,
            // -------------------------
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMedicineRequest $request)
    {
        $this->authorize('create medicines');
        // الحصول على البيانات التي تم التحقق منها فقط
        $validatedData = $request->validated();

        Medicine::create($validatedData);

        return redirect()->route('medicines.index')->with('success', 'تمت إضافة الدواء بنجاح.');
    }
    /**
     * Display the specified resource.
     */
    public function show(Medicine $medicine)
    {
        $this->authorize('view medicines');
        // قد نحتاج لهذه الصفحة لاحقاً لعرض تفاصيل الدواء والمخزون
        $medicine->load(['category', 'unit', 'stockItems.warehouse']); // تحميل كل العلاقات اللازمة
        return Inertia::render('Medicines/Show', [ // اسم مقترح للصفحة
            'medicine' => $medicine
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Medicine $medicine)
    {
        $this->authorize('edit medicines');
        // --- جلب البيانات للقوائم المنسدلة ---
        $categories = MedicineCategory::orderBy('name')->get(['id', 'name']);
        $units = MedicineUnit::orderBy('name')->get(['id', 'name']);
        // ----------------------------------

        return Inertia::render('Medicines/Edit', [
            'medicine' => $medicine, // بيانات الدواء الحالي
            // --- تمرير البيانات الإضافية إلى Vue ---
            'categories' => $categories,
            'units' => $units,
            // -----------------------------------
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMedicineRequest $request, Medicine $medicine) // <-- التغيير هنا
    {
        $this->authorize('edit medicines');
        // التحقق من الصحة يتم الآن تلقائياً بواسطة UpdateMedicineRequest
        $validatedData = $request->validated();

        $medicine->update($validatedData);

        return redirect()->route('medicines.index')->with('success', 'تم تعديل الدواء بنجاح.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Medicine $medicine)
    {
        $this->authorize('delete medicines');
        // يجب إضافة منطق هنا للتحقق مما إذا كان يمكن حذف الدواء
        // مثلاً، هل لديه مخزون حالي؟ هل هو مرتبط بفواتير؟
        // إذا كان هناك مخزون، قد يكون من الأفضل تغيير حالته إلى غير نشط (is_active = false)
        // بدلاً من الحذف الفعلي لتجنب المشاكل في التقارير القديمة.

        // مثال بسيط للحذف الآن:
        try {
            $medicine->delete();
            return redirect()->route('medicines.index')->with('success', 'تم حذف الدواء بنجاح.');
        } catch (\Illuminate\Database\QueryException $e) {
            // التعامل مع خطأ الحذف (قد يكون بسبب قيود المفتاح الأجنبي إذا كان الدواء مستخدماً في مكان آخر)
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف هذا الدواء لأنه مستخدم في سجلات أخرى. يمكنك جعله غير نشط بدلاً من ذلك.']);
        }
    }
}
