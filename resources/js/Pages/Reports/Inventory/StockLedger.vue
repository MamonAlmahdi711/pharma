<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, useForm} from '@inertiajs/vue3';
import {computed} from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue'; // لاستخدامه مع أخطاء الفلاتر

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  reportData: Object,      // بيانات التقرير (قد تكون null)
  medicines: Array,        // قائمة الأدوية للفلتر
  warehouses: Array,       // قائمة المخازن للفلتر
  selectedMedicine: Object,// بيانات الدواء المحدد (قد تكون null)
  filters: Object,         // الفلاتر الحالية المطبقة
  errors: Object,          // الأخطاء العامة (من Inertia)
});

// --- دالة مساعدة للحصول على تاريخ بصيغة YYYY-MM-DD ---
const getISODate = (date) => date.toISOString().slice(0, 10);
const today = new Date();
// بناءً على الوقت الحالي: السبت، 12 أبريل 2025 11:26 م
const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1); // بداية شهر أبريل 2025

// --- تهيئة فورم الفلاتر ---
const filterForm = useForm({
  medicine_id: props.filters.medicine_id || null,
  start_date: props.filters.start_date || getISODate(startOfMonth), // بداية الشهر الحالي
  end_date: props.filters.end_date || getISODate(today),       // تاريخ اليوم
  warehouse_id: props.filters.warehouse_id || '',
});

// --- دالة لتطبيق الفلاتر ---
const submitFilters = () => {
  // تحقق إضافي في الواجهة قبل الإرسال
  if (!filterForm.medicine_id || !filterForm.start_date || !filterForm.end_date) {
    // يمكنك استخدام مكتبة إشعارات هنا بدلاً من alert
    alert('الرجاء اختيار الدواء وتحديد تاريخ البدء وتاريخ الانتهاء.');
    return;
  }
  filterForm.get(route('reports.inventory.stock-ledger'), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    // يمكنك إضافة معالجة للأخطاء هنا إذا أردت
    // onError: (errors) => { console.error('Filter submission error:', errors); }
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

// --- حساب اسم المخزن المحدد للعرض ---
const selectedWarehouseName = computed(() => {
  if (!props.filters.warehouse_id) return 'كل المخازن';
  const found = props.warehouses.find(w => w.id == props.filters.warehouse_id); // استخدم == للمقارنة المرنة بين string و number
  return found ? found.name : 'غير معروف';
});

</script>

<template>
  <Head title="تقرير حركة صنف"/>

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          تقرير حركة صنف (Stock Ledger)
        </h2>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تقرير حركة صنف
      </h2>
    </div>
    <div class="py-12">
      <div class="max-w-full mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <form @submit.prevent="submitFilters"
                  class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 items-end mb-4 pb-4 border-b">
              <div class="md:col-span-2">
                <InputLabel for="filter_medicine" value="الدواء *" class="text-sm"/>
                <select id="filter_medicine" v-model="filterForm.medicine_id"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm"
                        required>
                  <option :value="null" disabled>-- اختر الدواء --</option>
                  <option v-for="medicine in medicines" :key="medicine.id" :value="medicine.id">
                    {{ medicine.trade_name }} {{ medicine.strength ? '(' + medicine.strength + ')' : '' }}
                  </option>
                </select>
                <InputError class="mt-1" :message="errors.medicine_id || filterForm.errors.medicine_id"/>
              </div>

              <div>
                <InputLabel for="filter_start_date" value="من تاريخ *" class="text-sm"/>
                <TextInput id="filter_start_date" v-model="filterForm.start_date" type="date"
                           class="mt-1 block w-full text-sm" required
                           :class="{ 'border-red-500': filterForm.errors.start_date }"/>
                <InputError class="mt-1" :message="errors.start_date || filterForm.errors.start_date"/>
              </div>

              <div>
                <InputLabel for="filter_end_date" value="إلى تاريخ *" class="text-sm"/>
                <TextInput id="filter_end_date" v-model="filterForm.end_date" type="date"
                           class="mt-1 block w-full text-sm" required
                           :class="{ 'border-red-500': filterForm.errors.end_date }"/>
                <InputError class="mt-1" :message="errors.end_date || filterForm.errors.end_date"/>
              </div>

              <div>
                <InputLabel for="filter_warehouse" value="المخزن" class="text-sm"/>
                <select id="filter_warehouse" v-model="filterForm.warehouse_id"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                  <option value="">-- كل المخازن --</option>
                  <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                    {{ warehouse.name }}
                  </option>
                </select>
              </div>

              <div class="flex justify-start">
                <PrimaryButton type="submit"
                               :disabled="filterForm.processing || !filterForm.medicine_id || !filterForm.start_date || !filterForm.end_date">
                  <span v-if="filterForm.processing">...</span>
                  <span v-else>عرض التقرير</span>
                </PrimaryButton>
              </div>
            </form>
            <div v-if="filterForm.processing" class="text-center text-gray-500 py-6">
              جاري تحميل التقرير...
            </div>
            <div
                v-else-if="filters.medicine_id && filters.start_date && filters.end_date && reportData && !reportData.error"
                class="space-y-4">
              <div class="p-4 border rounded-md bg-gray-50 text-gray-700 text-sm">
                <p>
                  <strong class="text-gray-900">تقرير حركة الصنف:</strong> {{ selectedMedicine?.trade_name ?? 'N/A' }}
                  {{ selectedMedicine?.strength ? '(' + selectedMedicine.strength + ')' : '' }}
                </p>
                <p>
                  <strong>للفترة من:</strong> {{ formatDate(filters.start_date) }} <strong>إلى:</strong>
                  {{ formatDate(filters.end_date) }}
                </p>
                <p>
                  <strong>المخزن:</strong> {{ selectedWarehouseName }}
                </p>
              </div>
              <div class="overflow-x-auto border rounded-md">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                  <thead class="bg-gray-100">
                  <tr>
                    <th class="px-3 py-2 text-right font-medium">التاريخ</th>
                    <th class="px-3 py-2 text-right font-medium">العملية</th>
                    <th class="px-3 py-2 text-right font-medium">المرجع</th>
                    <th class="px-3 py-2 text-center font-medium">الكمية الداخلة</th>
                    <th class="px-3 py-2 text-center font-medium">الكمية الخارجة</th>
                    <th class="px-3 py-2 text-center font-medium">الرصيد المرحل</th>
                  </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                  <tr class="bg-gray-50 font-semibold">
                    <td class="px-3 py-2" colspan="5">الرصيد الافتتاحي في {{ formatDate(filters.start_date) }}</td>
                    <td class="px-3 py-2 text-center">{{ reportData.openingBalance }}</td>
                  </tr>
                  <template v-if="Array.isArray(reportData.transactions)">
                    <tr v-for="(transaction, index) in reportData.transactions" :key="index">
                      <td class="px-3 py-2 whitespace-nowrap">{{ formatDate(transaction.transaction_date) }}</td>
                      <td class="px-3 py-2 whitespace-nowrap">{{ transaction.type }}</td>
                      <td class="px-3 py-2 whitespace-nowrap">{{ transaction.reference_number }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-center text-green-600">
                        {{ transaction.quantity_in > 0 ? '+' + transaction.quantity_in : '-' }}
                      </td>
                      <td class="px-3 py-2 whitespace-nowrap text-center text-red-600">
                        {{ transaction.quantity_out > 0 ? '-' + transaction.quantity_out : '-' }}
                      </td>
                      <td class="px-3 py-2 whitespace-nowrap text-center font-medium">{{ transaction.balance }}</td>
                    </tr>
                  </template>
                  <tr class="bg-gray-50 font-semibold">
                    <td class="px-3 py-2" colspan="5">الرصيد الختامي في {{ formatDate(filters.end_date) }}</td>
                    <td class="px-3 py-2 text-center">{{ reportData.closingBalance }}</td>
                  </tr>
                  <tr v-if="Array.isArray(reportData.transactions) && reportData.transactions.length === 0">
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">لا توجد حركات لهذا الصنف خلال الفترة
                      المحددة.
                    </td>
                  </tr>
                  <tr v-else-if="!Array.isArray(reportData.transactions)">
                    <td colspan="6" class="px-6 py-4 text-center text-red-500">حدث خطأ في تحميل تفاصيل الحركات.</td>
                  </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div v-else-if="reportData && reportData.error"
                 class="text-center text-red-600 py-6 border rounded-md bg-red-50">
              {{ reportData.error }}
            </div>
            <div v-else class="text-center text-gray-500 py-6 border rounded-md bg-gray-50">
              الرجاء اختيار الدواء وتحديد الفترة لعرض التقرير.
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>