<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'; // <-- استخدام AuthenticatedLayout
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import Swal from "sweetalert2"; // افترض وجود هذا المكون

// استقبال بيانات المورد الحالي
const props = defineProps({
  supplier: Object,
});

// استخدام useForm وتهيئته ببيانات المورد الحالية
const form = useForm({
  _method: 'PUT', // مهم للتحديث
  name: props.supplier.name,
  contact_person: props.supplier.contact_person ?? '',
  email: props.supplier.email ?? '',
  phone: props.supplier.phone ?? '',
  address: props.supplier.address ?? '',
  vat_number: props.supplier.vat_number ?? '',
  notes: props.supplier.notes ?? '',
  is_active: Boolean(props.supplier.is_active),
});

// دالة إرسال الفورم
const submit = () => {

  form.put(route('suppliers.update', props.supplier.id), {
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
  <Head :title="'تعديل المورد: ' + form.name"/>

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تعديل المورد: {{ form.name }}
      </h2>
    </template>
    <div class="py-12">
      <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <div>
                  <div class="mb-4">
                    <InputLabel for="name" value="اسم المورد/الشركة" required/>
                    <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus
                               :class="{ 'border-red-500': form.errors.name }"/>
                    <InputError class="mt-2" :message="form.errors.name"/>
                  </div>

                  <div class="mb-4">
                    <InputLabel for="contact_person" value="اسم جهة الاتصال/المسؤول" optional/>
                    <TextInput id="contact_person" v-model="form.contact_person" type="text" class="mt-1 block w-full"
                               :class="{ 'border-red-500': form.errors.contact_person }"/>
                    <InputError class="mt-2" :message="form.errors.contact_person"/>
                  </div>

                  <div class="mb-4">
                    <InputLabel for="phone" value="الهاتف" optional/>
                    <TextInput id="phone" v-model="form.phone" type="text" class="mt-1 block w-full"
                               :class="{ 'border-red-500': form.errors.phone }"/>
                    <InputError class="mt-2" :message="form.errors.phone"/>
                  </div>

                  <div class="mb-4">
                    <InputLabel for="email" value="البريد الإلكتروني" optional/>
                    <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full"
                               :class="{ 'border-red-500': form.errors.email }"/>
                    <InputError class="mt-2" :message="form.errors.email"/>
                  </div>


                </div>
                <div>
                  <div class="mb-4">
                    <InputLabel for="vat_number" value="الرقم الضريبي/السجل التجاري" optional/>
                    <TextInput id="vat_number" v-model="form.vat_number" type="text" class="mt-1 block w-full"
                               :class="{ 'border-red-500': form.errors.vat_number }"/>
                    <InputError class="mt-2" :message="form.errors.vat_number"/>
                  </div>

                  <div class="mb-4">
                    <InputLabel for="address" value="العنوان" optional/>
                    <TextareaInput id="address" v-model="form.address" rows="3" class="mt-1 block w-full"
                                   :class="{ 'border-red-500': form.errors.address }"/>
                    <InputError class="mt-2" :message="form.errors.address"/>
                  </div>

                  <div class="mb-4">
                    <InputLabel for="notes" value="ملاحظات" optional/>
                    <TextareaInput id="notes" v-model="form.notes" rows="3" class="mt-1 block w-full"
                                   :class="{ 'border-red-500': form.errors.notes }"/>
                    <InputError class="mt-2" :message="form.errors.notes"/>
                  </div>

                  <div class="block mt-6 mb-4">
                    <label class="flex items-center">
                      <Checkbox name="is_active" v-model:checked="form.is_active"/>
                      <span class="ml-2 text-sm text-gray-600">المورد نشط</span>
                    </label>
                    <InputError class="mt-2" :message="form.errors.is_active"/>
                  </div>
                </div>
              </div>
              <div class="flex items-center justify-end mt-6 pt-6 border-t border-gray-200">
                <Link :href="route('suppliers.index')" class="ml-4">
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