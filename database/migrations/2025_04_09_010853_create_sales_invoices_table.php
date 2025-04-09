<?php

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
        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique(); // رقم الفاتورة الفريد (سنقوم بتوليده لاحقاً)
            $table->date('invoice_date'); // تاريخ الفاتورة
            // $table->foreignIdFor(Customer::class)->nullable()->constrained()->onDelete('set null'); // رابط اختياري للعميل
            $table->unsignedBigInteger('customer_id')->nullable(); // مؤقتاً كرقم nullable
            $table->foreignIdFor(Warehouse::class)->constrained()->onDelete('restrict'); // المخزن الذي تم البيع منه
            $table->decimal('subtotal', 15, 2)->default(0); // المجموع الفرعي قبل الخصم والضريبة
            $table->decimal('discount_amount', 15, 2)->default(0); // مبلغ الخصم
            $table->decimal('tax_amount', 15, 2)->default(0); // مبلغ الضريبة
            $table->decimal('grand_total', 15, 2)->default(0); // المجموع الإجمالي النهائي
            $table->text('notes')->nullable(); // ملاحظات
            $table->foreignIdFor(User::class, 'created_by')->nullable()->constrained('users')->onDelete('set null'); // من أنشأ الفاتورة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_invoices');
    }
};
