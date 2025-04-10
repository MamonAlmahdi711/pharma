<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue'; // لاستخدام ref و computed
import axios from 'axios'; // لاستدعاء الـ API

// --- استيراد المكونات ---
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import Swal from "sweetalert2";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";

// --- استقبال البيانات من المتحكم (المخازن فقط مبدئياً) ---
const props = defineProps({
  warehouses: Array,
  errors: Object, // الأخطاء العامة
});

// --- حالة محلية لإدارة البحث عن الفاتورة وبياناتها ---
const originalInvoiceSearch = ref(''); // حقل البحث عن رقم الفاتورة
const isLoadingInvoice = ref(false); // حالة التحميل عند البحث
const loadedInvoiceData = ref(null); // لتخزين بيانات الفاتورة والبنود بعد تحميلها
const searchError = ref(''); // لتخزين خطأ البحث

// --- تهيئة فورم Inertia ---
const form = useForm({
  return_date: new Date().toISOString().slice(0, 10), // تاريخ اليوم افتراضي
  warehouse_id: null, // المخزن الذي يتم الإرجاع إليه (إجباري)
  original_sales_invoice_id: null, // سيتم ملؤه بعد تحميل الفاتورة
  customer_id: null, // سيتم ملؤه بعد تحميل الفاتورة
  reason: '',
  notes: '',
  items: [], // مصفوفة لتخزين البنود المحددة للإرجاع { sales_invoice_item_id: ..., quantity: ... }
});

// --- دالة للبحث عن الفاتورة الأصلية وجلب بنودها عبر الـ API ---
const findInvoice = async () => {
  if (!originalInvoiceSearch.value.trim()) {
    searchError.value = 'الرجاء إدخال رقم الفاتورة للبحث.';
    return;
  }
  isLoadingInvoice.value = true;
  searchError.value = '';
  loadedInvoiceData.value = null;
  form.original_sales_invoice_id = null;
  form.customer_id = null;
  form.items = []; // مسح البنود القديمة عند البحث عن فاتورة جديدة

  try {
    // نفترض أن رقم الفاتورة هو المعرف الفريد هنا، قد تحتاج لتعديل المسار إذا كان ID
    const response = await axios.get(route('api.sales-invoices.items-for-return-by-number', {
      invoice_number: originalInvoiceSearch.value.trim()
    }));
    loadedInvoiceData.value = response.data;
    form.original_sales_invoice_id = response.data.invoice.id;
    form.customer_id = response.data.invoice.customer_id; // تعيين العميل تلقائياً
    form.warehouse_id = response.data.invoice.warehouse_id;
    form.items = []
  } catch (error) {
    console.error("Error fetching invoice:", error);
    if (error.response && error.response.status === 404) {
      searchError.value = 'لم يتم العثور على فاتورة بهذا الرقم.';
    } else if (error.response && error.response.data && error.response.data.message) {
      searchError.value = error.response.data.message;
    }
    else {
      searchError.value = 'حدث خطأ أثناء البحث عن الفاتورة. يرجى المحاولة مرة أخرى.';
    }
  } finally {
    isLoadingInvoice.value = false;
  }
};

// --- دالة لتحديث مصفوفة form.items عند تغيير كمية الإرجاع ---
const handleQuantityChange = (originalItemId, availableToReturn, event) => {
  let returnedQuantity = parseInt(event.target.value) || 0;
  const itemIndex = form.items.findIndex(i => i.sales_invoice_item_id === originalItemId);

  // التأكد من أن الكمية لا تتجاوز المتاح
  if (returnedQuantity > availableToReturn) {
    returnedQuantity = availableToReturn;
    event.target.value = returnedQuantity; // تحديث الحقل في الواجهة
  }
  if (returnedQuantity < 0) {
    returnedQuantity = 0;
    event.target.value = returnedQuantity;
  }


  if (returnedQuantity > 0) {
    if (itemIndex > -1) {
      // تحديث الكمية إذا كان البند موجوداً بالفعل
      form.items[itemIndex].quantity = returnedQuantity;
    } else {
      // إضافة البند إذا لم يكن موجوداً وكميته أكبر من صفر
      form.items.push({ sales_invoice_item_id: originalItemId, quantity: returnedQuantity });
    }
  } else {
    // إزالة البند من المصفوفة إذا كانت الكمية صفر أو أقل
    if (itemIndex > -1) {
      form.items.splice(itemIndex, 1);
    }
  }
};

// --- دالة مساعدة للحصول على الكمية الحالية المدخلة للإرجاع لبند معين ---
// تستخدم لربط قيمة الحقل :value
const getReturnQuantity = (originalItemId) => {
  const item = form.items.find(i => i.sales_invoice_item_id === originalItemId);
  // لا نرجع 0 هنا مباشرة، نرجع القيمة المخزنة أو null ليظهر الحقل فارغاً أو بقيمته
  return item ? item.quantity : '';
};

// --- دالة إرسال الفورم ---
const submit = () => {
  if (!form.warehouse_id) {
    Swal.fire({
      icon: 'warning',
      title: 'الرجاء اختيار المخزن الذي يتم الإرجاع إليه.',
      confirmButtonText: 'موافق',
      showConfirmButton: true,
      showCancelButton: false,
      allowOutsideClick: false,
      timerProgressBar: true,
      timer: 5000
    })
    return
  }
  if (form.items.length === 0) {
    Swal.fire({
      icon: 'warning',
      title: 'الرجاء تحديد بند واحد على الأقل وكمية للإرجاع.',
      confirmButtonText: 'موافق',
      showConfirmButton: true,
      showCancelButton: false,
      allowOutsideClick: false,
      timerProgressBar: true,
      timer: 5000
    })
    return
  }
  form.post(route('sales-returns.store'),{
    preserveScroll: true, // للحفاظ على مكان السكرول عند وجود أخطاء
    onError: (formErrors) => {
      console.error('Sales Return Form Errors:', formErrors);
      // الأخطاء ستعرض تلقائياً بجانب الحقول
    },
    onSuccess: () => {
      Swal.fire({
        icon: 'success',
        title: 'تم إنشاء الفاتورة بنجاح',
        text: 'لقد تم إرجاع البنود بنجاح.',
        showConfirmButton: false,
        timer: 2500
      })
    }
  });
};

// --- دالة تنسيق التاريخ والعملة (مكررة من Index/Show، يفضل وضعها في ملف helpers) ---
const formatDate = (dateString) => { if (!dateString) return '-'; const options = { year: 'numeric', month: 'short', day: 'numeric' }; try { return new Date(dateString).toLocaleDateString('ar-EG', options); } catch (e) { return dateString; } };
const formatCurrency = (amount) => { if (amount === null || amount === undefined) return '-'; const formatter = new Intl.NumberFormat('ar-EG', { style: 'currency', currency: 'YER' }); try { return formatter.format(amount); } catch (e) { return amount; } };


</script>

<template>
  <Head title="مرتجع مبيعات جديد" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إنشاء مرتجع مبيعات
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      إنشاء مرتجع مبيعات
    </h2>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200 space-y-6">

            <div v-if="form.errors.general" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
              {{ form.errors.general }}
            </div>

            <div class="p-4 border rounded-md bg-gray-50">
              <h3 class="text-lg font-medium text-gray-900 mb-3">1. البحث عن الفاتورة الأصلية</h3>
              <div class="flex items-start space-x-2 space-x-reverse">
                <div class="flex-grow">
                  <InputLabel for="invoice_search" value="رقم فاتورة المبيعات الأصلية" />
                  <TextInput id="invoice_search" v-model="originalInvoiceSearch" type="text" class="mt-1 block w-full" placeholder="مثال: INV-000123-2025" @keyup.enter="findInvoice" :disabled="isLoadingInvoice" />
                  <InputError class="mt-2" :message="searchError" />
                </div>
                <div class="pt-6">
                  <PrimaryButton type="button" @click="findInvoice" class="mr-2 mt-1" :disabled="isLoadingInvoice">
                    <span v-if="isLoadingInvoice">جاري البحث...</span>
                    <span v-else>بحث</span>
                  </PrimaryButton>
                </div>
              </div>
            </div>
            <form @submit.prevent="submit" v-if="loadedInvoiceData">
              <div class="p-4 border rounded-md bg-gray-50 mt-6">
                <h3 class="text-lg font-medium text-gray-900 mb-3">2. تفاصيل المرتجع</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-4">
                  <div class="text-sm">
                    <span class="text-gray-600">الفاتورة الأصلية:</span>
                    <strong class="mr-1">{{ loadedInvoiceData.invoice.invoice_number }}</strong>
                    ({{ formatDate(loadedInvoiceData.invoice.invoice_date) }})
                  </div>
                  <div class="text-sm">
                    <strong class="text-gray-600">العميل:</strong>
                    {{ loadedInvoiceData.invoice.customer_name ?? 'بيع نقدي' }} </div>
                  <div>
                    <InputLabel for="return_date" value="تاريخ الإرجاع *" />
                    <TextInput id="return_date" v-model="form.return_date" type="date" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors.return_date }" />
                    <InputError class="mt-2" :message="form.errors.return_date" />
                  </div>

                  <div>
                    <InputLabel for="warehouse_id" value="الإرجاع إلى المخزن *" />
                    <select id="warehouse_id" v-model="form.warehouse_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm" :class="{ 'border-red-500': form.errors.warehouse_id }">
                      <option :value="null">-- اختر المخزن --</option>
                      <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                        {{ warehouse.name }}
                      </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.warehouse_id" />
                  </div>

                  <div class="md:col-span-2">
                    <InputLabel for="reason" value="سبب الإرجاع" />
                    <TextInput id="reason" v-model="form.reason" type="text" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors.reason }" />
                    <InputError class="mt-2" :message="form.errors.reason" />
                  </div>
                  <div class="md:col-span-3">
                    <InputLabel for="notes" value="ملاحظات إضافية" />
                    <TextareaInput id="notes" v-model="form.notes" rows="2" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors.notes }" />
                    <InputError class="mt-2" :message="form.errors.notes" />
                  </div>
                </div>
              </div>
              <div class="mt-6">
                <h3 class="text-lg font-medium text-gray-900 mb-3">3. تحديد البنود والكميات المرتجعة</h3>
                <InputError class="mb-2" :message="form.errors.items" />

                <div class="overflow-x-auto border rounded-md">
                  <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-100">
                    <tr>
                      <th class="px-3 py-2 text-right font-medium">الدواء</th>
                      <th class="px-3 py-2 text-right font-medium hidden md:table-cell">التشغيلة</th>
                      <th class="px-3 py-2 text-right font-medium hidden md:table-cell">تاريخ الانتهاء</th>
                      <th class="px-3 py-2 text-center font-medium">الكمية المباعة</th>
                      <th class="px-3 py-2 text-center font-medium hidden sm:table-cell">المرتجع سابقاً</th>
                      <th class="px-3 py-2 text-center font-medium">المتاح للإرجاع</th>
                      <th class="px-3 py-2 text-center font-medium">سعر الوحدة</th>
                      <th class="px-3 py-2 text-center font-medium" style="min-width: 100px;">الكمية المرتجعة <span class="text-red-600">*</span></th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="(item, index) in loadedInvoiceData.items" :key="item.id">
                      <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ item.medicine_name }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-gray-500 hidden md:table-cell">{{ item.batch_number }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-gray-500 hidden md:table-cell">{{ item.expiry_date }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-gray-500 text-center">{{ item.original_quantity_sold }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-gray-500 text-center hidden sm:table-cell">{{ item.previously_returned_quantity }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-blue-600 text-center font-semibold">{{ item.available_to_return }}</td>
                      <td class="px-3 py-2 whitespace-nowrap text-gray-500 text-right">{{ formatCurrency(item.unit_price) }}</td>
                      <td class="px-3 py-2 whitespace-nowrap">
                        <TextInput
                            type="number"
                            :max="item.available_to_return"
                            min="0"
                            class="mt-1 block w-full text-sm text-center"
                            @input="handleQuantityChange(item.id, item.available_to_return, $event)"
                            :disabled="item.available_to_return <= 0"
                            :class="{ 'border-red-500': form.errors['items.' + index + '.quantity'] }"
                            placeholder="0"
                        />
                        <InputError class="mt-1" :message="form.errors['items.' + index + '.quantity']" />
                        <InputError class="mt-1" :message="form.errors['items.' + index + '.sales_invoice_item_id']" />
                      </td>
                    </tr>
                    <tr v-if="!loadedInvoiceData.items || loadedInvoiceData.items.length === 0">
                      <td colspan="8" class="px-6 py-4 text-center text-gray-500">لا توجد بنود في الفاتورة الأصلية.</td>
                    </tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200">
                <Link :href="route('sales-returns.index')" class="ml-4">
                  <SecondaryButton type="button">
                    إلغاء
                  </SecondaryButton>
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing || form.items.length === 0">
                  تسجيل المرتجع
                </PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>