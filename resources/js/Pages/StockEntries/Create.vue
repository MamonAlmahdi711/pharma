<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
// import { ref } from 'vue'; // لاستخدام ref إذا احتجنا لحالة محلية إضافية
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
// --- استيراد المكونات ---
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Swal from "sweetalert2"; // زر لحذف البند

// --- استقبال البيانات من المتحكم ---
const props = defineProps({
  suppliers: Array,
  warehouses: Array,
  medicines: Array, // قائمة الأدوية الأولية
  errors: Object, // الأخطاء العامة أو أخطاء التحقق الأولية
});

// --- تهيئة فورم Inertia ---
const form = useForm({
  supplier_id: null,
  warehouse_id: null,
  entry_date: new Date().toISOString().slice(0, 10), // تاريخ اليوم افتراضي
  reference: '',
  notes: '',
  items: [], // مصفوفة فارغة لبنود الأدوية
});

// --- دالة لإضافة بند دواء جديد للمصفوفة ---
const addItem = () => {
  form.items.push({
    // unique_key يساعد Vue على تتبع العناصر في v-for بشكل أفضل
    unique_key: Date.now() + Math.random(), // مفتاح فريد مؤقت
    medicine_id: null,
    batch_number: '',
    expiry_date: null,
    quantity: 1, // كمية افتراضية
    cost_price: null,
    selling_price: null,
  });
};

// --- دالة لحذف بند دواء من المصفوفة ---
const removeItem = (index) => {
  form.items.splice(index, 1); // حذف العنصر من المصفوفة
};

// --- دالة إرسال الفورم ---
const submit = () => {
  form.post(route('stock-entries.store'), {
    // preserveScroll: true, // للحفاظ على مكان السكرول عند وجود أخطاء
    onError: (formErrors) => {
      console.error('Stock Entry Form Errors:', formErrors);
      // الأخطاء ستعرض تلقائياً بجانب الحقول
    },
    onSuccess: () => {
      Swal.fire({
        icon: 'success',
        title: 'تمت ألإضافة بنجاح',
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
  <Head title="إدخال مخزون جديد" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدخال مخزون جديد
      </h2>
    </template>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <div v-if="form.errors.general" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
              {{ form.errors.general }}
            </div>

            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 pb-6 border-b">
                <div>
                  <InputLabel for="supplier_id" value="المورد" required />
                  <v-select dir="rtl" placeholder="-- اختر المورد --" id="supplier_id" class="mt-1" v-model="form.supplier_id" :options="suppliers" :reduce="supplier => supplier.id" label="name" :class="{ 'border-red-500': form.errors.supplier_id }" />
                  <InputError class="mt-2" :message="form.errors.supplier_id" />
                </div>

                <div>
                  <InputLabel for="warehouse_id" value="المخزن" required />
                  <select id="warehouse_id" v-model="form.warehouse_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" :class="{ 'border-red-500': form.errors.warehouse_id }">
                    <option :value="null">-- اختر المخزن --</option>
                    <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                      {{ warehouse.name }}
                    </option>
                  </select>
                  <InputError class="mt-2" :message="form.errors.warehouse_id" />
                </div>

                <div>
                  <InputLabel for="entry_date" value="تاريخ الإدخال" required/>
                  <TextInput id="entry_date" v-model="form.entry_date" type="date" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.entry_date }" />
                  <InputError class="mt-2" :message="form.errors.entry_date" />
                </div>

                <div class="md:col-span-1">
                  <InputLabel for="reference" value="الرقم المرجعي (فاتورة الشراء من المورد)" optional/>
                  <TextInput id="reference" v-model="form.reference" type="text" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.reference }" />
                  <InputError class="mt-2" :message="form.errors.reference" />
                </div>

                <div class="md:col-span-2">
                  <InputLabel for="notes" value="ملاحظات" optional/>
                  <TextareaInput id="notes" v-model="form.notes" rows="1" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.notes }" />
                  <InputError class="mt-2" :message="form.errors.notes" />
                </div>
              </div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">بنود الأدوية</h3>
              <InputError class="mb-2" :message="form.errors.items" />

              <div class="space-y-4">
                <div v-for="(item, index) in form.items" :key="item.unique_key" class="p-4 border rounded-md relative pb-12">
                  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                    <div class="lg:col-span-2">
                      <InputLabel :for="'item_medicine_' + index" value="الدواء" required/>
                      <v-select dir="rtl" placeholder="-- اختر الدواء --" :id="'item_medicine_' + index" :options="medicines" :reduce="medicine => medicine.id" label="trade_name" v-model="item.medicine_id" :class="{ 'border-red-500': form.errors['items.' + index + '.medicine_id'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.medicine_id']" />
                    </div>
                    <div>
                      <InputLabel :for="'item_batch_' + index" value="رقم التشغيلة" optional/>
                      <TextInput :id="'item_batch_' + index" v-model="item.batch_number" type="text" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.batch_number'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.batch_number']" />
                    </div>
                    <div>
                      <InputLabel :for="'item_expiry_' + index" value="تاريخ الانتهاء" required/>
                      <TextInput :id="'item_expiry_' + index" v-model="item.expiry_date" type="date" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.expiry_date'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.expiry_date']" />
                    </div>
                    <div>
                      <InputLabel :for="'item_quantity_' + index" value="الكمية" required />
                      <TextInput :id="'item_quantity_' + index" v-model.number="item.quantity" type="number" min="1" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.quantity'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.quantity']" />
                    </div>
                    <div>
                      <InputLabel :for="'item_cost_' + index" value="سعر التكلفة" />
                      <TextInput :id="'item_cost_' + index" v-model.number="item.cost_price" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.cost_price'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.cost_price']" />
                    </div>
                    <div>
                      <InputLabel :for="'item_selling_' + index" value="سعر البيع" required />
                      <TextInput :id="'item_selling_' + index" v-model.number="item.selling_price" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" :class="{ 'border-red-500': form.errors['items.' + index + '.selling_price'] }" />
                      <InputError class="mt-1" :message="form.errors['items.' + index + '.selling_price']" />
                    </div>
                  </div>
                  <div class="absolute bottom-2 left-2">
                    <DangerButton type="button" @click="removeItem(index)">
                      حذف البند
                    </DangerButton>
                  </div>
                </div>
                <div v-if="form.items.length === 0" class="text-center text-gray-500 py-4">
                  لم يتم إضافة أي بنود أدوية. الرجاء الضغط على "إضافة بند".
                </div>
              </div>

              <div class="mt-6">
                <SecondaryButton type="button" @click="addItem">
                  + إضافة بند دواء
                </SecondaryButton>
              </div>
              <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200">
                <Link :href="route('stock-entries.index')" class="ml-4">
                  <SecondaryButton type="button">
                    إلغاء
                  </SecondaryButton>
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing || form.items.length === 0">
                  إدخال المخزون
                </PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>