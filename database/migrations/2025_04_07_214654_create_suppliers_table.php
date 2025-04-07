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
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم المورد (مطلوب)
            $table->string('contact_person')->nullable(); // اسم الشخص المسؤول للتواصل
            $table->string('email')->nullable()->unique(); // البريد الإلكتروني (اختياري وفريد)
            $table->string('phone')->nullable(); // رقم الهاتف
            $table->text('address')->nullable(); // العنوان
            $table->string('vat_number')->nullable()->unique(); // الرقم الضريبي أو السجل التجاري (اختياري وفريد)
            $table->text('notes')->nullable(); // ملاحظات إضافية
            $table->boolean('is_active')->default(true); // حالة المورد (نشط/غير نشط)
            $table->timestamps(); // created_at, updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
