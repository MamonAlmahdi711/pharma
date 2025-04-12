<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue'; // لاستخدام computed
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from "@/Components/InputLabel.vue";

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  nearExpiryItems: Array, // بنود المخزون قريبة الانتهاء
  warehouses: Array,      // قائمة المخازن للفلتر
  filters: Object,        // الفلاتر الحالية المطبقة (warehouse_id, months)
  errors: Object,         // الأخطاء العامة
});

// --- تهيئة فورم الفلاتر ---
const filterForm = useForm({
  warehouse_id: props.filters.warehouse_id || '',
  months: props.filters.months || 3, // القيمة الافتراضية 3 أشهر إذا لم يتم تمريرها
});

// --- خيارات الفترة الزمنية للفلتر ---
const monthOptions = [
  {value: 1, label: 'خلال شهر واحد'},
  {value: 3, label: 'خلال 3 أشهر'},
  {value: 6, label: 'خلال 6 أشهر'},
  {value: 12, label: 'خلال سنة واحدة'},
];

// --- دالة لتطبيق الفلاتر ---
const submitFilters = () => {
  filterForm.get(route('reports.inventory.near-expiry'), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

// --- دوال التنسيق والمساعدة ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = {year: 'numeric', month: '2-digit', day: '2-digit'};
  try {
    return new Date(dateString).toLocaleDateString('en-CA', options);
  } catch (e) {
    return dateString;
  }
};

// دالة لحساب الأيام المتبقية
const daysRemaining = (expiryDate) => {
  if (!expiryDate) return Infinity; // أو عرض '-'
  try {
    const today = new Date();
    today.setHours(0, 0, 0, 0); // تجاهل الوقت لليوم الحالي

    // محاولة تحويل تاريخ الانتهاء مع التأكد من المنطقة الزمنية
    // إضافة الوقت T00:00:00 يساعد في تجنب مشاكل المنطقة الزمنية عند التحويل
    const expiry = new Date(expiryDate);
    if (isNaN(expiry.getTime())) return Infinity; // تاريخ غير صالح

    const diffTime = expiry.getTime() - today.getTime();

    // إذا كان التاريخ في الماضي أو اليوم، فالأيام المتبقية صفر
    if (diffTime <= 0) return 0;

    // حساب عدد الأيام (مع التقريب للأعلى)
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
  } catch (e) {
    console.error("Error calculating days remaining:", e);
    return Infinity; // أو عرض خطأ
  }
};

// دالة لتحديد كلاسات التنسيق بناءً على الأيام المتبقية
const getExpiryClass = (days) => {
  if (days === null || days === undefined || !Number.isFinite(days)) return 'text-gray-700'; // لون عادي للحالات غير المحددة
  if (days <= 0) return 'text-red-700 font-bold bg-red-100 px-1 rounded'; // منتهي الصلاحية
  if (days <= 30) return 'text-red-600 font-semibold';      // أقل من شهر (أحمر داكن)
  if (days <= 90) return 'text-orange-600 font-semibold'; // أقل من 3 أشهر (برتقالي)
  return 'text-gray-700'; // لون عادي للحالات الأخرى
};

</script>

<template>
  <Head title="تقرير الأدوية قريبة الانتهاء"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير الأدوية قريبة الانتهاء
        </h2>
      </div>
    </template>
    <div class="py-12">
      <div class="max-w-full mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <form @submit.prevent="submitFilters" class="flex items-end space-x-4 space-x-reverse mb-4 pb-4 border-b">
              <div>
                <InputLabel for="filter_warehouse" value="تصفية حسب المخزن" class="text-sm"/>
                <select id="filter_warehouse" v-model="filterForm.warehouse_id"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option value="">-- كل المخازن --</option>
                  <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                    {{ warehouse.name }}
                  </option>
                </select>
              </div>
              <div>
                <InputLabel for="filter_months" value="تاريخ الانتهاء" class="text-sm"/>
                <select id="filter_months" v-model="filterForm.months"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option v-for="option in monthOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </div>
              <div>
                <PrimaryButton type="submit" :disabled="filterForm.processing">
                  <span v-if="filterForm.processing">...</span>
                  <span v-else>تحديث التقرير</span>
                </PrimaryButton>
              </div>
            </form>
            <div v-if="filterForm.processing" class="text-center text-gray-500 py-4">
              جاري تحميل البيانات...
            </div>
            <div v-else class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-100">
                <tr>
                  <th class="px-3 py-2 text-right font-medium">المخزن</th>
                  <th class="px-3 py-2 text-right font-medium">الدواء</th>
                  <th class="px-3 py-2 text-right font-medium hidden md:table-cell">التركيز</th>
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">الوحدة</th>
                  <th class="px-3 py-2 text-right font-medium">رقم التشغيلة</th>
                  <th class="px-3 py-2 text-right font-medium">تاريخ الانتهاء</th>
                  <th class="px-3 py-2 text-center font-medium">الكمية المتبقية</th>
                  <th class="px-3 py-2 text-center font-medium">الأيام المتبقية</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="item in nearExpiryItems" :key="item.id">
                  <td class="px-3 py-2 whitespace-nowrap">{{ item.warehouse?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">
                    {{ item.medicine?.trade_name ?? 'N/A' }}
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap hidden md:table-cell">{{ item.medicine?.strength ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{
                      item.medicine?.unit?.name ?? '-'
                    }}
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap">{{ item.batch_number ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap" :class="getExpiryClass(daysRemaining(item.expiry_date))">
                    {{ formatDate(item.expiry_date) }}
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-semibold">{{ item.quantity }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-center"
                      :class="getExpiryClass(daysRemaining(item.expiry_date))">
                    {{ Number.isFinite(daysRemaining(item.expiry_date)) ? daysRemaining(item.expiry_date) : '-' }}
                  </td>
                </tr>
                <tr v-if="nearExpiryItems.length === 0">
                  <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                    لا توجد بنود قريبة الانتهاء تطابق الفلاتر المحددة.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>