<template>
  <header class="w-full bg-white dark:bg-gray-800 h-16 shadow p-4 flex justify-between items-center transition-all">
    <div class="flex items-center gap-4">
      <button
          @click="$emit('toggle-sidebar')"
          class="text-gray-600 dark:text-gray-300 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700"
          aria-label="Toggle Sidebar"
      >
        <Bars3Icon class="w-6 h-6" />
      </button>
      <img src="/PharmaClear.png" class="w-36 h-10" alt="Logo">
    </div>

    <div class="flex items-center space-x-3 rtl:space-x-reverse">

      <div class="relative" ref="notificationDropdownContainer">
        <button @click.stop="toggleNotificationDropdown" class="relative p-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
          <span class="sr-only">عرض الإشعارات</span>
          <BellIcon class="w-6 h-6" />
          <span v-if="unreadCount > 0" class="absolute -top-1 -right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-red-100 transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full">
                         {{ unreadCount }}
                     </span>
        </button>

        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="transform opacity-0 scale-95"
            enter-to-class="transform opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="transform opacity-100 scale-100"
            leave-to-class="transform opacity-0 scale-95"
        >
          <div v-if="isNotificationDropdownOpen" class="absolute left-0 z-50 mt-2 w-80 max-w-sm rounded-md shadow-lg origin-top-left">
            <div class="rounded-md ring-1 ring-black ring-opacity-5 bg-white dark:bg-gray-700">
              <div class="p-3 border-b border-gray-200 dark:border-gray-600 flex justify-between items-center">
                <span class="font-semibold text-sm text-gray-700 dark:text-gray-200">الإشعارات</span>
                <button @click.stop="markAllAsRead" v-if="unreadCount > 0" class="text-xs text-blue-600 hover:underline focus:outline-none disabled:opacity-50" :disabled="isLoadingNotifications">تمييز الكل كمقروء</button>
              </div>
              <div class="max-h-80 overflow-y-auto">
                <div v-if="isLoadingNotifications" class="p-4 text-center text-gray-500 text-sm">جاري تحميل الإشعارات...</div>
                <div v-else-if="notifications.length === 0" class="p-4 text-center text-gray-500 text-sm">لا توجد إشعارات لعرضها.</div>
                <div v-else>
                  <Link v-for="notification in notifications"
                     :key="notification.id"
                     @click.prevent="markAsRead(notification)"
                     :href="notification.data.link || '#'"
                     :target="notification.data.link ? '_self' : null"
                     :class="[
                                            'block px-4 py-3 text-sm transition duration-150 ease-in-out hover:bg-gray-100 dark:hover:bg-gray-600 cursor-pointer', // إضافة cursor-pointer
                                            !notification.read_at ? 'bg-blue-50 dark:bg-blue-900/20' : 'text-gray-600 dark:text-gray-400'
                                        ]">
                    <div class="flex items-start space-x-2 space-x-reverse">
                      <span class="text-lg mt-0.5 text-gray-500 dark:text-gray-400">{{ notification.data.icon || '🔔' }}</span>
                      <div class="flex-1">
                        <p class="text-gray-800 dark:text-gray-100" :class="{'font-semibold': !notification.read_at}">{{ notification.data.message }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ timeAgo(notification.created_at) }}</p>
                      </div>
                      <span v-if="!notification.read_at" class="w-2 h-2 bg-blue-500 rounded-full mt-1.5 flex-shrink-0 animate-pulse"></span>
                    </div>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </transition>
      </div>
      <button @click="toggleDarkMode" class="p-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
        <SunIcon v-if="isDarkMode" class="w-6 h-6" />
        <MoonIcon v-else class="w-6 h-6" />
      </button>

      <div class="relative" ref="userDropdownContainer">
        <button @click.stop="toggleUserDropdown" class="flex items-center focus:outline-none p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
          <UserCircleIcon class="w-7 h-7 text-gray-500 dark:text-gray-400" />
        </button>

        <transition
            enter-active-class="transition ease-out duration-100"
            enter-from-class="transform opacity-0 scale-95"
            enter-to-class="transform opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="transform opacity-100 scale-100"
            leave-to-class="transform opacity-0 scale-95"
        >
          <div v-if="isUserDropdownOpen"
               class="absolute left-0 w-48 bg-white dark:bg-gray-700 shadow-lg rounded-lg mt-2 overflow-hidden transition-all z-50">
            <div class="p-3 text-gray-700 dark:text-gray-300 font-semibold border-b dark:border-gray-600 text-sm">
              {{ $page.props.auth.user.name }}
            </div>
            <ul>
              <li>
                <Link :href="route('profile.edit')"
                      class="block w-full text-right px-4 py-2 text-sm text-gray-600 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600 transition-all">
                  الملف الشخصي
                </Link>
              </li>
              <li>
                <Link :href="route('logout')" method="post" as="button"
                      class="block w-full text-right px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-600 transition-all">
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
import { ref, onMounted, onUnmounted, computed } from "vue";
import { UserCircleIcon, BellIcon, SunIcon, MoonIcon, Bars3Icon } from "@heroicons/vue/24/outline";
import { usePage, Link } from "@inertiajs/vue3";
// import { route } from 'ziggy-js';
import axios from 'axios'; // <-- لاستدعاء API الإشعارات
import dayjs from 'dayjs'; // <-- مكتبة التواريخ
import relativeTime from 'dayjs/plugin/relativeTime'; // <-- إضافة الوقت النسبي
import updateLocale from 'dayjs/plugin/updateLocale'; // <-- لتخصيص الوقت النسبي
import 'dayjs/locale/ar'; // <-- تحميل اللغة العربية

// --- تعريف Props ---
// لا نحتاج لـ user prop هنا لأننا نستخدم $page.props.auth.user
// defineProps({
//     user: Object
// });

// --- تعريف Emits ---
defineEmits(['toggle-sidebar']);

// --- تفعيل إضافات Day.js ---
dayjs.extend(relativeTime);
dayjs.extend(updateLocale);
dayjs.locale('ar');
dayjs.updateLocale('ar', { /* ... نفس إعدادات الترجمة للوقت النسبي ... */
  relativeTime: { future: "في %s", past: "منذ %s", s: 'ثوان', m: "دقيقة", mm: "%d دقائق", h: "ساعة", hh: "%d ساعات", d: "يوم", dd: "%d أيام", M: "شهر", MM: "%d أشهر", y: "سنة", yy: "%d سنوات" }
});


// --- حالة الوضع الليلي ---
const isDarkMode = ref(false);
const toggleDarkMode = () => { /* ... نفس الكود ... */ isDarkMode.value = !isDarkMode.value; document.documentElement.classList.toggle("dark", isDarkMode.value); localStorage.setItem("theme", isDarkMode.value ? "dark" : "light"); };
onMounted(() => { /* ... نفس الكود لاسترجاع الثيم ... */ const savedTheme = localStorage.getItem("theme"); if (savedTheme === "dark") { isDarkMode.value = true; document.documentElement.classList.add("dark"); } });

// --- العنوان الديناميكي ---
const title = computed(() => usePage().props.title || "لوحة التحكم");


// --- حالة القوائم المنسدلة ---
const isUserDropdownOpen = ref(false);
const isNotificationDropdownOpen = ref(false);
const userDropdownContainer = ref(null);
const notificationDropdownContainer = ref(null);

// --- تبديل القوائم ---
const toggleUserDropdown = () => { isUserDropdownOpen.value = !isUserDropdownOpen.value; isNotificationDropdownOpen.value = false; /* أغلق الأخرى */ };
const toggleNotificationDropdown = () => {
  isNotificationDropdownOpen.value = !isNotificationDropdownOpen.value;
  isUserDropdownOpen.value = false; /* أغلق الأخرى */
  if (isNotificationDropdownOpen.value && notifications.value.length === 0 && !isLoadingNotifications.value) {
    fetchNotifications(); // جلب الإشعارات عند الفتح أول مرة
  }
};

// --- حالة الإشعارات والمنطق الخاص بها ---
const notifications = ref([]);
const isLoadingNotifications = ref(false);
const page = usePage();
const unreadCount = computed(() => page.props.auth.user?.unreadNotificationsCount ?? 0);

const fetchNotifications = async () => { /* ... نفس دالة fetchNotifications السابقة ... */ if (isLoadingNotifications.value) return; isLoadingNotifications.value = true; try { const response = await axios.get(route('api.notifications.index')); notifications.value = response.data.notifications; /* تحديث العدد هنا اختياري أو يعتمد على إعادة تحميل الصفحة */ } catch (error) { console.error("Error fetching notifications:", error); } finally { isLoadingNotifications.value = false; } };
const markAsRead = async (notification) => { /* ... نفس دالة markAsRead السابقة ... */ if (notification.read_at && notification.data.link) { window.location.href = notification.data.link; isNotificationDropdownOpen.value = false; return; } if (notification.read_at && !notification.data.link) { isNotificationDropdownOpen.value = false; return; } try { await axios.post(route('api.notifications.read', { notification: notification.id })); const index = notifications.value.findIndex(n => n.id === notification.id); if (index > -1) notifications.value[index].read_at = new Date().toISOString(); if (page.props.auth.user && page.props.auth.user.unreadNotificationsCount > 0) { page.props.auth.user.unreadNotificationsCount = Math.max(0, page.props.auth.user.unreadNotificationsCount - 1); } if (notification.data.link) { window.location.href = notification.data.link; } } catch (error) { console.error("Error marking notification as read:", error); } finally { /* إغلاق القائمة قد يكون مزعجاً إذا أراد المستخدم قراءة إشعارات متعددة */ /* isNotificationDropdownOpen.value = false; */ }};
const markAllAsRead = async () => { /* ... نفس دالة markAllAsRead السابقة ... */ if (unreadCount.value === 0) return; try { await axios.post(route('api.notifications.readall')); notifications.value.forEach(n => { if (!n.read_at) n.read_at = new Date().toISOString(); }); if (page.props.auth.user) page.props.auth.user.unreadNotificationsCount = 0; } catch (error) { console.error("Error marking all notifications as read:", error); } };
const timeAgo = (timestamp) => { /* ... نفس دالة timeAgo السابقة ... */ if (!timestamp) return ''; return dayjs(timestamp).fromNow(); };


// --- إغلاق القوائم عند النقر خارجها (معالج مدمج) ---
const handleClickOutside = (event) => {
  if (userDropdownContainer.value && !userDropdownContainer.value.contains(event.target)) {
    isUserDropdownOpen.value = false;
  }
  if (notificationDropdownContainer.value && !notificationDropdownContainer.value.contains(event.target)) {
    isNotificationDropdownOpen.value = false;
  }
};

onMounted(() => { document.addEventListener("click", handleClickOutside); });
onUnmounted(() => { document.removeEventListener("click", handleClickOutside); });

</script>

<style scoped>
/* ... (نفس ستايلات fade السابقة) ... */
/* يمكنك إضافة ستايلات إضافية هنا */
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