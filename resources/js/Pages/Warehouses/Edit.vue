<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Swal from "sweetalert2";
import TextareaInput from "@/Components/TextareaInput.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";

// --- استقبال بيانات المخزن الحالي ---
const props = defineProps({
  warehouse: Object,
});

// --- تهيئة الفورم ببيانات المخزن الحالي ---
const form = useForm({
  _method: 'PUT', // مهم للتحديث
  name: props.warehouse.name,
  location: props.warehouse.location ?? '',
  is_active: Boolean(props.warehouse.is_active), // تحويل لقيمة منطقية
});


// دالة لإرسال الفورم
const submit = () => {
    // إرسال طلب PUT إلى المسار 'medicines.update' مع بيانات الفورم ومعرف الدواء
    form.put(route('warehouses.update', props.warehouse.id), {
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
  <Head :title="'تعديل المخزن: ' + form.name" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تعديل المخزن: {{ form.name }}
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      تعديل المخزن: {{ form.name }}
    </h2>
    <div class="py-12">
      <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="mb-4">
                <InputLabel for="name" value="اسم المخزن *" />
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
                <InputLabel for="location" value="الموقع" />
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
                <p v-if="!form.is_active && warehouse.stock_items_exists" class="mt-2 text-xs text-yellow-700 bg-yellow-100 p-2 rounded">
                  تحذير: سيتم تعطيل المخزن ولكن لا يزال يحتوي على بنود مخزون مرتبطة به.
                </p>
              </div>

              <div class="flex items-center justify-end mt-4 pt-4 border-t">
                <Link :href="route('warehouses.index')" class="ml-4">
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