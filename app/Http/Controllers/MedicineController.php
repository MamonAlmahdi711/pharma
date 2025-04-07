<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use Illuminate\Http\Request;
use Inertia\Inertia; // لا ننسى استيراد Inertia

class MedicineController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // هنا سنكتب كود جلب الأدوية وعرضها لاحقاً
        // مثال مبدئي:
        $medicines = Medicine::latest()->paginate(10); // جلب آخر الأدوية مع تقسيم الصفحات
        return Inertia::render('Medicines/Index', [
            'medicines' => $medicines,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // سيعرض الفورم الخاص بإنشاء دواء جديد
        return Inertia::render('Medicines/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // هنا سنكتب كود التحقق من البيانات وحفظ الدواء الجديد
        $validatedData = $request->validate([
            'trade_name' => 'required|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'requires_prescription' => 'required|boolean',
        ], [
            'trade_name.required' => 'يرجى ادخال الاسم التجاري للدواء.',
        ]);

        Medicine::create($validatedData);

        return redirect()->route('medicines.index')->with('success', 'تمت إضافة الدواء بنجاح.'); // إعادة التوجيه لصفحة القائمة مع رسالة نجاح
    }

    /**
     * Display the specified resource.
     * (قد لا نحتاج صفحة عرض منفصلة لكل دواء في البداية)
     */
    public function show(Medicine $medicine)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Medicine $medicine)
    {
        // سيعرض الفورم الخاص بتعديل بيانات الدواء
        return Inertia::render('Medicines/Edit', [
            'medicine' => $medicine // نمرر بيانات الدواء الحالي للفورم
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Medicine $medicine)
    {
        // هنا سنكتب كود التحقق من البيانات وتحديث الدواء الحالي
        $validatedData = $request->validate([
            'trade_name' => 'required|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'requires_prescription' => 'required|boolean',
        ]);

        $medicine->update($validatedData);

        return redirect()->route('medicines.index')->with('success', 'تم تعديل الدواء بنجاح.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Medicine $medicine)
    {
        // هنا سنكتب كود حذف الدواء
        $medicine->delete();
        return redirect()->route('medicines.index')->with('success', 'تم حذف الدواء بنجاح.');
    }
}
