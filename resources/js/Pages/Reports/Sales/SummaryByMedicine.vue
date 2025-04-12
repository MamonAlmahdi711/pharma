<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Pagination from '@/Components/Pagination.vue'; // <-- مكون التنقل
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from "@/Components/InputError.vue";

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  salesSummary: Object, // <-- بيانات التقرير المقسمة (Pagination Object)
  warehouses: Array,
  categories: Array,
  filters: Object,      // الفلاتر الحالية
  errors: Object,
});

// --- دالة مساعدة للحصول على تاريخ YYYY-MM-DD ---
const getISODate = (date) => date.toISOString().slice(0, 10);
const today = new Date();
const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);

// --- تهيئة فورم الفلاتر ---
const filterForm = useForm({
  start_date: props.filters.start_date || getISODate(startOfMonth), // بداية الشهر الحالي افتراضي
  end_date: props.filters.end_date || getISODate(today),       // تاريخ اليوم افتراضي
  warehouse_id: props.filters.warehouse_id || '',
  category_id: props.filters.category_id || '',
});

// --- دالة لتطبيق الفلاتر ---
const submitFilters = () => {
  filterForm.get(route('reports.sales.summary-by-medicine'), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

// --- دالة تنسيق العملة ---
const formatCurrency = (amount) => { if (amount === null || amount === undefined) return '-'; const formatter = new Intl.NumberFormat('ar-EG', { style: 'currency', currency: 'YER' }); try { return formatter.format(amount); } catch (e) { return amount; } };

</script>

<template>
  <Head title="ملخص المبيعات حسب الدواء" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير ملخص المبيعات حسب الدواء
        </h2>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تقرير ملخص المبيعات حسب الدواء
      </h2>
    </div>
    <div class="py-12">
      <div class="max-w-full mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <form @submit.prevent="submitFilters" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 items-end mb-4 pb-4 border-b">
              <div>
                <InputLabel for="filter_start_date" value="من تاريخ" class="text-sm" />
                <TextInput id="filter_start_date" v-model="filterForm.start_date" type="date" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': filterForm.errors.start_date }" />
                <InputError class="mt-1" :message="filterForm.errors.start_date" />
              </div>
              <div>
                <InputLabel for="filter_end_date" value="إلى تاريخ" class="text-sm" />
                <TextInput id="filter_end_date" v-model="filterForm.end_date" type="date" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': filterForm.errors.end_date }" />
                <InputError class="mt-1" :message="filterForm.errors.end_date" />
              </div>
              <div>
                <InputLabel for="filter_warehouse" value="المخزن" class="text-sm" />
                <select id="filter_warehouse" v-model="filterForm.warehouse_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option value="">-- كل المخازن --</option>
                  <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                    {{ warehouse.name }}
                  </option>
                </select>
              </div>
              <div>
                <InputLabel for="filter_category" value="التصنيف" class="text-sm" />
                <select id="filter_category" v-model="filterForm.category_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option value="">-- كل التصنيفات --</option>
                  <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                  </option>
                </select>
              </div>
              <div class="flex justify-start">
                <PrimaryButton type="submit" :disabled="filterForm.processing">
                  <span v-if="filterForm.processing">...</span>
                  <span v-else>عرض التقرير</span>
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
                  <th class="px-3 py-2 text-right font-medium">الدواء</th>
                  <th class="px-3 py-2 text-right font-medium hidden md:table-cell">التركيز</th>
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">الوحدة</th>
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">التصنيف</th>
                  <th class="px-3 py-2 text-center font-medium">إجمالي الكمية المباعة</th>
                  <th class="px-3 py-2 text-right font-medium">إجمالي قيمة المبيعات</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="item in salesSummary.data" :key="item.medicine_id" class="hover:bg-gray-50">
                  <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ item.trade_name }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden md:table-cell">{{ item.strength ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ item.unit_name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ item.category_name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-semibold">{{ item.total_quantity_sold }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-right font-semibold">{{ formatCurrency(item.total_sales_amount) }}</td>
                </tr>
                <tr v-if="!salesSummary || salesSummary.data.length === 0">
                  <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                    لا توجد بيانات مبيعات تطابق الفلاتر المحددة.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <Pagination class="mt-6" :links="salesSummary.links" v-if="salesSummary.data.length > 0" />
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>