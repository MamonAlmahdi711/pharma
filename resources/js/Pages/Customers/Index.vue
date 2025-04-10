<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, router, usePage} from '@inertiajs/vue3';
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Swal from "sweetalert2";

// --- استقبال بيانات العملاء ---
const props = defineProps({
  customers: Object, // كائن pagination
});

// --- للتعامل مع رسائل الحالة ---
const page = usePage();
const successMessage = computed(() => page.props.flash?.success);
const errorMessage = computed(() => page.props.errors?.general); // لعرض أي أخطاء عامة

// دالة لحذف المورد
const deleteCustomer = (supplierId) => {
  Swal.fire({
    title: 'هل أنت متأكد من حذف هذا العميل؟',
    text: 'لا يمكنك التراجع عن هذا الاجراء',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: 'rgba(41,41,41)',
    cancelButtonColor: '#d33',
    confirmButtonText: 'نعم، حذف المورد',
    cancelButtonText: 'الغاء',
    reverseButtons: true
  }).then(result => {
    if (result.isConfirmed) {
      router.delete(route('customers.destroy', supplierId), {
        preserveScroll: true, // للحفاظ على مكان السكرول بعد الحذف
        onSuccess: () => {
          Swal.fire({
            icon: 'success',
            title: 'تم حذف الدواء بنجاح',
            showConfirmButton: false,
            timerProgressBar: true,
            timer: 1500
          })
        },
        onError: (errors) => {
          // يمكنك التعامل مع الأخطاء هنا
          console.error('Error deleting medicine:', errors);
          Swal.fire({
            icon: 'error',
            title: 'حدث خطاء في حذف المورد',
            text: errors,
            showConfirmButton: false,
            timerProgressBar: true,
            timer: 3500
          })
        }
      });
    }
  })
};
</script>

<template>
  <Head title="العملاء" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          إدارة العملاء
        </h2>
        <Link :href="route('customers.create')">
          <PrimaryButton type="button">
            + إضافة عميل جديد
          </PrimaryButton>
        </Link>
      </div>
    </template>
    <div class="flex justify-between items-center">
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        إدارة العملاء
      </h2>
      <Link :href="route('customers.create')">
        <PrimaryButton type="button">
          + إضافة عميل جديد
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
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">اسم العميل</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">الهاتف</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">البريد الإلكتروني</th>
                  <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">نوع العميل</th>
                  <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                  <th scope="col" class="relative px-4 py-3">
                    <span class="sr-only">إجراءات</span>
                  </th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="customer in customers.data" :key="customer.id">
                  <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ customer.name }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden sm:table-cell">{{ customer.phone ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">{{ customer.email ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">{{ customer.customer_type ?? '-' }}</td>
                  <td class="px-4 py-4 whitespace-nowrap text-sm text-center">
                                            <span :class="[
                                                'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                                customer.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                            ]">
                                                {{ customer.is_active ? 'نشط' : 'غير نشط' }}
                                            </span>
                  </td>
                  <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                    <Link :href="route('customers.edit', customer.id)">
                      <SecondaryButton type="button" class="px-3 py-1 text-xs">
                        تعديل
                      </SecondaryButton>
                    </Link>
                  </td>
                </tr>
                <tr v-if="customers.data.length === 0">
                  <td colspan="6" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    لا يوجد عملاء لعرضهم.
                  </td>
                </tr>
                </tbody>
              </table>
            </div>
            <div v-if="customers.links.length > 3" class="mt-4 flex justify-center">
              <div class="flex flex-wrap -mb-1">
                <template v-for="(link, key) in customers.links" :key="key">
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
