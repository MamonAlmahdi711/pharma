<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Http\Requests\StoreWarehouseRequest;
use App\Http\Requests\UpdateWarehouseRequest;
use Illuminate\Http\Request; // <-- ستبقى مطلوبة لـ destroy حالياً
use Inertia\Inertia;
use Illuminate\Support\Facades\Log; // لتسجيل التحذيرات

class WarehouseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('view warehouses');
        $warehouses = Warehouse::latest()->paginate(10);
        return Inertia::render('Warehouses/Index', [
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create warehouses');
        return Inertia::render('Warehouses/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWarehouseRequest $request)
    {
        $this->authorize('create warehouses');
        Warehouse::create($request->validated());
        return redirect()->route('warehouses.index')->with('success', 'تمت إضافة المخزن بنجاح.');
    }

    /**
     * Display the specified resource. (Redirect to edit)
     */
    public function show(Warehouse $warehouse)
    {
        $this->authorize('view warehouses');
        return redirect()->route('warehouses.edit', $warehouse);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Warehouse $warehouse)
    {
        $this->authorize('edit warehouses');
        return Inertia::render('Warehouses/Edit', [
            'warehouse' => $warehouse,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse)
    {
        $this->authorize('edit warehouses');
        // --- التحقق قبل التعطيل ---
        // إذا كان يتم محاولة تعطيل المخزن وكان يحتوي على مخزون، قد نرغب في منع ذلك
        // أو السماح به مع تحذير. حالياً سنسمح به.
        // if (!$request->boolean('is_active') && $warehouse->stockItems()->exists()) {
        //     // يمكنك إضافة تحذير هنا أو منع التعطيل
        //     Log::warning("Attempting to deactivate warehouse ID {$warehouse->id} which has stock items.");
        // }

        $warehouse->update($request->validated());
        return redirect()->route('warehouses.index')->with('success', 'تم تعديل المخزن بنجاح.');
    }

    /**
     * Remove the specified resource from storage.
     * --- لن نسمح بالحذف إذا كان المخزن مرتبطاً ببنود مخزون ---
     */
    public function destroy(Warehouse $warehouse)
    {
        $this->authorize('view warehouses');
        // التحقق من وجود بنود مخزون مرتبطة بهذا المخزن
        // نفترض وجود علاقة stockItems في نموذج Warehouse
        // يجب التأكد من تعريفها: public function stockItems() { return $this->hasMany(MedicineStockItem::class); }
        if ($warehouse->stockItems()->exists()) {
            Log::warning("Attempted to delete Warehouse ID: {$warehouse->id} which has associated stock items.");
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف هذا المخزن لأنه يحتوي على بنود مخزون مرتبطة به. يرجى جعله غير نشط بدلاً من ذلك.']);
        }

        // إذا لم يكن هناك بنود مخزون، يمكن الحذف (لكننا لن نعرض الزر في الواجهة حالياً)
        try {
            $warehouse->delete();
            Log::info("Warehouse ID: {$warehouse->id} deleted successfully (had no stock items).");
            return redirect()->route('warehouses.index')->with('success', 'تم حذف المخزن بنجاح.');
        } catch (\Exception $e) {
            Log::error("Error deleting warehouse ID: {$warehouse->id}. Error: " . $e->getMessage());
            return redirect()->back()->withErrors(['general' => 'حدث خطأ أثناء محاولة حذف المخزن.']);
        }
    }
}