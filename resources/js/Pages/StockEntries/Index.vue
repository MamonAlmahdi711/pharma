<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

// --- استقبال بيانات إدخالات المخزون ---
const props = defineProps({
  stockEntries: Object, // كائن pagination
});

// --- للتعامل مع رسائل الحالة (flash messages) ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);

// --- دالة لتنسيق التاريخ (اختياري) ---
// يمكنك استخدام مكتبة مثل day.js أو moment.js لتنسيق أفضل
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = { year: 'numeric', month: 'short', day: 'numeric' };
  try {
    return new Date(dateString).toLocaleDateString('ar-EG', options); // مثال للتنسيق العربي
  } catch (e) {
    return dateString; // إرجاع النص الأصلي في حالة الخطأ
  }
};

</script>

<template>
  <Head title="إدخالات المخزون" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          قائمة إدخالات المخزون
        </h2>

      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدارة المشتريات
      </h2>

    </div>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">

            <div v-if="successMessage" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
              {{ successMessage }}
            </div>

            <div class="mb-4 flex justify-end">
              <Link :href="route('stock-entries.create')">
                <PrimaryButton type="button">
                  عملية شراء جديدة
                </PrimaryButton>
              </Link>
            </div>

            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المخزن</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">المورد</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">رقم فاتورة الشراء</th>
                  <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">عدد البنود</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">المستخدم</th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="stockEntry in stockEntries.data" :key="stockEntry.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ formatDate(stockEntry.entry_date) }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">{{ stockEntry.warehouse?.name ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">{{ stockEntry.supplier?.name ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden sm:table-cell">{{ stockEntry.reference ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700 text-center">{{ stockEntry.items_count }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">{{ stockEntry.creator?.name ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('stock-entries.show', stockEntry.id)" class="text-indigo-600 hover:text-indigo-900">
                      عرض التفاصيل
                    </Link>
                  </td>
                </tr>
                <tr v-if="stockEntries.data.length === 0">
                  <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    لا توجد إدخالات مخزون لعرضها.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <div v-if="stockEntries.links.length > 3" class="mt-4 flex justify-center">
              <div class="flex flex-wrap -mb-1">
                <template v-for="(link, key) in stockEntries.links" :key="key">
                  <div v-if="link.url === null" class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded" v-html="link.label" />
                  <Link v-else class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500" :class="{ 'bg-blue-700 text-white': link.active }" :href="link.url" v-html="link.label" preserve-scroll="true" />
                </template>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>