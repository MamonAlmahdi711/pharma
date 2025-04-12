<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from "@/Components/InputLabel.vue";

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  expiredItems: Array, // بنود المخزون منتهية الصلاحية
  warehouses: Array,   // قائمة المخازن للفلتر
  filters: Object,     // الفلاتر الحالية المطبقة (warehouse_id)
  errors: Object,      // أي أخطاء عامة
});

// --- تهيئة فورم الفلاتر ---
const filterForm = useForm({
  warehouse_id: props.filters.warehouse_id || '', // القيمة الحالية للفلتر أو فارغ
});

// --- دالة لتطبيق الفلاتر ---
const submitFilters = () => {
  filterForm.get(route('reports.inventory.expired'), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

// --- دالة تنسيق التاريخ ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = {year: 'numeric', month: '2-digit', day: '2-digit'};
  try {
    return new Date(dateString).toLocaleDateString('en-CA', options);
  } catch (e) {
    return dateString;
  }
};

</script>

<template>
  <Head title="تقرير الأدوية منتهية الصلاحية"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير الأدوية منتهية الصلاحية
        </h2>
      </div>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
    تقرير الأدوية منتهية الصلاحية
    </h2>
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
                  <th class="px-3 py-2 text-right font-medium text-red-700">تاريخ الانتهاء</th>
                  <th class="px-3 py-2 text-center font-medium">الكمية</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="item in expiredItems" :key="item.id" class="bg-red-50 hover:bg-red-100">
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
                  <td class="px-3 py-2 whitespace-nowrap font-semibold text-red-800">
                    {{ formatDate(item.expiry_date) }}
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap text-center font-semibold">{{ item.quantity }}</td>
                </tr>
                <tr v-if="expiredItems.length === 0">
                  <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                    لا توجد بنود منتهية الصلاحية تطابق الفلاتر المحددة.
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