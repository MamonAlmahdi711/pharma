<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { ref, computed, watch, nextTick } from "vue"; // <-- إضافة computed
import { computePosition } from "@floating-ui/core"; // Tooltip logic - keep if needed

// --- استيراد الأيقونات ---
import {
  ArchiveBoxIcon,
  BanknotesIcon,
  BuildingLibraryIcon,
  ChartPieIcon, // <-- أيقونة التقارير
  ChevronDownIcon, // <-- أيقونة سهم للأسفل
  Cog6ToothIcon, // <-- أيقونة الإدارة
  ArrowUturnLeftIcon,
  HomeIcon,
  UserGroupIcon,
  UsersIcon,
  ShieldCheckIcon, // <-- تغيير أيقونة الأدوار

} from "@heroicons/vue/24/outline";

const props = defineProps({
  collapsed: Boolean,
});

// --- الوصول لبيانات المستخدم الحالي وصلاحياته ---
const page = usePage();
const userPermissions = computed(() => page.props.auth.user?.permissions || []);

// --- دالة مساعدة للتحقق من الصلاحية (يمكن استخدام $can المعرفة عالمياً بدلاً منها) ---
const can = (permissionName) => {
  if (!permissionName) return true; // السماح إذا لم يتم تحديد صلاحية مطلوبة
  return userPermissions.value.includes(permissionName);
};

// --- هيكل القائمة الجديد (مع قوائم فرعية وصلاحيات) ---
// ملاحظة: اسم الصلاحية 'permission' يجب أن يطابق الأسماء في Seeder وملف الترجمة
const menuStructure = ref([
  { text: 'الرئيسية', linkName: 'dashboard', icon: HomeIcon, permission: 'view dashboard', children: [] },
  {
    text: 'الموردين والعملاء', icon: UserGroupIcon, // صلاحية عامة
    children: [
      { text: 'الموردين', linkName: 'suppliers.index', permission: 'view suppliers' },
      { text: 'العملاء', linkName: 'customers.index', permission: 'view customers' },
    ]
  },
  {
    text: 'المخزون والمشتريات', icon: ArchiveBoxIcon, // صلاحية عامة
    children: [
      { text: 'الأدوية', linkName: 'medicines.index', permission: 'view medicines' }, // ربما تعديل الصلاحية لتشمل create/edit
      { text: 'إدخال مخزون (شراء دواء)', linkName: 'stock-entries.create', permission: 'create stock entry' },
      { text: 'إدخالات المخزون (المشتريات)', linkName: 'stock-entries.index', permission: 'view stock entries' },
      { text: 'المخازن', linkName: 'warehouses.index', permission: 'view warehouses' },
    ]
  },
  {
    text: 'المبيعات والمرتجعات', icon: BanknotesIcon, // صلاحية عامة للقسم
    children: [
      { text: 'فاتورة مبيعات جديدة', linkName: 'sales-invoices.create', permission: 'create sales invoice' },
      { text: 'قائمة فواتير المبيعات', linkName: 'sales-invoices.index', permission: 'view sales invoices' },
      { text: 'مرتجع مبيعات جديد', linkName: 'sales-returns.create', permission: 'create sales return' },
      { text: 'قائمة مرتجعات المبيعات', linkName: 'sales-returns.index', permission: 'view sales returns' },
    ]
  },
  {
    text: 'التقارير', icon: ChartPieIcon, permission: 'view inventory reports', // صلاحية عامة للتقارير (أو 'view sales reports')
    children: [
      { text: 'المخزون الحالي', linkName: 'reports.inventory.current-stock', permission: 'view inventory reports' },
      { text: 'حركة صنف', linkName: 'reports.inventory.stock-ledger', permission: 'view inventory reports' },
      { text: 'حد الطلب', linkName: 'reports.inventory.low-stock', permission: 'view inventory reports' },
      { text: 'قريب الانتهاء', linkName: 'reports.inventory.near-expiry', permission: 'view inventory reports' },
      { text: 'منتهي الصلاحية', linkName: 'reports.inventory.expired', permission: 'view inventory reports' },
      { text: 'ملخص المبيعات', linkName: 'reports.sales.summary-by-medicine', permission: 'view sales reports' },
      // أضف روابط تقارير أخرى هنا
    ]
  },
  {
    text: 'الإعدادات والإدارة', icon: Cog6ToothIcon, permission: 'manage users', // صلاحية المدير
    children: [
      { text: 'المستخدمون', linkName: 'users.index', permission: 'manage users' },
      { text: 'الأدوار والصلاحيات', linkName: 'roles.index', permission: 'manage users' },
      // يمكنك إضافة رابط لإعدادات النظام هنا لاحقاً
    ]
  },
  // يمكنك إضافة رابط الملف الشخصي هنا إذا لم يكن في مكان آخر
  // { text: 'الملف الشخصي', linkName: 'profile.edit', icon: UserCircleIcon, permission: null, children: [] },

]);

// --- حالة القوائم المفتوحة/المغلقة ---
const openMenus = ref({});

// --- دالة فتح/إغلاق قائمة فرعية ---
const toggleMenu = (menuText) => {
  openMenus.value[menuText] = !openMenus.value[menuText];
};

// --- التحقق مما إذا كانت القائمة الرئيسية نشطة (إذا كان أحد أبنائها نشطاً) ---
const isParentActive = (item) => {
  if (!item.children || item.children.length === 0) return false; // ليست قائمة رئيسية
  // تحقق مما إذا كان المسار الحالي يبدأ بأي من مسارات الأبناء
  // هذا يتطلب أن تكون أسماء مسارات الأبناء متناسقة مع الأصل (مثال: reports.*)
  // أو يمكننا المرور على كل ابن والتحقق بـ route().current()
  return item.children.some(child => route().current(child.linkName));
};

// --- Tooltip Logic (Keep or remove based on your preference) ---
const tooltipTriggers = ref([]);
const tooltips = ref([]);
const tooltipStyles = ref({});
// إظهار التلميح
const showTooltip = (index) => {
  menuStructure.value[index].tooltipVisible = true;
  nextTick(() => {
    if (!tooltipTriggers.value[index] || !tooltips.value[index]) return;

    computePosition(tooltipTriggers.value[index], tooltips.value[index], {
      placement: document.dir === "rtl" ? "left-start" : "right-start",
      strategy: "fixed",
    }).then(({x, y}) => {
      Object.assign(tooltips.value[index].style, {
        left: `${x}px`,
        top: `${y}px`,
      });
    });
  });
};

const hideTooltip = (index) => {
  menuStructure.value[index].tooltipVisible = false;
};


</script>

<template>
  <aside
      :class="[
            'overflow-y-auto bg-white shadow-md dark:bg-gray-900 transition-all duration-300 relative left-0 border-l border-gray-200 dark:border-gray-700', // تعديل الألوان والحدود
            collapsed ? 'w-16' : 'w-60', // زيادة عرض القائمة المفتوحة قليلاً
        ]"
  >
    <nav class="pt-4 px-2">
      <ul class="space-y-1">
        <template v-for="(item, index) in menuStructure" :key="item.text">
          <li v-if="can(item.permission)">

            <div v-if="item.children && item.children.length > 0">
              <button
                  type="button"
                  @click="toggleMenu(item.text)"
                  :class="[
                                    'w-full flex items-center p-2 text-base font-normal rounded-lg transition duration-75 group',
                                    'text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700',
                                    {'justify-center': collapsed},
                                    {'bg-gray-200 dark:bg-gray-700': isParentActive(item) && !collapsed} // تمييز الأب النشط
                                ]"
                  :aria-label="item.text"
              >
                <component :is="item.icon" class="w-6 h-6 text-gray-500 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-white transition duration-75" />
                <span v-if="!collapsed" class="mr-3 flex-1 text-right whitespace-nowrap">{{ item.text }}</span>
                <ChevronDownIcon v-if="!collapsed" :class="['w-4 h-4 transition-transform', {'rotate-180': openMenus[item.text]}]" />
              </button>

              <ul v-if="!collapsed && openMenus[item.text]" class="py-2 space-y-1 mr-4 border-r-2 border-gray-200 dark:border-gray-700 pr-2">
                <template v-for="child in item.children" :key="child.text">
                  <li v-if="can(child.permission)">
                    <Link
                        :href="route(child.linkName)"
                        :active="route().current(child.linkName)"
                        :class="[
                                                'flex items-center p-2 pl-4 text-sm font-normal rounded-lg transition duration-75 group', // زيادة padding لليسار
                                                'text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700',
                                                {'bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-200': route().current(child.linkName)} // تمييز الرابط النشط
                                            ]"
                    >
                      <span class="whitespace-nowrap">{{ child.text }}</span>
                    </Link>
                  </li>
                </template>
              </ul>
            </div>

            <div v-else>
              <Link
                  :active="route().current(item.linkName)"
                  :aria-label="item.text"
                  :class="[
                                  'flex items-center p-2 text-base font-normal rounded-lg transition duration-75 group',
                                  'text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700',
                                  { 'justify-center': collapsed },
                                  {'bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-200': route().current(item.linkName)}
                                ]"
                  :href="route(item.linkName)"
              >
                <component :is="item.icon" class="w-6 h-6 text-gray-500 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-white transition duration-75" />
                <span v-if="!collapsed" class="mr-3 flex-1 text-right whitespace-nowrap">{{ item.text }}</span>
              </Link>
            </div>

          </li>
        </template>
      </ul>
    </nav>
  </aside>
</template>

<style scoped>
/* يمكنك إضافة أي تنسيقات إضافية هنا */
</style>