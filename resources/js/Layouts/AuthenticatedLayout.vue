<script setup>
import Sidebar from "@/Components/Dashboard/Sidebar.vue";
import Navbar from "@/Components/Dashboard/Navbar.vue";
import { useLocalStorage } from "@vueuse/core";

const isSidebarCollapsed = useLocalStorage('sidebar-collapsed', false);
</script>

<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-200">
        <!-- Navbar (أعلى الصفحة) -->
        <Navbar @toggle-sidebar="isSidebarCollapsed = !isSidebarCollapsed" />

        <!-- Container الرئيسي (الشريط الجانبي + مساحة المحتوى) -->
        <div class="flex h-full">
            <!-- الشريط الجانبي -->
            <Sidebar
                :collapsed="isSidebarCollapsed"
                @toggle-collapse="isSidebarCollapsed = !isSidebarCollapsed"
            />

            <!-- مساحة المحتوى الرئيسي -->
            <main class="flex-1 p-6 overflow-y-auto">
                <slot />
            </main>
        </div>
    </div>
</template>
