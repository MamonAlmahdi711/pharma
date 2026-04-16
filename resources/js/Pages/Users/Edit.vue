<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import Swal from "sweetalert2";

// --- استقبال بيانات المستخدم والأدوار ---
const props = defineProps({
  userToEdit: { type: Object, required: true }, // بيانات المستخدم للتعديل
  roles: { type: Array, default: () => [] },      // كل الأدوار المتاحة
  userRoles: { type: Array, default: () => [] },  // أسماء الأدوار الحالية للمستخدم
  errors: Object,
});

// --- تهيئة الفورم ببيانات المستخدم الحالية ---
const form = useForm({
  _method: 'PUT', // مهم للتحديث
  name: props.userToEdit.name,
  email: props.userToEdit.email,
  password: '', // اترك كلمة المرور فارغة مبدئياً
  password_confirmation: '',
  roles: props.userRoles, // تهيئة بالأدوار الحالية
});

// --- دالة الإرسال ---
const submit = () => {
  form.put(route('users.update', props.userToEdit.id), {
    onFinish: () => {
      form.reset('password', 'password_confirmation');
    },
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
  <Head :title="'تعديل المستخدم: ' + form.name"/>

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تعديل المستخدم: {{ form.name }}
      </h2>
    </template>
    <div class="py-12">
      <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <div v-if="form.errors.general" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
              {{ form.errors.general }}
            </div>

            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                  <InputLabel for="name" value="الاسم الكامل *"/>
                  <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus
                             autocomplete="name" :class="{ 'border-red-500': form.errors.name }"/>
                  <InputError class="mt-2" :message="form.errors.name"/>
                </div>

                <div class="md:col-span-2">
                  <InputLabel for="email" value="البريد الإلكتروني *"/>
                  <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required
                             autocomplete="username" :class="{ 'border-red-500': form.errors.email }"/>
                  <InputError class="mt-2" :message="form.errors.email"/>
                </div>

                <div>
                  <InputLabel for="password" value="كلمة المرور الجديدة"/>
                  <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full"
                             autocomplete="new-password" :class="{ 'border-red-500': form.errors.password }"/>
                  <InputError class="mt-2" :message="form.errors.password"/>
                  <p class="text-xs text-gray-500 mt-1">اتركه فارغاً للحفاظ على كلمة المرور الحالية.</p>
                </div>

                <div>
                  <InputLabel for="password_confirmation" value="تأكيد كلمة المرور الجديدة"/>
                  <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password"
                             class="mt-1 block w-full" autocomplete="new-password"
                             :class="{ 'border-red-500': form.errors.password_confirmation }"/>
                  <InputError class="mt-2" :message="form.errors.password_confirmation"/>
                </div>

                <div class="md:col-span-2 mt-4">
                  <h3 class="text-lg font-medium text-gray-900 mb-2">الأدوار</h3>
                  <InputError class="mb-2" :message="form.errors.roles"/>
                  <div class="space-y-2 border rounded-md p-4 max-h-60 overflow-y-auto">
                    <div v-if="roles.length === 0" class="text-gray-500 text-sm">لا توجد أدوار معرفة حالياً.</div>
                    <div v-for="role in roles" :key="role.id">
                      <label
                          class="flex items-center space-x-2 space-x-reverse px-2 py-1 rounded hover:bg-gray-100 cursor-pointer">
                        <Checkbox
                            v-model:checked="form.roles"
                        :value="role.name"
                        :id="'role-' + role.id"
                        />
                        <span class="text-sm" :for="'role-' + role.id">{{ role.name === 'Admin' ? 'مدير النظام' : role.name === 'Pharmacist' ? 'موظف' : 'أمين مخازن'}}</span>
                      </label>
                    </div>
                  </div>
                </div>

              </div>

              <div class="flex items-center justify-end mt-6 pt-6 border-t">
                <Link :href="route('users.index')" class="ml-4">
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