<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3'; // <-- استخدام useForm للفلتر
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Pagination from '@/Components/Pagination.vue';
import InputLabel from "@/Components/InputLabel.vue"; // <-- إضافة Pagination

// --- استقبال البيانات (lowStockMedicines الآن كائن pagination) ---
const props = defineProps({
  lowStockMedicines: Object, // <-- تغيير إلى Object
  categories: Array,         // قائمة التصنيفات للفلتر
  filters: Object,           // الفلاتر الحالية (category_id)
  errors: Object,
});

// --- تهيئة فورم الفلاتر ---
const filterForm = useForm({
  category_id: props.filters.category_id || '', // القيمة الحالية أو فارغ
});

// --- دالة لتطبيق الفلاتر ---
const submitFilters = () => {
  filterForm.get(route('reports.inventory.low-stock'), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

// --- دوال التنسيق والحساب ---
const calculateDifference = (medicine) => {
  const currentStock = medicine.stock_items_sum_quantity ?? 0;
  return currentStock - medicine.low_stock_threshold;
};
const getDifferenceClass = (difference) => {
  if (difference < 0) return 'text-red-600 font-bold';
  if (difference === 0) return 'text-yellow-600 font-semibold';
  return 'text-green-600'; // لن تظهر في هذا التقرير عادة
};

</script>

<template>
  <Head title="تقرير الأدوية منخفضة المخزون" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير الأدوية منخفضة المخزون (حد الطلب)
        </h2>
      </div>
    </template>
    <div class="py-12">
      <div class="max-w-full mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <form @submit.prevent="submitFilters" class="flex items-end space-x-4 space-x-reverse mb-4 pb-4 border-b">
              <div>
                <InputLabel for="filter_category" value="تصفية حسب التصنيف" class="text-sm" />
                <select id="filter_category" v-model="filterForm.category_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm" style="min-width: 200px;">
                  <option value="">-- كل التصنيفات --</option>
                  <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                  </option>
                </select>
              </div>
              <div>
                <PrimaryButton type="submit" :disabled="filterForm.processing">
                  <span v-if="filterForm.processing">...</span>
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
                  <th class="px-3 py-2 text-right font-medium">الدواء</th>
                  <th class="px-3 py-2 text-right font-medium hidden md:table-cell">التركيز</th>
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">الوحدة</th>
                  <th class="px-3 py-2 text-right font-medium hidden lg:table-cell">التصنيف</th>
                  <th class="px-3 py-2 text-center font-medium">حد الطلب الأدنى</th>
                  <th class="px-3 py-2 text-center font-medium">المخزون الحالي</th>
                  <th class="px-3 py-2 text-center font-medium">الفرق (النقص)</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="medicine in lowStockMedicines.data" :key="medicine.id" class="hover:bg-gray-50">
                  <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ medicine.trade_name }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden md:table-cell">{{ medicine.strength ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ medicine.unit?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap hidden lg:table-cell">{{ medicine.category?.name ?? '-' }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-center text-blue-600">{{ medicine.low_stock_threshold }}</td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-semibold" :class="getDifferenceClass(calculateDifference(medicine))">
                    {{ medicine.stock_items_sum_quantity ?? 0 }}
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-bold" :class="getDifferenceClass(calculateDifference(medicine))">
                    {{ calculateDifference(medicine) }}
                  </td>
                </tr>
                <tr v-if="!lowStockMedicines || lowStockMedicines.data.length === 0">
                  <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                    لا توجد أدوية منخفضة المخزون تطابق الفلاتر المحددة.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <Pagination class="mt-6" :links="lowStockMedicines.links" v-if="lowStockMedicines.data.length > 0" />
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>