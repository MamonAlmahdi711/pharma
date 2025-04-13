<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, router, usePage} from '@inertiajs/vue3';
import { computed } from 'vue';
import Pagination from '@/Components/Pagination.vue'; // <-- مكون التنقل
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Swal from "sweetalert2";
import { TrashIcon } from "@heroicons/vue/24/outline/index.js";

// --- استقبال بيانات المستخدمين (مع الأدوار) ---
const props = defineProps({
  users: Object, // <-- كائن Pagination يتضمن users.data و users.links
});

// --- للتعامل مع رسائل الحالة ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);
const errorMessage = computed(() => page.props.errors?.general);

const deleteUser = (id) => {
  Swal.fire({
    title: 'هل تريد حذف هذا المستخدم؟',
    showDenyButton: true,
    confirmButtonText: 'نعم',
    denyButtonText: `لا`,
    icon: 'warning',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('users.destroy', id), {
        preserveScroll: true,
        onSuccess: () => {
          Swal.fire('تم حذف المستخدم بنجاح', '', 'success');
        },
        onError: (errors = errorMessage) => {
          Swal.fire({
            icon: 'error',
            title: 'حدث خطاء في حذف المستخدم',
            text: JSON.stringify(errors).split(/["{}:genral]/).join(''),
            showConfirmButton: true,
            confirmButtonText: 'موافق'
          });
        }
      })
    }
  })
}

</script>

<template>
  <Head title="إدارة المستخدمين" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          إدارة المستخدمين
        </h2>
        <Link :href="route('users.create')">
          <PrimaryButton type="button">
            + إضافة مستخدم جديد
          </PrimaryButton>
        </Link>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدارة المستخدمين
      </h2>
      <Link :href="route('users.create')">
        <PrimaryButton type="button">
          + إضافة مستخدم جديد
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
            <div v-if="errorMessage" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
              {{ errorMessage }}
            </div>

            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسم</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">البريد الإلكتروني</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الأدوار</th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="user in users.data" :key="user.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ user.name }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">{{ user.email }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                    <div v-if="user.roles?.length > 0" class="flex flex-wrap gap-1">
                                                <span v-for="role in user.roles" :key="role.id"
                                                      class="px-2 py-0.5 text-xs font-semibold leading-4 rounded-full bg-indigo-100 text-indigo-800">
                                                    {{ role.name }}
                                                </span>
                    </div>
                    <span v-else>-</span>
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('users.edit', user.id)">
                      <SecondaryButton type="button" class="px-3 py-1 text-xs">
                        تعديل
                      </SecondaryButton>
                    </Link>
                    <TrashIcon @click="deleteUser(user.id)" class="inline-block mr-2 h-5 w-5 cursor-pointer text-red-500 hover:text-red-700" />
                  </td>
                </tr>
                <tr v-if="users.data.length === 0">
                  <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    لا يوجد مستخدمون لعرضهم (باستثناء حسابك الحالي).
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <Pagination class="mt-6" :links="users.links" />
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>