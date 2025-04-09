<?php

use App\Models\Medicine;
use App\Models\MedicineStockItem;
use App\Models\SalesInvoice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(SalesInvoice::class)->constrained()->onDelete('cascade'); // ربط بالفاتورة الرئيسية
            $table->foreignIdFor(Medicine::class)->constrained()->onDelete('restrict'); // ربط بالدواء
            $table->foreignIdFor(MedicineStockItem::class)->constrained()->onDelete('restrict'); // <-- ربط بسجل المخزون المحدد الذي تم الخصم منه
            $table->integer('quantity'); // الكمية المباعة من هذا البند/الدفعة
            $table->decimal('unit_price', 10, 2); // سعر الوحدة (من سجل المخزون)
            $table->decimal('line_total', 15, 2); // المجموع الفرعي للبند (quantity * unit_price)
            // لا نحتاج لتخزين التشغيلة وتاريخ الانتهاء هنا لأنه موجود في MedicineStockItem المرتبط
            $table->timestamps();
        });    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_items');
    }
};
