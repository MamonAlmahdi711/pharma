<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link} from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue'; // أو أي زر للرجوع
import SecondaryButton from '@/Components/SecondaryButton.vue';

// --- استقبال بيانات إدخال المخزون المفصل ---
// المفترض أن المتحكم قام بتحميل العلاقات: supplier, warehouse, creator, items.medicine
const props = defineProps({
  stockEntry: Object,
});

// --- دالة لتنسيق التاريخ (يمكن وضعها في ملف helpers منفصل للاستخدام المتكرر) ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  // يمكنك إضافة تنسيق الوقت إذا أردت لـ created_at
  const options = {year: 'numeric', month: 'short', day: 'numeric'};
  try {
    // للتعامل مع created_at الذي قد يحتوي على وقت
    const date = new Date(dateString);
    // التحقق إذا كان التاريخ صالحاً
    if (isNaN(date.getTime())) {
      return dateString; // إرجاع النص الأصلي إذا كان التاريخ غير صالح
    }
    // إذا كان يحتوي على وقت غير صفري، أضف تنسيق الوقت
    // if (date.getHours() !== 0 || date.getMinutes() !== 0 || date.getSeconds() !== 0) {
    //     options.hour = 'numeric';
    //     options.minute = '2-digit';
    // }
    return date.toLocaleDateString('ar-EG', options);
  } catch (e) {
    return dateString;
  }
};

// --- دالة لتنسيق الأرقام كعملة (اختياري) ---
const formatCurrency = (amount) => {
  if (amount === null || amount === undefined) return '-';
  // يمكنك استخدام Intl.NumberFormat لتنسيق أكثر تقدماً للعملات
  // return amount.toFixed(2); // مثال بسيط لتقريب لمنزلتين عشريتين
  const formatter = new Intl.NumberFormat('ar-YE', { // مثال للعملة المصرية
    style: 'currency',
    currency: 'YER', // تغيير رمز العملة حسب الحاجة
    minimumFractionDigits: 2
  });
  try {
    return formatter.format(amount);
  } catch (e) {
    return amount; // إرجاع الرقم الأصلي في حالة الخطأ
  }
};

</script>

<template>
  <Head :title="'تفاصيل إدخال المخزون #' + stockEntry.id"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تفاصيل إدخال المخزون رقم: {{ stockEntry.id }}
          <span v-if="stockEntry.reference" class="text-sm text-gray-500"> (مرجع: {{ stockEntry.reference }})</span>
        </h2>
        <Link :href="route('stock-entries.index')">
          <SecondaryButton type="button">
            &rarr; العودة للقائمة
          </SecondaryButton>
        </Link>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تفاصيل عملية الشراء رقم: {{ stockEntry.id }}
        <span v-if="stockEntry.reference" class="text-sm text-gray-500"> (مرجع: {{ stockEntry.reference }})</span>
      </h2>
      <Link :href="route('stock-entries.index')">
        <SecondaryButton type="button">
          &rarr; العودة للقائمة
        </SecondaryButton>
      </Link>
    </div>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
              <div><strong class="text-gray-600">تاريخ الشراء:</strong> {{ formatDate(stockEntry.entry_date) }}</div>
              <div><strong class="text-gray-600">المخزن:</strong> {{ stockEntry.warehouse?.name ?? '-' }}</div>
              <div><strong class="text-gray-600">المورد:</strong> {{ stockEntry.supplier?.name ?? 'N/A' }}</div>
              <div><strong class="text-gray-600">الرقم المرجعي:</strong> {{ stockEntry.reference ?? '-' }}</div>
              <div><strong class="text-gray-600">تم الإنشاء بواسطة:</strong> {{ stockEntry.creator?.name ?? '-' }}</div>
              <div><strong class="text-gray-600">تاريخ الإنشاء:</strong> {{ formatDate(stockEntry.created_at) }}</div>
              <div class="md:col-span-3" v-if="stockEntry.notes">
                <strong class="text-gray-600">الملاحظات:</strong>
                <p class="mt-1 whitespace-pre-wrap bg-gray-50 p-2 border rounded">{{ stockEntry.notes }}</p>
              </div>
            </div>
            <hr>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">البنود المدخلة</h3>
              <div class="overflow-x-auto border rounded-md">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50">
                  <tr>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الدواء
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">
                      التركيز
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم
                      التشغيلة
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">تاريخ
                      الانتهاء
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">الكمية
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">سعر
                      التكلفة
                    </th>
                    <th scope="col"
                        class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">سعر
                      البيع
                    </th>
                  </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="item in stockEntry.items" :key="item.id">
                    <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">
                      {{ item.medicine?.trade_name ?? 'N/A' }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden sm:table-cell">
                      {{ item.medicine?.strength ?? '-' }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ item.batch_number ?? '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{
                        formatDate(item.expiry_date)
                      }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 text-center font-semibold">
                      {{ item.quantity }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 text-right">
                      {{ formatCurrency(item.cost_price) }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 text-right">
                      {{ formatCurrency(item.selling_price) }}
                    </td>
                  </tr>
                  <tr v-if="!stockEntry.items || stockEntry.items.length === 0">
                    <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                      لا توجد بنود لعرضها في هذا الإدخال.
                    </td>
                  </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>