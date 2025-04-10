<?php

use App\Models\User;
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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم العميل (مطلوب)
            $table->string('phone')->nullable(); // الهاتف (اختياري)
            $table->string('email')->nullable()->unique(); // البريد الإلكتروني (اختياري وفريد)
            $table->text('address')->nullable(); // العنوان (اختياري)
            $table->string('customer_type')->nullable(); // نوع العميل (فرد، صيدلية، مستشفى...) - اختياري
            $table->text('notes')->nullable(); // ملاحظات
            $table->boolean('is_active')->default(true); // الحالة
            $table->foreignIdFor(User::class, 'created_by')->nullable()->constrained('users')->onDelete('set null'); // اختياري
            $table->timestamps();

            // يمكنك إضافة فهارس لتحسين البحث لاحقاً
             $table->index('name');
             $table->index('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
