<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import SecondaryButton from '@/Components/SecondaryButton.vue';

// --- استقبال بيانات الفاتورة المفصلة ---
// مع تحميل العلاقات: warehouse, creator, items.medicine, items.medicineStockItem
const props = defineProps({
  salesInvoice: Object,
});

// --- دوال مساعدة للتنسيق ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = { year: 'numeric', month: 'short', day: 'numeric' };
  try {
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    return date.toLocaleDateString('ar-EG', options);
  } catch (e) { return dateString; }
};

const formatCurrency = (amount) => {
  if (amount === null || amount === undefined) return '-';
  // ملاحظة: تأكد من أن رمز العملة ('YER') هو الصحيح لليمن
  const formatter = new Intl.NumberFormat('ar-EG', { style: 'currency', currency: 'YER' });
  try { return formatter.format(amount); } catch (e) { return amount; }
};

// --- دالة مساعدة لعرض التشغيلة/الانتهاء من StockItem ---
const getBatchInfo = (item) => {
  if (!item.medicine_stock_item) return { batch: '-', expiry: '-' };
  return {
    batch: item.medicine_stock_item.batch_number ?? '-',
    expiry: formatDate(item.medicine_stock_item.expiry_date),
  };
};

const printInvoice = () => {
  window.print();
};

</script>

<template>
  <Head :title="'فاتورة مبيعات #' + salesInvoice.invoice_number" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تفاصيل فاتورة المبيعات رقم: {{ salesInvoice.invoice_number }}
        </h2>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تفاصيل فاتورة المبيعات رقم: {{ salesInvoice.invoice_number }}
      </h2>
      <Link :href="route('sales-invoices.index')">
        <SecondaryButton type="button">
          &larr; العودة للقائمة
        </SecondaryButton>
      </Link>
    </div>
    <div class="py-12">
      <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <div class="p-4 border rounded-md bg-gray-50">
              <h3 class="text-lg font-semibold text-gray-700 mb-3 border-b pb-2">معلومات الفاتورة</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                <div><strong class="text-gray-600">رقم الفاتورة:</strong> {{ salesInvoice.invoice_number }}</div>
                <div><strong class="text-gray-600">تاريخ الفاتورة:</strong> {{ formatDate(salesInvoice.invoice_date) }}</div>
                <div><strong class="text-gray-600">المخزن:</strong> {{ salesInvoice.warehouse?.name ?? '-' }}</div>
                <div><strong class="text-gray-600">العميل:</strong> {{ salesInvoice.customer?.name ?? 'بيع نقدي' }}</div>
                <div><strong class="text-gray-600">تم الإنشاء بواسطة:</strong> {{ salesInvoice.creator?.name ?? '-' }}</div>
                <div><strong class="text-gray-600">تاريخ الإنشاء:</strong> {{ formatDate(salesInvoice.created_at) }}</div>
              </div>
              <div class="mt-3" v-if="salesInvoice.notes">
                <strong class="text-gray-600 text-sm">الملاحظات:</strong>
                <p class="mt-1 text-sm whitespace-pre-wrap bg-white p-2 border rounded">{{ salesInvoice.notes }}</p>
              </div>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">البنود المباعة</h3>
              <div class="overflow-x-auto border rounded-md">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-100">
                  <tr>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">الدواء</th>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider hidden sm:table-cell">التركيز</th>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">رقم التشغيلة</th>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">تاريخ الانتهاء</th>
                    <th scope="col" class="px-3 py-2 text-center text-xs font-medium text-gray-600 uppercase tracking-wider">الكمية</th>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">سعر الوحدة</th>
                    <th scope="col" class="px-3 py-2 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">المجموع</th>
                  </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="item in salesInvoice.items" :key="item.id" class="text-sm">
                    <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ item.medicine?.trade_name ?? 'N/A' }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500 hidden sm:table-cell">{{ item.medicine?.strength ?? '-' }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500">{{ getBatchInfo(item).batch }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500">{{ getBatchInfo(item).expiry }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-700 text-center font-semibold">{{ item.quantity }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-500 text-right">{{ formatCurrency(item.unit_price) }}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-gray-700 text-right font-semibold">{{ formatCurrency(item.line_total) }}</td>
                  </tr>
                  <tr class="bg-gray-50 font-semibold">
                    <td colspan="6" class="px-3 py-2 text-left text-sm uppercase">المجموع الفرعي:</td>
                    <td class="px-3 py-2 text-right text-sm">{{ formatCurrency(salesInvoice.subtotal) }}</td>
                  </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="flex justify-end mt-4">
              <div class="w-full md:w-1/3 lg:w-1/4 space-y-1 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600">المجموع الفرعي:</span>
                  <span class="font-medium">{{ formatCurrency(salesInvoice.subtotal) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">مبلغ الخصم:</span>
                  <span class="font-medium">{{ formatCurrency(salesInvoice.discount_amount) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">مبلغ الضريبة:</span>
                  <span class="font-medium">{{ formatCurrency(salesInvoice.tax_amount) }}</span>
                </div>
                <hr>
                <div class="flex justify-between font-bold text-base pt-1">
                  <span>الإجمالي النهائي:</span>
                  <span>{{ formatCurrency(salesInvoice.grand_total) }}</span>
                </div>
              </div>
            </div>
            <div class="mt-6 pt-6 border-t flex justify-start">
              <SecondaryButton type="button" @click="printInvoice">
                طباعة الفاتورة
              </SecondaryButton>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>