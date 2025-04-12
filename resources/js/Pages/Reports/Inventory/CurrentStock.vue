<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3'; // <-- استخدام useForm للفلتر
import { computed } from 'vue'; // لاستخدام computed إذا لزم الأمر
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from "@/Components/InputLabel.vue"; // افترض وجود مكون Select أو استخدم <select>

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  stockItems: Array,   // بيانات بنود المخزون
  warehouses: Array,   // قائمة المخازن للفلتر
  filters: Object,     // الفلاتر الحالية المطبقة
  summary: Object,     // المجاميع الإجمالية المحسوبة
  errors: Object,      // أي أخطاء عامة
});

// --- تهيئة فورم الفلاتر باستخدام useForm ---
// نستخدم useForm هنا ليس للإرسال بـ POST ولكن لتسهيل إرسال GET مع تتبع حالة التحميل
const filterForm = useForm({
  warehouse_id: props.filters.warehouse_id || '', // القيمة الحالية للفلتر أو فارغ
});

// --- دالة لتطبيق الفلاتر (إعادة تحميل الصفحة مع بارامترات GET) ---
const submitFilters = () => {
  // نستخدم .get() لأننا فقط نجلب بيانات مفلترة
  filterForm.get(route('reports.inventory.current-stock'), {
    preserveState: true,    // الحفاظ على حالة المكون (مثل مكان السكرول)
    preserveScroll: true,   // نفس المعنى تقريباً
    replace: true,         // استبدال الحالة في history المتصفح بدلاً من إضافة جديدة
  });
};

// --- دوال التنسيق ---
const formatDate = (dateString) => { if (!dateString) return '-'; const options = { year: 'numeric', month: '2-digit', day: '2-digit' }; try { return new Date(dateString).toLocaleDateString('en-CA', options); /* YYYY-MM-DD */ } catch (e) { return dateString; } }; // تغيير التنسيق لـ YYYY-MM-DD لسهولة القراءة والفرز المحتمل
const formatCurrency = (amount) => { if (amount === null || amount === undefined) return '-'; const formatter = new Intl.NumberFormat('ar-EG', { style: 'currency', currency: 'YER' }); try { return formatter.format(amount); } catch (e) { return amount; } };

// --- حساب القيمة الإجمالية للبند (اختياري، يمكن حسابه مباشرة في القالب) ---
// const getItemTotalCost = (item) => (item.quantity * (item.cost_price ?? 0));
// const getItemTotalSelling = (item) => (item.quantity * item.selling_price);

</script>

<template>
  <Head title="تقرير المخزون الحالي" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير المخزون الحالي
        </h2>
      </div>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      تقرير المخزون الحالي
    </h2>
    <div class="py-12">
      <div class="max-w-full mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <form @submit.prevent="submitFilters" class="flex items-end space-x-4 space-x-reverse mb-4 pb-4 border-b">
              <div>
                <InputLabel for="filter_warehouse" value="تصفية حسب المخزن" />
                <select id="filter_warehouse" v-model="filterForm.warehouse_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option value="">-- كل المخازن --</option>
                  <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                    {{ warehouse.name }}
                  </option>
                </select>
              </div>
              <div>
                <PrimaryButton type="submit" :disabled="filterForm.processing">
                  <span v-if="filterForm.processing">جاري التحميل...</span>
                  <span v-else>تطبيق الفلتر</span>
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
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">التصنيف</th>
                  <th class="px-3 py-2 text-right font-medium">رقم التشغيلة</th>
                  <th class="px-3 py-2 text-right font-medium">تاريخ الانتهاء</th>
                  <th class="px-3 py-2 text-center font-medium">الكمية</th>
                  <th class="px-3 py-2 text-right font-medium">تكلفة الوحدة</th>
                  <th class="px-3 py-2 text-right font-medium">إجمالي التكلفة</th>
                  <th class="px-3 py-2 text-right font-medium">سعر البيع</th>
                  <th class="px-3 py-2 text-right font-medium">إجمالي البيع</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="item in stockItems" :key="item.id">
                  <td class="px-3 py-2 whitespace-nowrap">{{ item.warehouse?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ item.medicine?.trade_name ?? 'N/A' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden md:table-cell">{{ item.medicine?.strength ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ item.medicine?.unit?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ item.medicine?.category?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap">{{ item.batch_number ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap">{{ formatDate(item.expiry_date) }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-semibold">{{ item.quantity }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-right">{{ formatCurrency(item.cost_price) }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-right">{{ formatCurrency(item.quantity * (item.cost_price ?? 0)) }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-right">{{ formatCurrency(item.selling_price) }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-right">{{ formatCurrency(item.quantity * item.selling_price) }}</td>
                </tr>
                <tr v-if="stockItems.length === 0">
                  <td colspan="12" class="px-6 py-4 text-center text-gray-500">
                    لا توجد بنود مخزون متاحة تطابق الفلاتر المحددة.
                  </td>
                </tr>
                </tbody>
                <tfoot v-if="stockItems.length > 0" class="bg-gray-100 font-semibold">
                <tr>
                  <td colspan="9" class="px-3 py-2 text-left uppercase">الإجمالي العام:</td>
                  <td class="px-3 py-2 text-right">{{ formatCurrency(summary.totalCostValue) }}</td>
                  <td></td> <td class="px-3 py-2 text-right">{{ formatCurrency(summary.totalSellingValue) }}</td>
                </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>