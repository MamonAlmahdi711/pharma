<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link} from '@inertiajs/vue3';
import SecondaryButton from '@/Components/SecondaryButton.vue';

// --- استقبال بيانات المرتجع المفصلة ---
// مع تحميل العلاقات: originalSalesInvoice, warehouse, creator, items.medicine, items.medicineStockItem
const props = defineProps({
  salesReturn: Object,
});

// --- دوال التنسيق ---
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
  const formatter = new Intl.NumberFormat('ar-EG', {style: 'currency', currency: 'YER'});
  try {
    return formatter.format(amount);
  } catch (e) {
    return amount;
  }
};

// --- دالة مساعدة لعرض التشغيلة/الانتهاء ---
const getBatchInfo = (item) => {
  if (!item.medicine_stock_item) return {batch: '-', expiry: '-'};
  return {
    batch: item.medicine_stock_item.batch_number ?? '-',
    expiry: formatDate(item.medicine_stock_item.expiry_date),
  };
};

const printReturn = () => {
  window.print();
};

</script>

<template>
  <Head :title="'تفاصيل مرتجع مبيعات #' + salesReturn.return_number"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تفاصيل مرتجع المبيعات رقم: {{ salesReturn.return_number }}
        </h2>
        <Link :href="route('sales-returns.index')">
          <SecondaryButton type="button">
            &larr; العودة للقائمة
          </SecondaryButton>
        </Link>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تفاصيل مرتجع المبيعات رقم: {{ salesReturn.return_number }}
      </h2>
      <Link :href="route('sales-returns.index')">
        <SecondaryButton type="button">
          &larr; العودة للقائمة
        </SecondaryButton>
      </Link>
    </div>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <div class="p-4 border rounded-md bg-gray-50">
              <h3 class="text-lg font-semibold text-gray-700 mb-3 border-b pb-2">معلومات المرتجع</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                <div><strong class="text-gray-600">رقم المرتجع:</strong> {{ salesReturn.return_number }}</div>
                <div><strong class="text-gray-600">تاريخ الإرجاع:</strong> {{ formatDate(salesReturn.return_date) }}
                </div>
                <div>
                  <strong class="text-gray-600">الفاتورة الأصلية:</strong>
                  <Link v-if="salesReturn.original_sales_invoice"
                        :href="route('sales-invoices.show', salesReturn.original_sales_invoice_id)"
                        class="underline hover:text-black mr-1">
                    {{ salesReturn.original_sales_invoice.invoice_number }}
                  </Link>
                  <span v-else>-</span>
                </div>
                <div><strong class="text-gray-600">المخزن المستقبل:</strong> {{ salesReturn.warehouse?.name ?? '-' }}
                </div>
                <div><strong class="text-gray-600">العميل:</strong>
                  {{ salesReturn.customer?.name ?? salesReturn.originalSalesInvoice?.customer?.name ?? 'N/A' }}
                </div>
                <div><strong class="text-gray-600">سبب الإرجاع:</strong> {{ salesReturn.reason ?? '-' }}</div>
                <div><strong class="text-gray-600">تم الإنشاء بواسطة:</strong> {{ salesReturn.creator?.name ?? '-' }}
                </div>
                <div><strong class="text-gray-600">تاريخ الإنشاء:</strong> {{ formatDate(salesReturn.created_at) }}
                </div>
              </div>
              <div class="mt-3" v-if="salesReturn.notes">
                <strong class="text-gray-600 text-sm">الملاحظات:</strong>
                <p class="mt-1 text-sm whitespace-pre-wrap bg-white p-2 border rounded">{{ salesReturn.notes }}</p>
              </div>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">البنود المرتجعة</h3>
              <div class="overflow-x-auto border rounded-md">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-100">
                  <tr>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">الدواء
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider hidden sm:table-cell">
                      التركيز
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">رقم
                      التشغيلة
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">تاريخ
                      الانتهاء
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-center text-xs font-medium text-gray-600 uppercase tracking-wider">الكمية
                      المرتجعة
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">سعر
                      الوحدة
                    </th>
                    <th scope="col"
                        class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">المجموع
                    </th>
                  </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="item in salesReturn.items" :key="item.id" class="text-sm">
                    <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">
                      {{ item.medicine?.trade_name ?? 'N/A' }}
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500 hidden sm:table-cell">
                      {{ item.medicine?.strength ?? '-' }}
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500">{{ getBatchInfo(item).batch }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500">{{ getBatchInfo(item).expiry }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-700 text-center font-semibold">{{
                        item.quantity
                      }}
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500 text-right">{{
                        formatCurrency(item.unit_price)
                      }}
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-700 text-right font-semibold">
                      {{ formatCurrency(item.line_total) }}
                    </td>
                  </tr>
                  <tr v-if="!salesReturn.items || salesReturn.items.length === 0">
                    <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                      لا توجد بنود في هذا المرتجع.
                    </td>
                  </tr>
                  </tbody>
                  <tfoot class="bg-gray-50">
                  <tr>
                    <td colspan="6" class="px-3 py-2 text-left text-sm font-semibold uppercase">إجمالي المبلغ
                      المعتمد/المسترجع:
                    </td>
                    <td class="px-3 py-2 text-right text-sm font-semibold">
                      {{ formatCurrency(salesReturn.total_credit_amount) }}
                    </td>
                  </tr>
                  </tfoot>
                </table>
              </div>
            </div>
            <div class="mt-6 pt-6 border-t flex justify-start">
              <SecondaryButton type="button" @click="printReturn">
                طباعة سند المرتجع
              </SecondaryButton>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>