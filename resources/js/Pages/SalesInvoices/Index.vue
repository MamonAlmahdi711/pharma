<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, usePage} from '@inertiajs/vue3';
import {computed} from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue'; // لزر العرض

// --- استقبال بيانات فواتير المبيعات ---
const props = defineProps({
  salesInvoices: Object, // كائن pagination (مع تحميل العلاقات اللازمة من المتحكم)
});

// --- للتعامل مع رسائل الحالة (flash messages) ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);

// --- دوال مساعدة للتنسيق (يمكن نقلها لملف helpers) ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = {year: 'numeric', month: 'short', day: 'numeric'};
  try {
    return new Date(dateString).toLocaleDateString('ar-EG', options);
  } catch (e) {
    return dateString;
  }
};

const formatCurrency = (amount) => {
  if (amount === null || amount === undefined) return '-';
  const formatter = new Intl.NumberFormat('ar-YE', {style: 'currency', currency: 'YER'}); // <-- عملة اليمن الافتراضية
  try {
    return formatter.format(amount);
  } catch (e) {
    return amount;
  }
};
</script>

<template>
  <Head title="فواتير المبيعات"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          قائمة فواتير المبيعات
        </h2>
      </div>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      إدارة فواتير المبيعات
    </h2>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">

            <div v-if="successMessage" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
              {{ successMessage }}
            </div>
            <div class="mb-4 flex justify-end">
              <Link :href="route('sales-invoices.create')">
                <PrimaryButton type="button">
                  + إضافة فاتورة جديدة
                </PrimaryButton>
              </Link>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم
                    الفاتورة
                  </th>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ
                  </th>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                    العميل
                  </th>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">
                    المخزن
                  </th>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجمالي
                    النهائي
                  </th>
                  <th scope="col"
                      class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">
                    تم الإنشاء بواسطة
                  </th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="invoice in salesInvoices.data" :key="invoice.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{
                      invoice.invoice_number
                    }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{
                      formatDate(invoice.invoice_date)
                    }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                    {{ invoice.customer?.name ?? 'بيع نقدي' }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden sm:table-cell">
                    {{ invoice.warehouse?.name ?? '-' }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                    {{ formatCurrency(invoice.grand_total) }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">
                    {{ invoice.creator?.name ?? '-' }}
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('sales-invoices.show', invoice.id)">
                      <SecondaryButton type="button" class="px-3 py-1 text-xs">
                        عرض
                      </SecondaryButton>
                    </Link>
                  </td>
                </tr>
                <tr v-if="salesInvoices.data.length === 0">
                  <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center"> {/* تعديل
                    colspan */}
                    لا توجد فواتير مبيعات لعرضها.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <div v-if="salesInvoices.links.length > 3" class="mt-4 flex justify-center">
              <div class="flex flex-wrap -mb-1">
                <template v-for="(link, key) in salesInvoices.links" :key="key">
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