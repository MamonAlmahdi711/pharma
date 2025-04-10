<?php

use App\Models\Medicine;
use App\Models\MedicineStockItem;
use App\Models\SalesInvoiceItem;
use App\Models\SalesReturn;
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
        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(SalesReturn::class)->constrained()->onDelete('cascade');
            $table->foreignIdFor(SalesInvoiceItem::class)->nullable()->constrained()->onDelete('set null'); // رابط اختياري لبند الفاتورة الأصلي
            $table->foreignIdFor(Medicine::class)->constrained()->onDelete('restrict');
            $table->foreignIdFor(MedicineStockItem::class)->constrained()->onDelete('restrict'); // <-- المخزون الذي ستتم إعادة الكمية إليه
            $table->integer('quantity'); // الكمية المرتجعة
            $table->decimal('unit_price', 10, 2); // سعر الوحدة الأصلي (للإرجاع)
            $table->decimal('line_total', 15, 2); // المجموع المعتمد للبند
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_return_items');
    }
};
