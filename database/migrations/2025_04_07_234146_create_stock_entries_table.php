<?php

use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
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
        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Supplier::class)->nullable()->constrained()->onDelete('set null'); // رابط اختياري للمورد
            $table->foreignIdFor(Warehouse::class)->constrained()->onDelete('restrict'); // رابط إجباري للمخزن
            $table->date('entry_date'); // تاريخ الإدخال
            $table->string('reference')->nullable(); // رقم مرجعي (مثل فاتورة المورد)
            $table->text('notes')->nullable(); // ملاحظات
            $table->foreignIdFor(User::class, 'created_by')->nullable()->constrained('users')->onDelete('set null'); // رابط اختياري لمن قام بالإنشاء
            $table->timestamps();
        });    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_entries');
    }
};
