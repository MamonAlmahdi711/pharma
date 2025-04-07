<?php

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
        Schema::create('medicine_stock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade'); // ربط مع جدول الأدوية
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict'); // ربط مع جدول المخازن
            $table->string('batch_number')->nullable(); // رقم التشغيلة (قد يكون اختياري في بعض الحالات)
            $table->date('expiry_date')->nullable(); // تاريخ الانتهاء (قد يكون اختياري)
            $table->integer('quantity'); // الكمية الحالية من هذه الدفعة
            $table->decimal('cost_price', 10, 2)->nullable(); // سعر التكلفة (10 أرقام إجمالاً، 2 بعد الفاصلة)
            $table->decimal('selling_price', 10, 2); // سعر البيع
            $table->timestamps();

            $table->index(['medicine_id', 'warehouse_id']);
            $table->index('expiry_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_stock_items');
    }
};
