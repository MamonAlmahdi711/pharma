<!-- navbar component -->
<template>

    <header class="w-full bg-white dark:bg-gray-800 h-20 shadow p-4 flex justify-between items-center transition-all">
        <div class="flex justify-between items-center gap-4">
            <!-- إضافة زر التصغير -->
            <button
                @click="$emit('toggle-sidebar')"
                class="text-gray-600 dark:text-gray-300 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 "
            >
                <Bars3Icon class="w-6 h-6" />
            </button>
            <h2 class="text-xl font-bold text-gray-700 dark:text-white">{{ title }}</h2>
        </div>

        <div class="flex items-center space-x-4 rtl:space-x-reverse">
            <!-- زر الإشعارات -->
            <button @click="showNotifications" class="relative">
                <BellIcon class="w-7 h-7 text-gray-600 dark:text-gray-300" />
                <span v-if="notifications.length" class="absolute top-0 right-0 w-3 h-3 bg-red-500 rounded-full"></span>
            </button>

            <!-- زر تغيير الوضع الليلي -->
            <button @click="toggleDarkMode">
                <SunIcon v-if="isDarkMode" class="w-7 h-7 text-gray-600 dark:text-gray-300" />
                <MoonIcon v-else class="w-7 h-7 text-gray-600 dark:text-gray-300" />
            </button>

            <!-- قائمة المستخدم -->
            <div class="relative">
                <button @click="toggleDropdown" class="flex items-center focus:outline-none">
                    <UserCircleIcon class="w-10 h-10 text-gray-600 dark:text-gray-300 ml-1" />
                </button>

                <!-- القائمة المنسدلة -->
                <transition name="fade">
                    <div v-if="isDropdownOpen"
                         class="absolute left-0 w-48 bg-white dark:bg-gray-700 shadow-lg rounded-lg mt-2 overflow-hidden transition-all z-50">
                        <div class="p-3 text-gray-700 dark:text-gray-300 font-semibold border-b dark:border-gray-600">
                            {{ $page.props.auth.user.name }}
                        </div>
                        <ul>
                            <li>
                                <Link :href="route('profile.edit')" as="button"
                                        class="w-full text-right px-4 py-2 text-gray-600 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600 transition-all">
                                    الملف الشخصي
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('logout')" method="post" as="button"
                                        class="w-full text-right px-4 py-2 text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-600 transition-all">
                                    تسجيل الخروج
                                </Link>
                            </li>
                        </ul>
                    </div>
                </transition>
            </div>
        </div>
    </header>
</template>

<script setup>
import {ref, onMounted, onUnmounted, computed} from "vue";
import { UserCircleIcon, BellIcon, SunIcon, MoonIcon, Bars3Icon } from "@heroicons/vue/24/outline";
import {usePage, Link} from "@inertiajs/vue3";

defineProps({
    user: Object
});

// تفعيل الوضع الليلي
const isDarkMode = ref(false);

// قائمة الإشعارات (مستقبلاً يمكن ربطها بـ API)
const notifications = ref([]);

const title = computed(() => usePage().props.title || "لوحة التحكم");


// تبديل الوضع الليلي
const toggleDarkMode = () => {
    isDarkMode.value = !isDarkMode.value;
    document.documentElement.classList.toggle("dark", isDarkMode.value);
    localStorage.setItem("theme", isDarkMode.value ? "dark" : "light");
};

// استرجاع الثيم المحفوظ عند تحميل الصفحة
onMounted(() => {
    const savedTheme = localStorage.getItem("theme");
    if (savedTheme === "dark") {
        isDarkMode.value = true;
        document.documentElement.classList.add("dark");
    }
});

// فتح نافذة الإشعارات (مستقبلاً سيتم تطويرها)
const showNotifications = () => {
    alert("الإشعارات ستتم إضافتها قريبًا 🚀");
};

// القائمة المنسدلة للمستخدم
const isDropdownOpen = ref(false);

// تبديل القائمة المنسدلة
const toggleDropdown = () => {
    isDropdownOpen.value = !isDropdownOpen.value;
};

// إغلاق القائمة عند النقر خارجها
const closeDropdown = (event) => {
    if (!event.target.closest(".relative")) {
        isDropdownOpen.value = false;
    }
};

// إضافة وإزالة المستمع للأحداث
onMounted(() => {
    document.addEventListener("click", closeDropdown);
});

onUnmounted(() => {
    document.removeEventListener("click", closeDropdown);
});

// الإعدادات
const goToSettings = () => {
    alert("الإعدادات سيتم توجيهك قريبًا!");
};

</script>

<style scoped>
/* تأثير سلس للظهور والاختفاء */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}
</style>
