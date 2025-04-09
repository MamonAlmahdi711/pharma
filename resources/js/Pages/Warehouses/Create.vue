<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue'; // مكون لعرض الأخطاء (قد تحتاج لإنشائه أو تعديله)
import InputLabel from '@/Components/InputLabel.vue'; // مكون لعنوان الحقل
import PrimaryButton from '@/Components/PrimaryButton.vue'; // مكون للزر الرئيسي
import TextInput from '@/Components/TextInput.vue';     // مكون حقل الإدخال
import Checkbox from '@/Components/Checkbox.vue';       // مكون مربع الاختيار
import Swal from 'sweetalert2';
import SecondaryButton from "@/Components/SecondaryButton.vue";
import TextareaInput from "@/Components/TextareaInput.vue";

// --- تهيئة الفورم ---
const form = useForm({
  name: '',
  location: '',
  is_active: true, // القيمة الافتراضية
});

// دالة لإرسال الفورم
const submit = () => {
    // إرسال طلب POST إلى المسار 'medicines.store' مع بيانات الفورم
    form.post(route('warehouses.store'), {
        // onFinish: () => form.reset(), // اختياري: إعادة تعيين الفورم بعد الإرسال الناجح
        onSuccess: () => {
            Swal.fire({
                icon: 'success',
                title: 'تمت الاضافة بنجاح',
                showConfirmButton: false,
                timer: 1500
            });
        },
    });
};
</script>
<template>
  <Head title="إضافة مخزن جديد" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إضافة مخزن جديد
      </h2>
    </template>
    <div class="py-12">
      <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="mb-4">
                <InputLabel for="name" value="اسم المخزن" required/>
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

              <div class="mb-4">
                <InputLabel for="location" value="الموقع" optional/>
                <TextareaInput id="location"
                               v-model="form.location"
                               rows="3"
                               class="mt-1 block w-full"
                               :class="{ 'border-red-500': form.errors.location }"
                />
                <InputError class="mt-2" :message="form.errors.location" />
              </div>

              <div class="block mt-4 mb-6">
                <label class="flex items-center">
                  <Checkbox name="is_active" v-model:checked="form.is_active" />
                  <span class="ml-2 text-sm text-gray-600">المخزن نشط</span>
                </label>
                <InputError class="mt-2" :message="form.errors.is_active" />
              </div>

              <div class="flex items-center justify-end mt-4 pt-4 border-t">
                <Link :href="route('warehouses.index')" class="ml-4">
                  <SecondaryButton type="button">
                    إلغاء
                  </SecondaryButton>
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                  حفظ المخزن
                </PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
<style scoped>

</style>
