<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

// --- استيراد المكونات ---
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import DangerButton from '@/Components/DangerButton.vue'; // زر لحذف البند
import Swal from "sweetalert2";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  warehouses: Array,
  customers: Array, // لاحقاً
  medicinesForSelect: Array, // قائمة الأدوية الأولية للاختيار
  errors: Object,
});

// --- تهيئة فورم Inertia ---
const form = useForm({
  invoice_date: new Date().toISOString().slice(0, 10), // تاريخ اليوم افتراضي
  warehouse_id: null, // يجب اختياره
  customer_id: null, // اختياري
  notes: '',
  discount_amount: 0, // مبدئياً
  tax_amount: 0,      // مبدئياً
  items: [], // مصفوفة فارغة لبنود الأدوية
});

// --- دالة لإضافة بند دواء جديد للمصفوفة ---
const addItem = () => {
  form.items.push({
    unique_key: Date.now() + Math.random(), // مفتاح فريد مؤقت
    medicine_id: null,
    quantity: 1, // كمية افتراضية
    // السعر والمجموع سيتم تحديدهما بواسطة الـ backend بناءً على المخزون المتاح (FEFO)
  });
};

// --- دالة لحذف بند دواء من المصفوفة ---
const removeItem = (index) => {
  form.items.splice(index, 1);
};

// --- دالة إرسال الفورم ---
const submit = () => {
  if (!form.warehouse_id) {
    Swal.fire({
      icon: 'warning',
      title: 'يرجى تحديد المخزن',
      showConfirmButton: false,
      timer: 2000
    })
    return
  }
  form.post(route('sales-invoices.store'), {
    preserveScroll: true, // للحفاظ على مكان السكرول عند وجود أخطاء
    onError: (formErrors) => {
      console.error('Stock Entry Form Errors:', formErrors);
      // الأخطاء ستعرض تلقائياً بجانب الحقول
    },
    onSuccess: () => {
      Swal.fire({
        icon: 'success',
        title: 'تم إنشاء الفاتورة بنجاح',
        showConfirmButton: false,
        timer: 1500
      })
    }
  });
};

// --- إضافة البند الأول تلقائياً عند تحميل الصفحة (اختياري) ---
// if (form.items.length === 0) {
//     addItem();
// }

</script>

<template>
  <Head title="فاتورة مبيعات جديدة" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إنشاء فاتورة مبيعات جديدة
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      إنشاء فاتورة مبيعات جديدة
    </h2>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 pb-6 border-b">
                <div>
                  <InputLabel for="invoice_date" value="تاريخ الفاتورة *" />
                  <TextInput id="invoice_date" v-model="form.invoice_date" type="date" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.invoice_date }" />
                  <InputError class="mt-2" :message="form.errors.invoice_date" />
                </div>

                <div>
                  <InputLabel for="warehouse_id" value="المخزن *" />
                  <select id="warehouse_id" v-model="form.warehouse_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" :class="{ 'border-red-500': form.errors.warehouse_id }">
                    <option :value="null">-- اختر المخزن --</option>
                    <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                      {{ warehouse.name }}
                    </option>
                  </select>
                  <InputError class="mt-2" :message="form.errors.warehouse_id" />
                </div>

                <div>
                  <InputLabel class="inline" for="customer_id" value="العميل " />
                  <Link :href="route('customers.create')" class="inline underline text-sm text-gray-600 hover:text-gray-900">إضافة عميل جديد</Link>
                  <v-select dir="rtl" placeholder="-- اختر العميل --" id="supplier_id" class="mt-1" v-model="form.customer_id" :options="customers" :reduce="customer => customer.id" label="name" :class="{ 'border-red-500': form.errors.customer_id }" />
<!--                  <select id="customer_id" v-model="form.customer_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" :class="{ 'border-red-500': form.errors.customer_id }">-->
<!--                    <option :value="null">&#45;&#45; بيع نقدي / اختر العميل &#45;&#45;</option>-->
<!--                  </select>-->
                  <InputError class="mt-2" :message="form.errors.customer_id" />
                </div>

                <div class="md:col-span-3">
                  <InputLabel for="notes" value="ملاحظات الفاتورة" />
                  <TextareaInput id="notes" v-model="form.notes" rows="2" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.notes }" />
                  <InputError class="mt-2" :message="form.errors.notes" />
                </div>
              </div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">بنود الفاتورة</h3>
              <InputError class="mb-2" :message="form.errors.items" />

              <div class="space-y-4">
                <div v-for="(item, index) in form.items" :key="item.unique_key" class="p-4 border rounded-md relative pb-12 bg-gray-50">
                  <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-5 gap-4">
                    <div class="md:col-span-3">
                      <InputLabel :for="'item_medicine_' + index" value="الدواء *" />
                      <v-select :id="'item_medicine_' + index" dir="rtl" placeholder="-- اختر الدواء --" :options="medicinesForSelect" :reduce="medicine => medicine.id" v-model="item.medicine_id" :class="{ 'border-red-500': form.errors['items.' + index + '.medicine_id'] }" style="direction: rtl; padding: 0.5rem; border: 1px solid #ccc; border-radius: 0.25rem; background-color: #fff;">
                        <template #option="{ trade_name, strength }">
                          {{ trade_name }} {{ strength ? '('+strength+')' : '' }}
                        </template>
                        <template #selected-option="{ trade_name, strength }">
                          {{ trade_name }} {{ strength ? '('+strength+')' : '' }}
                        </template>
                      </v-select>
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.medicine_id']" />
                    </div>

                    <div class="md:col-span-1">
                      <InputLabel :for="'item_quantity_' + index" value="الكمية المطلوبة *" />
                      <TextInput :id="'item_quantity_' + index" v-model.number="item.quantity" type="number" min="1" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.quantity'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.quantity']" />
                    </div>

                    <div class="md:col-span-1 flex items-end justify-center text-sm text-gray-500 pb-1">
                    </div>

                  </div>
                  <div class="absolute bottom-2 left-2">
                    <DangerButton type="button" @click="removeItem(index)">
                      حذف
                    </DangerButton>
                  </div>
                </div>
                <div v-if="form.items.length === 0" class="text-center text-gray-500 py-4 border rounded-md">
                  لم يتم إضافة أي بنود للفاتورة.
                </div>
              </div>

              <div class="mt-6">
                <SecondaryButton type="button" @click="addItem">
                  + إضافة بند
                </SecondaryButton>
              </div>
              <hr class="my-6">

              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <InputLabel for="discount_amount" value="مبلغ الخصم" />
                  <TextInput id="discount_amount" v-model.number="form.discount_amount" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors.discount_amount }" />
                  <InputError class="mt-1" :message="form.errors.discount_amount" />
                </div>
                <div>
                  <InputLabel for="tax_amount" value="مبلغ الضريبة" />
                  <TextInput id="tax_amount" v-model.number="form.tax_amount" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors.tax_amount }" />
                  <InputError class="mt-1" :message="form.errors.tax_amount" />
                </div>
                <div class="flex items-end justify-end text-lg font-semibold">
                </div>
              </div>
              <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200">
                <Link :href="route('sales-invoices.index')" class="ml-4">
                  <SecondaryButton type="button">
                    إلغاء
                  </SecondaryButton>
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing || form.items.length === 0">
                  إنشاء الفاتورة
                </PrimaryButton>
              </div>
              <div v-if="form.errors.general" class="mt-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
                {{ form.errors.general }}
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>