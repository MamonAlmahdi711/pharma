<?php

use App\Http\Controllers\MedicineController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

//Route::get('/dashboard', function () {
//    return Inertia::render('Dashboard');
//})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/', [App\Http\Controllers\DashboardController::class, 'index']) // <-- يشير للمتحكم الجديد
->middleware(['auth', 'verified'])->name('dashboard');
Route::middleware('auth')->group(function () {
    Route::resource('users', App\Http\Controllers\UserController::class);
    Route::resource('roles', App\Http\Controllers\RoleController::class);
//        ->middleware('permission:manage users');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('suppliers', App\Http\Controllers\SupplierController::class);
    Route::resource('medicines', MedicineController::class);
    Route::resource('stock-entries', App\Http\Controllers\StockEntryController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('warehouses', App\Http\Controllers\WarehouseController::class);
    Route::resource('customers', App\Http\Controllers\CustomerController::class);
    Route::resource('sales-invoices', App\Http\Controllers\SalesInvoiceController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('sales-returns', App\Http\Controllers\SalesReturnController::class)->only(['index', 'create', 'store', 'show']);

    // --- مسارات التقارير ---
    Route::get('/reports/inventory/current-stock', [App\Http\Controllers\ReportController::class, 'currentStock'])
        ->name('reports.inventory.current-stock');
    Route::get('/reports/inventory/low-stock', [App\Http\Controllers\ReportController::class, 'lowStock'])
        ->name('reports.inventory.low-stock');
    Route::get('/reports/inventory/near-expiry', [App\Http\Controllers\ReportController::class, 'nearExpiryStock'])
        ->name('reports.inventory.near-expiry');
    Route::get('/reports/inventory/expired', [App\Http\Controllers\ReportController::class, 'expiredStock'])
        ->name('reports.inventory.expired');
    Route::get('/reports/inventory/stock-ledger', [App\Http\Controllers\ReportController::class, 'stockLedger'])
        ->name('reports.inventory.stock-ledger');
    Route::get('/reports/sales/summary-by-medicine', [App\Http\Controllers\ReportController::class, 'salesSummaryByMedicine'])
        ->name('reports.sales.summary-by-medicine');
    // --- نهاية مسارات تقارير ---
});

// مسار API لجلب بنود الفاتورة الأصلية للإرجاع
Route::get('/api/sales-invoices-by-number/{invoice_number}/items-for-return', [App\Http\Controllers\SalesReturnController::class, 'getInvoiceItemsForReturnByNumber']) // <-- تغيير اسم الدالة والمعلمة
->name('api.sales-invoices.items-for-return-by-number') // <-- تغيير اسم المسار
->where('invoice_number', '[a-zA-Z0-9\-]+') // <-- قيد للتأكد أن الرقم يحتوي على أحرف وأرقام وشرطة فقط
->middleware('auth'); // تأكد من حماية الـ API

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/api/user/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::post('/api/user/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('api.notifications.read');
    Route::post('/api/user/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('api.notifications.readall');
});
require __DIR__.'/auth.php';
