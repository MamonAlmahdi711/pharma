<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Http\Requests\StoreSupplierRequest; // <-- استخدام Form Request
use App\Http\Requests\UpdateSupplierRequest; // <-- استخدام Form Request
use Illuminate\Http\Request; // مطلوب لـ destroy
use Inertia\Inertia;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view suppliers');
        $suppliers = Supplier::latest()->paginate(15); // زيادة عدد العناصر في الصفحة
        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create suppliers');
        return Inertia::render('Suppliers/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSupplierRequest $request)
    {
        $this->authorize('create suppliers');
        Supplier::create($request->validated());
        return redirect()->route('suppliers.index')->with('success', 'تمت إضافة المورد بنجاح.');
    }

    /**
     * Display the specified resource.
     * (قد لا نحتاجها الآن، يمكن عرض التفاصيل في Edit أو Index)
     */
    public function show(Supplier $supplier)
    {
        $this->authorize('view suppliers');
        // return Inertia::render('Suppliers/Show', ['supplier' => $supplier]);
        return redirect()->route('suppliers.edit', $supplier); // أو التوجيه لصفحة التعديل مباشرة
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier)
    {
        $this->authorize('edit suppliers');
        return Inertia::render('Suppliers/Edit', [
            'supplier' => $supplier,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier)
    {
        $this->authorize('edit suppliers');
        $supplier->update($request->validated());
        return redirect()->route('suppliers.index')->with('success', 'تم تعديل المورد بنجاح.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier)
    {
        $this->authorize('delete suppliers');
        // تنبيه: قبل الحذف، تحقق مما إذا كان المورد مرتبطاً بسجلات أخرى (مثل فواتير الشراء)
        // إذا كان مرتبطاً، قد يكون من الأفضل تغيير حالته إلى غير نشط بدلاً من الحذف.
        try {
            $supplier->delete();
            return redirect()->route('suppliers.index')->with('success', 'تم حذف المورد بنجاح.');
        } catch (\Illuminate\Database\QueryException $e) {
            // التعامل مع خطأ الحذف (قد يكون بسبب قيود المفتاح الأجنبي)
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف هذا المورد لأنه مرتبط بسجلات أخرى (مثل فواتير الشراء). يمكنك جعله غير نشط بدلاً من ذلك.']);
        }
    }
}