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

// استقبال بيانات الدواء الحالي والقوائم
const props = defineProps({
    medicine: Object, // بيانات الدواء الحالي
    categories: Array,
    units: Array,
});

// استخدام useForm وتهيئته ببيانات الدواء الحالية
const form = useForm({
    _method: 'PUT', // مهم للتحديث
    trade_name: props.medicine.trade_name,
    scientific_name: props.medicine.scientific_name ?? '', // استخدام ?? '' للقيم المحتملة null
    manufacturer: props.medicine.manufacturer ?? '',
    description: props.medicine.description ?? '',
    requires_prescription: Boolean(props.medicine.requires_prescription),
    // --- الحقول الجديدة ---
    category_id: props.medicine.category_id ?? null,
    unit_id: props.medicine.unit_id ?? null,
    strength: props.medicine.strength ?? '',
    storage_conditions: props.medicine.storage_conditions ?? '',
    barcode: props.medicine.barcode ?? '',
    low_stock_threshold: props.medicine.low_stock_threshold ?? 10,
    is_active: Boolean(props.medicine.is_active),
    // --------------------
});

// دالة لإرسال الفورم
const submit = () => {
    // إرسال طلب PUT إلى المسار 'medicines.update' مع بيانات الفورم ومعرف الدواء
    form.put(route('medicines.update', props.medicine.id), {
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
    <Head :title="'تعديل الدواء: ' + form.trade_name" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تعديل الدواء: {{ form.trade_name }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8">
                    <form @submit.prevent="submit">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div>
                                <div class="mb-4">
                                    <InputLabel for="trade_name" value="الاسم التجاري *" />
                                    <TextInput id="trade_name" v-model="form.trade_name" type="text" class="mt-1 block w-full" required autofocus :class="{ 'border-red-500': form.errors.trade_name }" />
                                    <InputError class="mt-2" :message="form.errors.trade_name" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="scientific_name" value="الاسم العلمي" />
                                    <TextInput id="scientific_name" v-model="form.scientific_name" type="text" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.scientific_name }" />
                                    <InputError class="mt-2" :message="form.errors.scientific_name" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="manufacturer" value="الشركة المصنعة" />
                                    <TextInput id="manufacturer" v-model="form.manufacturer" type="text" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.manufacturer }" />
                                    <InputError class="mt-2" :message="form.errors.manufacturer" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="strength" value="التركيز (مثل 500mg)" />
                                    <TextInput id="strength" v-model="form.strength" type="text" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.strength }" />
                                    <InputError class="mt-2" :message="form.errors.strength" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="barcode" value="الباركود" />
                                    <TextInput id="barcode" v-model="form.barcode" type="text" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.barcode }" />
                                    <InputError class="mt-2" :message="form.errors.barcode" />
                                </div>

                            </div>

                            <div>
                                <div class="mb-4">
                                    <InputLabel for="category_id" value="التصنيف" />
                                    <select id="category_id" v-model="form.category_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" :class="{ 'border-red-500': form.errors.category_id }">
                                        <option :value="null">-- اختر التصنيف --</option>
                                        <option v-for="category in categories" :key="category.id" :value="category.id">
                                            {{ category.name }}
                                        </option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.category_id" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="unit_id" value="الوحدة" />
                                    <select id="unit_id" v-model="form.unit_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" :class="{ 'border-red-500': form.errors.unit_id }">
                                        <option :value="null">-- اختر الوحدة --</option>
                                        <option v-for="unit in units" :key="unit.id" :value="unit.id">
                                            {{ unit.name }}
                                        </option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.unit_id" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="low_stock_threshold" value="حد المخزون الأدنى للتنبيه" />
                                    <TextInput id="low_stock_threshold" v-model="form.low_stock_threshold" type="number" min="0" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.low_stock_threshold }" />
                                    <InputError class="mt-2" :message="form.errors.low_stock_threshold" />
                                </div>

                                <div class="flex items-center justify-between mt-6 mb-4">
                                    <label class="flex items-center">
                                        <Checkbox name="requires_prescription" v-model:checked="form.requires_prescription" />
                                        <span class="ml-2 text-sm text-gray-600">يتطلب وصفة طبية</span>
                                    </label>
                                    <InputError :message="form.errors.requires_prescription" />

                                    <label class="flex items-center">
                                        <Checkbox name="is_active" v-model:checked="form.is_active" />
                                        <span class="ml-2 text-sm text-gray-600">الدواء نشط</span>
                                    </label>
                                    <InputError :message="form.errors.is_active" />
                                </div>

                                <div class="mb-4">
                                    <InputLabel for="storage_conditions" value="شروط التخزين" />
                                    <TextareaInput id="storage_conditions" v-model="form.storage_conditions" rows="3" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.storage_conditions }" />
                                    <InputError class="mt-2" :message="form.errors.storage_conditions" />
                                </div>

                            </div>

                            <div class="md:col-span-2 mb-4">
                                <InputLabel for="description" value="الوصف" />
                                <TextareaInput id="description" v-model="form.description" rows="4" class="mt-1 block w-full" :class="{ 'border-red-500': form.errors.description }" />
                                <InputError class="mt-2" :message="form.errors.description" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-6 pt-6 border-t border-gray-200">
                            <Link :href="route('medicines.index')">
                                <SecondaryButton type="button">
                                    إلغاء
                                </SecondaryButton>
                            </Link>

                            <PrimaryButton class="mr-4" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                حفظ التعديلات
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
