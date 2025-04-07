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
        Schema::create('medicines', function (Blueprint $table) {
            $table->id(); // مفتاح أساسي تلقائي (Primary Key)
            $table->string('trade_name'); // الاسم التجاري للدواء
            $table->string('scientific_name')->nullable(); // الاسم العلمي (قد يكون اختيارياً)
            $table->string('manufacturer')->nullable(); // الشركة المصنعة
            $table->text('description')->nullable(); // وصف الدواء (اختياري)
            $table->boolean('requires_prescription')->nullable(); // هل يتطلب وصفة طبية؟ (افتراضي: نعم)
            // لاحقاً سنضيف حقول أخرى مثل (التصنيف، السعر, الوحدة, إلخ) أو ننشئ جداول مرتبطة للمخزون والتشغيلات.
            $table->timestamps(); // يضيف عمودي created_at و updated_at تلقائياً
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
