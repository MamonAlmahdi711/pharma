<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, router, usePage} from '@inertiajs/vue3';
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Swal from "sweetalert2";
import { TrashIcon } from "@heroicons/vue/24/outline/index.js";

// --- استقبال بيانات الأدوار ---
// نفترض أن المتحكم يمرر مصفوفة roles تحتوي على id, name, permissions_count
const props = defineProps({
  roles: Array,
});

// --- للتعامل مع رسائل الحالة ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);
const errorMessage = computed(() => page.props.errors?.general);

const deleteRole = (id) => {
  Swal.fire({
    title: 'هل تريد حذف هذا الدور؟',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#3085d6',
    cancelButtonColor: '#d33',
    confirmButtonText: 'نعم, حذف',
    cancelButtonText: 'لا, انقر للازالة',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('roles.destroy', id), {
        preserveScroll: true,
        onSuccess: () => {
          Swal.fire({
            icon: 'success',
            title: 'تم حذف الدور بنجاح',
            showConfirmButton: false,
            timer: 1500
          });
        },
        onError: (errors = errorMessage) => {
          Swal.fire({
            icon: 'error',
            title: 'حدث خطاء في حذف الدور',
            text: JSON.stringify(errors).split(/["{}:genral]/).join(''),
            showConfirmButton: true,
            confirmButtonText: 'موافق'
          });
        }
      });
    }
  })
}

</script>

<template>
  <Head title="إدارة الأدوار" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          إدارة الأدوار والصلاحيات
        </h2>
        <Link :href="route('roles.create')">
          <PrimaryButton type="button">
            + إضافة دور جديد
          </PrimaryButton>
        </Link>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدارة الأدوار والصلاحيات
      </h2>
      <Link :href="route('roles.create')">
        <PrimaryButton type="button">
          + إضافة دور جديد
        </PrimaryButton>
      </Link>
    </div>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">

            <div v-if="successMessage" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
              {{ successMessage }}
            </div>

            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">اسم الدور</th>
                  <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">عدد الصلاحيات</th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="role in roles" :key="role.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ role.name }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 text-center">{{ role.permissions_count }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('roles.edit', role.id)">
                      <SecondaryButton type="button" class="px-3 py-1 text-xs">
                        تعديل الصلاحيات
                      </SecondaryButton>
                    </Link>
                      <TrashIcon @click="deleteRole(role.id)" class="inline-block mr-2 h-5 w-5 cursor-pointer text-red-500 hover:text-red-700" />
                  </td>
                </tr>
                <tr v-if="!roles || roles.length === 0">
                  <td colspan="3" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    لا توجد أدوار معرفة حالياً.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>