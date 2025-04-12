<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue'; // <-- إضافة ref
import VueApexCharts from 'vue3-apexcharts';
import SecondaryButton from "@/Components/SecondaryButton.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue"; // <-- استيراد المكون

// --- استقبال الإحصائيات وبيانات الرسوم ---
const props = defineProps({
  stats: Object,
  salesChartData: Object,      // <-- Prop لرسم المبيعات
  topMedicinesData: Object,   // <-- Prop لأفضل الأدوية
  stockStatusData: Object,    // <-- Prop لحالة المخزون
  errors: Object,
});

// --- دالة تنسيق العملة ---
const formatCurrency = (amount) => { /* ... نفس الدالة السابقة ... */
  if (amount === null || amount === undefined) return '0.00';
  const formatter = new Intl.NumberFormat('ar-EG', {style: 'currency', currency: 'YER'});
  try {
    return formatter.format(amount);
  } catch (e) {
    return amount;
  }
};

// --- أيقونات بسيطة ---
const IconDollar = '💰';
const IconLowStock = '📉';
const IconNearExpiry = '⏳';
const IconExpired = '❌';

// --- إعدادات الرسوم البيانية (ApexCharts Options) ---

// 1. إعدادات رسم مبيعات آخر 30 يوم (Line Chart)
const salesChartOptions = computed(() => ({
  chart: {
    id: 'sales-trend',
    height: 350,
    type: 'area', // تغيير إلى area لشكل أجمل
    toolbar: {show: true}, // إظهار أدوات التحكم (تكبير، تصدير)
    zoom: {enabled: true}
  },
  xaxis: {
    categories: props.salesChartData?.categories || [], // التواريخ
    labels: {
      formatter: function (val) { // تنسيق التاريخ لـ يوم/شهر فقط
        try {
          return new Date(val).toLocaleDateString('ar-EG', {day: 'numeric', month: 'short'});
        } catch {
          return val;
        }
      },
      rotate: -45, // تدوير التسميات لتجنب التداخل
      style: {fontSize: '10px'}
    }
  },
  yaxis: {
    title: {text: 'إجمالي المبيعات (ريال)'}, // عنوان المحور الصادي
    labels: {
      formatter: function (val) { // تنسيق الأرقام الكبيرة
        return val >= 1000 ? (val / 1000).toFixed(1) + ' ألف' : val.toFixed(0);
      }
    }
  },
  colors: ['#2E93fA'], // لون الخط/المساحة
  dataLabels: {enabled: false}, // إخفاء الأرقام فوق النقاط
  stroke: {curve: 'smooth', width: 2}, // خط ناعم
  tooltip: {
    x: {format: 'dd/MM/yyyy'}, // تنسيق التاريخ في الـ tooltip
    y: {formatter: (val) => formatCurrency(val)} // تنسيق العملة في الـ tooltip
  },
  fill: { // لجعل الرسم area
    type: 'gradient',
    gradient: {
      shadeIntensity: 1,
      opacityFrom: 0.7,
      opacityTo: 0.3,
      stops: [0, 90, 100]
    }
  },
}));

// 2. إعدادات أفضل 5 أدوية مبيعاً (Donut Chart)
const topMedicinesChartOptions = computed(() => ({
  chart: {
    id: 'top-medicines',
    type: 'donut',
    height: 350
  },
  labels: props.topMedicinesData?.labels || [],
  dataLabels: {enabled: true, formatter: (val, opts) => opts.w.globals.series[opts.seriesIndex].toFixed(0)}, // إظهار القيمة
  legend: {position: 'bottom'}, // مكان ظهور أسماء الأدوية
  tooltip: {y: {formatter: (val) => formatCurrency(val)}}, // تنسيق العملة
  // يمكنك تحديد ألوان مخصصة هنا: colors: ['#hex1', '#hex2', ...]
}));

// 3. إعدادات حالة المخزون (Pie Chart)
const stockStatusChartOptions = computed(() => ({
  chart: {
    id: 'stock-status',
    type: 'pie', // أو donut
    height: 350
  },
  labels: props.stockStatusData?.labels || [],
  colors: ['#00E396', '#FFA500', '#FF4560'], // أخضر للجيد، برتقالي لقريب الانتهاء، أحمر للمنتهي
  legend: {position: 'bottom'},
  tooltip: {y: {title: {formatter: (seriesName) => seriesName}, formatter: (val) => val.toFixed(0) + ' دفعة'}} // عرض العدد
}));

</script>

<template>
  <Head title="لوحة التحكم"/>

  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        لوحة التحكم الرئيسية
      </h2>
    </template>
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      لوحة التحكم الرئيسية
    </h2>
    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
          <div class="p-6 text-gray-900">
            <h3 class="text-lg font-semibold mb-4 border-b pb-2">نظرة سريعة</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <div
                  class="bg-gradient-to-r from-green-50 to-green-100 p-4 rounded-lg shadow flex items-center space-x-3 space-x-reverse">
                <div class="text-3xl text-green-600">{{ IconDollar }}</div>
                <div>
                  <div class="text-sm text-gray-500">مبيعات اليوم</div>
                  <div class="text-xl font-bold text-green-800">{{ formatCurrency(stats.salesToday) }}</div>
                </div>
              </div>
              <div
                  class="bg-gradient-to-r from-yellow-50 to-yellow-100 p-4 rounded-lg shadow flex items-center space-x-3 space-x-reverse">
                <div class="text-3xl text-yellow-600">{{ IconLowStock }}</div>
                <div>
                  <div class="text-sm text-gray-500">أدوية تحت حد الطلب</div>
                  <div class="text-xl font-bold text-yellow-800">{{ stats.lowStockCount }}</div>
                  <Link :href="route('reports.inventory.low-stock')"
                        class="text-xs text-blue-600 hover:underline mt-1 block">عرض التقرير
                  </Link>
                </div>
              </div>
              <div
                  class="bg-gradient-to-r from-orange-50 to-orange-100 p-4 rounded-lg shadow flex items-center space-x-3 space-x-reverse">
                <div class="text-3xl text-orange-600">{{ IconNearExpiry }}</div>
                <div>
                  <div class="text-sm text-gray-500">دفعات قاربت على الانتهاء</div>
                  <div class="text-xl font-bold text-orange-800">{{ stats.nearExpiryCount }}</div>
                  <Link :href="route('reports.inventory.near-expiry')"
                        class="text-xs text-blue-600 hover:underline mt-1 block">عرض التقرير
                  </Link>
                </div>
              </div>
              <div
                  class="bg-gradient-to-r from-red-50 to-red-100 p-4 rounded-lg shadow flex items-center space-x-3 space-x-reverse">
                <div class="text-3xl text-red-600">{{ IconExpired }}</div>
                <div>
                  <div class="text-sm text-gray-500">دفعات منتهية الصلاحية</div>
                  <div class="text-xl font-bold text-red-800">{{ stats.expiredCount }}</div>
                  <Link :href="route('reports.inventory.expired')"
                        class="text-xs text-blue-600 hover:underline mt-1 block">عرض التقرير
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
          <div class="lg:col-span-2 bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-semibold mb-3 text-gray-700">مبيعات آخر 30 يوم</h3>
              <div v-if="salesChartData?.series?.[0]?.data?.length > 0">
                <vue-apex-charts
                    type="area"
                    height="350"
                    :options="salesChartOptions"
                    :series="salesChartData.series"
                ></vue-apex-charts>
              </div>
              <div v-else class="text-center text-gray-500 py-10">لا توجد بيانات مبيعات كافية للعرض.</div>
            </div>
          </div>

          <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-semibold mb-3 text-gray-700">أفضل 5 أدوية مبيعاً (الشهر الحالي)</h3>
              <div v-if="topMedicinesData?.series?.length > 0">
                <vue-apex-charts
                    type="donut"
                    height="350"
                    :options="topMedicinesChartOptions"
                    :series="topMedicinesData.series"
                ></vue-apex-charts>
              </div>
              <div v-else class="text-center text-gray-500 py-10">لا توجد بيانات مبيعات كافية للعرض.</div>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-semibold mb-3 text-gray-700">نظرة عامة على حالة المخزون (عدد الدفعات)</h3>
              <div v-if="stockStatusData?.series?.reduce((a, b) => a + b, 0) > 0">
                <vue-apex-charts
                    type="pie"
                    height="350"
                    :options="stockStatusChartOptions"
                    :series="stockStatusData.series"
                ></vue-apex-charts>
              </div>
              <div v-else class="text-center text-gray-500 py-10">لا توجد بيانات مخزون كافية للعرض.</div>
            </div>
          </div>
          <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-semibold mb-3 text-gray-700">الإجراءات السريعة</h3>
              <div class="flex flex-wrap gap-4 mt-4">
                <Link :href="route('sales-invoices.create')">
                  <PrimaryButton>فاتورة مبيعات جديدة</PrimaryButton>
                </Link>
                <Link :href="route('stock-entries.create')">
                  <PrimaryButton>إدخال مخزون جديد</PrimaryButton>
                </Link>
                <Link :href="route('customers.create')">
                  <SecondaryButton>إضافة عميل جديد</SecondaryButton>
                </Link>
                <Link :href="route('suppliers.create')">
                  <SecondaryButton>إضافة مورد جديد</SecondaryButton>
                </Link>
                <Link :href="route('reports.inventory.current-stock')">
                  <SecondaryButton>تقرير المخزون الحالي</SecondaryButton>
                </Link>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </AuthenticatedLayout>
</template>