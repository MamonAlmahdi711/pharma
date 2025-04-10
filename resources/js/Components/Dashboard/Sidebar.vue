<!-- sidebar component -->
<template>
    <aside
        :class="[
      'min-h-screen bg-white dark:bg-gray-800 transition-all duration-300 relative left-0',
      collapsed ? 'w-16' : 'w-52',
    ]"
    >
        <nav class="mt-4">
            <ul class="space-y-3">
                <li
                    v-for="(item, index) in menuItems"
                    :key="item.text"
                    class="relative group"
                    @mouseleave="hideTooltip(index)"
                    @mouseover="showTooltip(index)"
                >
                    <Link
                        ref="tooltipTriggers"
                        :active="route().current(item.link.split('/').pop())"
                        :aria-label="item.text"
                        :class="[
                          'hover:text-white hover:bg-gray-800 dark:hover:bg-gray-700',
                          'active:hover:bg-gray-800 active:text-white',
                          { 'justify-center': collapsed },
                        ]"
                        :href="item.link"
                        class="flex items-center p-3 rounded-lg transition-all hover:text-white"
                    >
                        <component
                            :is="item.icon"
                            class="w-5 h-5 text-gray-700 dark:text-gray-300 hover:text-white"
                        />

                        <!-- نص القائمة عند الافتحاح -->
                        <span
                            v-if="!collapsed"
                            class="mr-3 text-gray-700 dark:text-gray-300 hover:text-white"
                        >
                          {{ item.text }}
                        </span>

                        <!-- تلميح عند التصغير -->
                        <div
                            v-if="collapsed && item.tooltipVisible"
                            ref="tooltips"
                            :style="tooltipStyles[index]"
                            class="tooltip origin-top-right absolute z-10 py-1.5 px-3 bg-gray-800 text-white rounded-lg transition-opacity duration-200"
                        >
                            {{ item.text }}
                        </div>
                    </Link>
                </li>
            </ul>
        </nav>
    </aside>
</template>

<script setup>
import {Link} from "@inertiajs/vue3";
import {nextTick, ref,} from "vue";
import {computePosition} from "@floating-ui/core";
import {
    ArchiveBoxIcon,
    HomeIcon,
    UserGroupIcon,
    BanknotesIcon,
    BuildingLibraryIcon,
    ArrowUturnLeftIcon,
    UsersIcon
} from "@heroicons/vue/24/outline";

const props = defineProps({
    collapsed: Boolean,
});

defineEmits(["toggle-collapse"]);

const tooltipTriggers = ref([]);
const tooltips = ref([]);
const tooltipStyles = ref({});

const menuItems = ref([
    {text: "الرئيسية", link: "/dashboard", icon: HomeIcon},
    {text: "الموردين", link: "/suppliers", icon: UserGroupIcon},
    {text: "الأدوية", link: "/medicines", icon: ArchiveBoxIcon},
    {text: "المشتريات", link: "/stock-entries", icon: BanknotesIcon},
    {text: "المخازن", link: "/warehouses", icon: BuildingLibraryIcon},
    {text: "العملاء", link: "/customers", icon: UsersIcon},
    {text: "المبيعات", link: "/sales-invoices", icon: BanknotesIcon},
    {text: "المرتجعات", link: "/sales-returns", icon: ArrowUturnLeftIcon},
]);

// إضافة معرف (id) لكل عنصر لسهولة التتبع
menuItems.value.forEach((item, index) => {
    item.id = index;
    item.tooltipVisible = false;
});

// إظهار التلميح
const showTooltip = (index) => {
    menuItems.value[index].tooltipVisible = true;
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
    menuItems.value[index].tooltipVisible = false;
};

// onMounted(() => {
//     nextTick(() => {
//         menuItems.value.forEach((_, index) => {
//             if (!props.collapsed) {
//                 showTooltip(index);
//             }
//         });
//     });
// });
</script>

<style>
/* تخصيص مظهر التلميح */
.tooltip {
    font-size: 0.9rem;
    white-space: nowrap;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

/* إخفاء التلميح افتراضيًا */
.tooltip[aria-hidden="true"] {
    opacity: 0;
    pointer-events: none;
}

/* تأثير ظهور التلميح */
.tooltip[data-state="open"] {
    opacity: 1;
    transition: opacity 0.15s ease-in-out;
}

/* توجيه التلميح إلى اليسار في RTL */
[dir="rtl"] .tooltip {
    right: 100%;
    margin-right: 0.5rem;
}
</style>
