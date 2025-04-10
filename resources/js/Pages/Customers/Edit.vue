<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import Swal from "sweetalert2";

// --- استقبال بيانات العميل الحالي ---
const props = defineProps({
  customer: Object,
});

// --- تهيئة الفورم ببيانات العميل الحالي ---
const form = useForm({
  _method: 'PUT',
  name: props.customer.name,
  phone: props.customer.phone ?? '',
  email: props.customer.email ?? '',
  address: props.customer.address ?? '',
  customer_type: props.customer.customer_type ?? null,
  notes: props.customer.notes ?? '',
  is_active: Boolean(props.customer.is_active),
});

// دالة إرسال الفورم
const submit = () => {

  form.put(route('customers.update', props.customer.id), {
    onSuccess: () => {
      // استخدام SweetAlert2 لعرض رسالة نجاح
      Swal.fire({
        icon: 'success',
        title: 'تم التعديل بنجاح',
        showConfirmButton: false,
        timer: 1500
      });
    }
  });

};
</script>

<template>
  <Head :title="'تعديل العميل: ' + form.name" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تعديل العميل: {{ form.name }}
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      تعديل العميل: {{ form.name }}
    </h2>
    <div class="py-12">
      <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                  <InputLabel for="name" value="اسم العميل *" />
                  <TextInput
                      id="name"
                      v-model="form.name"
                      type="text"
                      class="mt-1 block w-full"
                      required
                      autofocus
                      :class="{ 'border-red-500': form.errors.name }"
                  />
                  <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                  <InputLabel for="phone" value="الهاتف" />
                  <TextInput
                      id="phone"
                      v-model="form.phone"
                      type="text"
                      class="mt-1 block w-full"
                      :class="{ 'border-red-500': form.errors.phone }"
                  />
                  <InputError class="mt-2" :message="form.errors.phone" />
                </div>

                <div>
                  <InputLabel for="email" value="البريد الإلكتروني" />
                  <TextInput
                      id="email"
                      v-model="form.email"
                      type="email"
                      class="mt-1 block w-full"
                      :class="{ 'border-red-500': form.errors.email }"
                  />
                  <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div class="md:col-span-2">
                  <InputLabel for="address" value="العنوان" />
                  <TextareaInput
                      id="address"
                      v-model="form.address"
                      rows="3"
                      class="mt-1 block w-full"
                      :class="{ 'border-red-500': form.errors.address }"
                  />
                  <InputError class="mt-2" :message="form.errors.address" />
                </div>

                <div>
                  <InputLabel for="customer_type" value="نوع العميل" />
                  <select id="customer_type" v-model="form.customer_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <option :value="null">-- اختر نوع العميل --</option>
                    <option value="فرد">فرد</option>
                    <option value="صيدلية">صيدلية</option>
                    <option value="مستشفى">مستشفى</option>
                    <option value="شركة">شركة</option>
                    <option value="أخرى">أخرى</option>
                  </select>
                  <InputError class="mt-2" :message="form.errors.customer_type" />
                </div>

                <div class="flex items-center mt-6">
                  <label class="flex items-center">
                    <Checkbox name="is_active" v-model:checked="form.is_active" />
                    <span class="ml-2 text-sm text-gray-600">العميل نشط</span>
                  </label>
                  <InputError class="mt-2" :message="form.errors.is_active" />
                </div>

                <div class="md:col-span-2">
                  <InputLabel for="notes" value="ملاحظات" />
                  <TextareaInput
                      id="notes"
                      v-model="form.notes"
                      rows="3"
                      class="mt-1 block w-full"
                      :class="{ 'border-red-500': form.errors.notes }"
                  />
                  <InputError class="mt-2" :message="form.errors.notes" />
                </div>

              </div>

              <div class="flex items-center justify-end mt-6 pt-6 border-t">
                <Link :href="route('customers.index')" class="ml-4">
                  <SecondaryButton type="button">
                    إلغاء
                  </SecondaryButton>
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                  حفظ التعديلات
                </PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>