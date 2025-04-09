<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, router, usePage} from '@inertiajs/vue3';
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Swal from "sweetalert2";
import DangerButton from "@/Components/DangerButton.vue"; // لاستخدامه في زر التعديل

// --- استقبال بيانات المخازن ---
const props = defineProps({
  warehouses: Object, // كائن pagination
});

// --- للتعامل مع رسائل الحالة (flash messages) ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);
const errorMessage = computed(() => page.props.errors?.general);

// دالة لحذف المخزن
const deleteWarehouse = (warehouseId) => {
  Swal.fire({
    title: 'هل تريد حذف المخزن؟',
    text: 'لا يمكنك التراجع عن هذا الاجراء',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#3085d6',
    cancelButtonColor: '#d33',
    confirmButtonText: 'نعم، حذف المخزن',
    cancelButtonText: 'إلغاء',
    reverseButtons: true
  }).then(result => {
    if (result.isConfirmed) {
      router.delete(route('warehouses.destroy', warehouseId), {
        preserveScroll: true, // للحفاظ على مكان السكرول بعد الحذف
        onSuccess: () => {
          Swal.fire({
            icon: 'success',
            title: 'تم حذف المخزن بنجاح',
            showConfirmButton: false,
            timerProgressBar: true,
            timer: 1500
          })
        },
        onError: (errors = errorMessage) => {
          // يمكنك التعامل مع الأخطاء هنا
          console.error('Error deleting warehouse:', errors);
          Swal.fire({
            icon: 'error',
            title: 'خطاء في حذف المخزن',
            text: JSON.stringify(errors).split(/["{}:genral]/).join(''),
            showConfirmButton: false,
            timerProgressBar: true,
            timer: 5000
          })
        }
      });
    }
  });
};
</script>

<template>
  <Head title="المخازن" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          إدارة المخازن
        </h2>
        <Link :href="route('warehouses.create')">
          <PrimaryButton type="button">
            + إضافة مخزن جديد
          </PrimaryButton>
        </Link>
      </div>
    </template>

    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدارة المخازن
      </h2>
    </div>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">

            <div v-if="successMessage" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
              {{ successMessage }}
            </div>

            <div class="mb-4 flex justify-end">
              <Link :href="route('warehouses.create')">
                <PrimaryButton type="button">
                  + إضافة مخزن جديد
                </PrimaryButton>
              </Link>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">اسم المخزن</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">الموقع</th>
                  <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="warehouse in warehouses.data" :key="warehouse.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ warehouse.name }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden sm:table-cell">{{ warehouse.location ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-center">
                                            <span :class="[
                                                'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                                warehouse.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                            ]">
                                                {{ warehouse.is_active ? 'نشط' : 'غير نشط' }}
                                            </span>
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('warehouses.edit', warehouse.id)">
                      <SecondaryButton type="button" class="ml-2 px-3 py-1 text-xs">
                        تعديل
                      </SecondaryButton>
                    </Link>
                    <DangerButton @click="deleteWarehouse(warehouse.id)">
                      حذف
                    </DangerButton>
                  </td>
                </tr>
                <tr v-if="warehouses.data.length === 0">
                  <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    لا توجد مخازن لعرضها.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>

            <div v-if="warehouses.links.length > 3" class="mt-4 flex justify-center">
              <div class="flex flex-wrap -mb-1">
                <template v-for="(link, key) in warehouses.links" :key="key">
                  <div v-if="link.url === null" class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded" v-html="link.label" />
                  <Link v-else class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500" :class="{ 'bg-blue-700 text-white': link.active }" :href="link.url" v-html="link.label" preserve-scroll="true" />
                </template>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>