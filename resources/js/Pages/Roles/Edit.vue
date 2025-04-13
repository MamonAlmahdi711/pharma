<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue'; // <-- إضافة ref, computed, onMounted, watch
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import Swal from "sweetalert2";

// --- استقبال البيانات ---
const props = defineProps({
  role: { type: Object, required: true },
  permissions: { type: Object, required: true }, // الصلاحيات المجمعة والمترجمة
  rolePermissions: { type: Array, required: true }, // أسماء الصلاحيات الحالية
  errors: Object,
});

// --- تهيئة الفورم ---
const form = useForm({
  _method: 'PUT',
  name: props.role.name,
  permissions: props.rolePermissions, // <-- تهيئة بالصلاحيات الحالية
});

// --- حالة المجموعات المفتوحة/المغلقة ---
const expandedGroups = ref({});
const initializeExpandedGroups = () => {
  const initialState = {};
  for (const groupName in props.permissions) {
    initialState[groupName] = true; // Default to expanded
  }
  expandedGroups.value = initialState;
};
onMounted(initializeExpandedGroups);
watch(() => props.permissions, initializeExpandedGroups, { deep: true });
const toggleGroup = (groupName) => {
  expandedGroups.value[groupName] = !expandedGroups.value[groupName];
};

// --- التحقق وتحديد الكل للمجموعة ---
const areAllSelectedInGroup = (groupName) => {
  if (!props.permissions[groupName]) return false;
  const groupPermNames = props.permissions[groupName].map(p => p.name);
  return groupPermNames.every(name => form.permissions.includes(name));
};
const toggleSelectAllGroup = (groupName, event) => {
  if (!props.permissions[groupName]) return;
  const groupPermNames = props.permissions[groupName].map(p => p.name);
  const shouldSelect = event.target.checked;
  if (shouldSelect) {
    groupPermNames.forEach(name => { if (!form.permissions.includes(name)) form.permissions.push(name); });
  } else {
    form.permissions = form.permissions.filter(name => !groupPermNames.includes(name));
  }
};

// --- دالة الإرسال ---
const submit = () => {
  form.put(route('roles.update', props.role.id), {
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

// --- التحقق من دور Admin ---
const isAdminRole = computed(() => props.role.name.toLowerCase() === 'admin');

</script>

<template>
  <Head :title="'تعديل الدور: ' + form.name" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        تعديل الدور: {{ form.name }}
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      تعديل الدور: {{ form.name }}
    </h2>
    <div class="py-12">
      <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="mb-6">
                <InputLabel for="name" value="اسم الدور" required />
                <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus :disabled="isAdminRole" :class="{ 'border-red-500': form.errors.name, 'bg-gray-100 cursor-not-allowed': isAdminRole }" />
                <InputError class="mt-2" :message="form.errors.name" />
                <p v-if="isAdminRole" class="text-xs text-red-500 mt-1">لا يمكن تعديل اسم دور المدير.</p>
              </div>

              <div class="mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-2">الصلاحيات الممنوحة لهذا الدور</h3>
                <InputError class="mb-2" :message="form.errors.permissions" />
                <div class="border rounded-md max-h-[50vh] overflow-y-auto">
                  <div v-for="(groupPermissions, groupName) in permissions" :key="groupName" class="border-b last:border-b-0">
                    <div @click="toggleGroup(groupName)" class="flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 cursor-pointer">
                      <div class="flex items-center">
                        <Checkbox
                            :id="'group-select-all-' + groupName.replace(/\s+/g, '-')"
                            :checked="areAllSelectedInGroup(groupName)"
                            @change="toggleSelectAllGroup(groupName, $event)"
                            @click.stop
                            class="ml-2"
                        />
                        <h4 class="font-semibold text-gray-700">{{ groupName }}</h4>
                      </div>
                      <span class="text-gray-500 transition-transform duration-200" :class="{ 'rotate-180': !expandedGroups[groupName] }">
                                                 <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                            </span>
                    </div>
                    <div v-if="expandedGroups[groupName]" class="p-4 pl-8">
                      <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-2 gap-x-4">
                        <div v-for="permission in groupPermissions" :key="permission.name">
                          <label class="flex items-center space-x-2 space-x-reverse py-1 rounded hover:bg-gray-50 cursor-pointer">
                            <Checkbox
                                v-model:checked="form.permissions"
                                :value="permission.name"
                                class="ml-2"
                            />
                            <span class="text-sm">{{ permission.label_ar }}</span>
                          </label>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="flex items-center justify-end mt-6 pt-4 border-t">
                <Link :href="route('roles.index')" class="ml-4"><SecondaryButton type="button">إلغاء</SecondaryButton></Link>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">حفظ التعديلات</PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>