<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue'; // <-- إضافة ref, computed, onMounted, watch
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Checkbox from '@/Components/Checkbox.vue';
import { ChevronDownIcon } from "@heroicons/vue/24/outline/index.js";
import Swal from "sweetalert2";

// --- استقبال الصلاحيات ---
const props = defineProps({
  permissions: { type: Object, required: true },
  errors: Object,
});

// --- تهيئة الفورم ---
const form = useForm({
  name: '',
  permissions: [], // مصفوفة أسماء الصلاحيات المختارة
});

// --- حالة محلية لتتبع المجموعات المفتوحة/المغلقة ---
const expandedGroups = ref({});

// --- دالة لتهيئة حالة المجموعات (كلها مفتوحة افتراضياً) ---
const initializeExpandedGroups = () => {
  const initialState = {};
  for (const groupName in props.permissions) {
    initialState[groupName] = true; // Default to expanded
  }
  expandedGroups.value = initialState;
};

// تهيئة الحالة عند تحميل المكون وعند تغير قائمة الصلاحيات (نادر)
onMounted(initializeExpandedGroups);
watch(() => props.permissions, initializeExpandedGroups, { deep: true });

// --- دالة لفتح/إغلاق مجموعة ---
const toggleGroup = (groupName) => {
  expandedGroups.value[groupName] = !expandedGroups.value[groupName];
};

// --- دالة للتحقق مما إذا كانت كل صلاحيات المجموعة محددة ---
// تستخدم لتحديد حالة checkbox المجموعة (محدد أم لا)
const areAllSelectedInGroup = (groupName) => {
  if (!props.permissions[groupName]) return false;
  const groupPermNames = props.permissions[groupName].map(p => p.name);
  // هل كل اسم صلاحية في هذه المجموعة موجود في form.permissions؟
  return groupPermNames.every(name => form.permissions.includes(name));
};

// --- دالة لتحديد/إلغاء تحديد كل صلاحيات المجموعة ---
const toggleSelectAllGroup = (groupName, event) => {
  if (!props.permissions[groupName]) return;
  const groupPermNames = props.permissions[groupName].map(p => p.name);
  const shouldSelect = event.target.checked;

  if (shouldSelect) {
    // أضف كل صلاحيات المجموعة إلى form.permissions (بدون تكرار)
    groupPermNames.forEach(name => {
      if (!form.permissions.includes(name)) {
        form.permissions.push(name);
      }
    });
  } else {
    // أزل كل صلاحيات المجموعة من form.permissions
    form.permissions = form.permissions.filter(name => !groupPermNames.includes(name));
  }
};

// --- دالة الإرسال ---
const submit = () => {
  form.post(route('roles.store'), {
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
  <Head title="إضافة دور جديد" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إضافة دور جديد
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      إضافة دور جديد
    </h2>
    <div class="py-12">
      <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <div v-if="form.errors.general" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
              {{ form.errors.general }}
            </div>

            <form @submit.prevent="submit">
              <div class="mb-6">
                <InputLabel for="name" value="اسم الدور" required />
                <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus placeholder="مثال: مدير المبيعات" :class="{ 'border-red-500': form.errors.name }" />
                <InputError class="mt-2" :message="form.errors.name" />
                <p class="text-xs text-gray-500 mt-1">يفضل استخدام اسم بسيط بدون مسافات للدور.</p>
              </div>

              <div class="mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-2">الصلاحيات الممنوحة لهذا الدور</h3>
                <InputError class="mb-2" :message="form.errors.permissions" />

                <div class="border rounded-md max-h-[50vh] overflow-y-auto">
                  <div v-for="(groupPermissions, groupName) in permissions" :key="groupName" class="border-b last:border-b-0">
                    <div
                        @click="toggleGroup(groupName)"
                        class="flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 cursor-pointer"
                    >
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
                      <span class="text-black transition-transform duration-200" :class="{ 'rotate-180': !expandedGroups[groupName] }">
                                                <ChevronDownIcon class="w-4 h-4" />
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
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">حفظ الدور</PrimaryButton>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>