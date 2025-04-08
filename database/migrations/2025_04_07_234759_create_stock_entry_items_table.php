<?php

use App\Models\Medicine;
use App\Models\StockEntry;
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
        Schema::create('stock_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(StockEntry::class)->constrained()->onDelete('cascade'); // ربط بإدخال المخزون الرئيسي
            $table->foreignIdFor(Medicine::class)->constrained()->onDelete('restrict'); // ربط بالدواء
            $table->string('batch_number')->nullable(); // رقم التشغيلة
            $table->date('expiry_date')->nullable(); // تاريخ الانتهاء
            $table->integer('quantity'); // الكمية المُدخلة
            $table->decimal('cost_price', 10, 2)->nullable(); // سعر التكلفة للوحدة
            $table->decimal('selling_price', 10, 2); // سعر البيع للوحدة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_entry_items');
    }
};
