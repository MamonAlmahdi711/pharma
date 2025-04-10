<?php

use App\Models\SalesInvoice;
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
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique(); // رقم سند الإرجاع
            $table->date('return_date'); // تاريخ الإرجاع
            $table->foreignIdFor(SalesInvoice::class, 'original_sales_invoice_id')->nullable()->constrained('sales_invoices')->onDelete('set null'); // رابط اختياري للفاتورة الأصلية
            // $table->foreignIdFor(Customer::class)->nullable()->constrained()->onDelete('set null');
            $table->unsignedBigInteger('customer_id')->nullable(); // مؤقتاً
            $table->foreignIdFor(Warehouse::class)->constrained()->onDelete('restrict'); // المخزن الذي يتم الإرجاع إليه
            $table->text('reason')->nullable(); // سبب الإرجاع
            $table->decimal('total_credit_amount', 15, 2)->default(0); // إجمالي المبلغ المسترجع/المعتمد
            $table->text('notes')->nullable();
            $table->foreignIdFor(User::class, 'created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_returns');
    }
};
