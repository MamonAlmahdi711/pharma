<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use Illuminate\Http\Request; // لـ destroy
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth; // لمن أنشأ العميل
use Illuminate\Support\Facades\Log; // لتسجيل التحذيرات

class CustomerController extends Controller
{
    public function index()
    {
        // يمكنك إضافة بحث هنا لاحقاً
        $customers = Customer::latest()->paginate(15);
        return Inertia::render('Customers/Index', [
            'customers' => $customers,
        ]);
    }

    public function create()
    {
        return Inertia::render('Customers/Create');
    }

    public function store(StoreCustomerRequest $request)
    {
        $validatedData = $request->validated();
        $validatedData['created_by'] = Auth::id(); // إضافة من أنشأ العميل
        Customer::create($validatedData);
        return redirect()->route('customers.index')->with('success', 'تمت إضافة العميل بنجاح.');
    }

    public function show(Customer $customer)
    {
        return redirect()->route('customers.edit', $customer); // التوجيه للتعديل مباشرة
    }

    public function edit(Customer $customer)
    {
        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        // التحقق قبل التعطيل (اختياري)
        // if (!$request->boolean('is_active') && ($customer->salesInvoices()->exists() || $customer->salesReturns()->exists())) {
        //     Log::warning("Attempting to deactivate Customer ID {$customer->id} who has sales/returns.");
        // }
        $customer->update($request->validated());
        return redirect()->route('customers.index')->with('success', 'تم تعديل العميل بنجاح.');
    }

    public function destroy(Customer $customer)
    {
        // --- التحقق من وجود فواتير أو مرتجعات مرتبطة ---
        if ($customer->salesInvoices()->exists() || $customer->salesReturns()->exists()) {
            Log::warning("Attempted to delete Customer ID: {$customer->id} who has associated sales or returns.");
            return redirect()->back()->withErrors(['general' => 'لا يمكن حذف هذا العميل لوجود فواتير أو مرتجعات مرتبطة به. يرجى جعله غير نشط بدلاً من ذلك.']);
        }

        // --- السماح بالحذف فقط إذا لم تكن هناك سجلات مرتبطة ---
        try {
            $customer->delete();
            Log::info("Customer ID: {$customer->id} deleted successfully.");
            return redirect()->route('customers.index')->with('success', 'تم حذف العميل بنجاح.');
        } catch (\Exception $e) {
            Log::error("Error deleting customer ID: {$customer->id}. Error: " . $e->getMessage());
            return redirect()->back()->withErrors(['general' => 'حدث خطأ أثناء محاولة حذف العميل.']);
        }
    }
}