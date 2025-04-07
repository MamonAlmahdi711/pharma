<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, router, usePage, Link} from '@inertiajs/vue3';
import { computed } from 'vue'; // لاستخدام computed properties لعرض الرسائ
import Swal from "sweetalert2";


// استقبال بيانات الأدوية المرسلة من المتحكم
const props = defineProps({
    medicines: Object, // سيكون هذا كائن pagination
});

// للتعامل مع رسائل النجاح (flash messages)
const page = usePage();
const successMessage = computed(() => page.props.flash?.success); // ?. للتحقق من وجود flash
const errorMessage = computed(() => page.props.errors?.general); // لعرض خطأ الحذف العام


// دالة لحذف الدواء (ستستدعي المسار DELETE)
const deleteMedicine = (medicineId) => {
    Swal.fire({
        title: 'هل تريد حذف هذا الدواء؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'rgba(41,41,41)',
        cancelButtonColor: '#d33',
        confirmButtonText: 'نعم، حذف الدواء',
        cancelButtonText: 'الغاء',
        reverseButtons: true
    }).then(result => {
        if (result.isConfirmed) {
            router.delete(route('medicines.destroy', medicineId), {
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
                        title: 'حدث خطاء في حذف الدواء',
                        text: errors,
                        showConfirmButton: false,
                        timerProgressBar: true,
                        timer: 1500
                    })
                }
            });
        }
    })
};

</script>

<template>
    <Head title="قائمة الأدوية" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة الأدوية
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4 md:p-6">

                    <div v-if="successMessage" class="mb-4 p-4 bg-green-100 text-green-700 border border-green-300 rounded">
                        {{ successMessage }}
                    </div>
                    <div v-if="errorMessage" class="mb-4 p-4 bg-red-100 text-red-700 border border-red-300 rounded">
                        {{ errorMessage }}
                    </div>


                    <div class="mb-4 flex justify-end">
                        <Link :href="route('medicines.create')" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring focus:ring-gray-300 disabled:opacity-25 transition">
                            إضافة دواء جديد
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسم التجاري</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">الاسم العلمي</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">التصنيف</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">الوحدة</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التركيز</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المخزون</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                <th scope="col" class="relative px-4 py-3">
                                    <span class="sr-only">إجراءات</span>
                                </th>
                            </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="medicine in medicines.data" :key="medicine.id">
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ medicine.trade_name }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">{{ medicine.scientific_name ?? '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">{{ medicine.category?.name ?? '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">{{ medicine.unit?.name ?? '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">{{ medicine.strength ?? '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-semibold" :class="{'text-red-600': (medicine.stock_items_sum_quantity ?? 0) <= (medicine.low_stock_threshold ?? 0)}">
                                    {{ medicine.stock_items_sum_quantity ?? 0 }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm">
                                        <span :class="[
                                            'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                            medicine.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                        ]">
                                            {{ medicine.is_active ? 'نشط' : 'غير نشط' }}
                                        </span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-left text-sm font-medium">
                                    <Link :href="route('medicines.edit', medicine.id)" class="text-indigo-600 hover:text-indigo-900 ml-2">تعديل</Link>
                                    <button @click="deleteMedicine(medicine.id)" class="text-red-600 hover:text-red-900 mr-2">حذف</button>
                                </td>
                            </tr>
                            <tr v-if="medicines.data.length === 0">
                                <td colspan="8" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                    لا توجد أدوية لعرضها.
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="medicines.links.length > 3" class="mt-4 flex justify-center">
                        <div class="flex flex-wrap -mb-1">
                            <template v-for="(link, key) in medicines.links" :key="key">
                                <div v-if="link.url === null" class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded" v-html="link.label" />
                                <Link v-else class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500" :class="{ 'bg-blue-700 text-white': link.active }" :href="link.url" v-html="link.label" preserve-scroll="true" />
                            </template>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
