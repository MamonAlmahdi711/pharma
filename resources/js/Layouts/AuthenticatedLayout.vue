<script setup>
import Sidebar from "@/Components/Dashboard/Sidebar.vue";
import Navbar from "@/Components/Dashboard/Navbar.vue";
import { useLocalStorage } from "@vueuse/core";

const isSidebarCollapsed = useLocalStorage('sidebar-collapsed', false);
</script>

<template>
    <div dir="rtl" class="flex flex-col h-screen bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-200">
        <!-- شريط العلوى -->
        <Navbar
            :user="{ name: 'أحمد', avatar: 'https://via.placeholder.com/40' }"
            @toggle-sidebar="isSidebarCollapsed = !isSidebarCollapsed"
        />

        <!-- المحتوى الرئيسي -->
        <div class="flex flex-1 overflow-hidden">
            <!-- القائمة الجانبية -->
            <Sidebar :collapsed="isSidebarCollapsed" @toggle-collapse="isSidebarCollapsed = !isSidebarCollapsed" />

            <!-- المحتوى الرئيسي -->
            <main class="flex-1 p-6 overflow-y-auto">
                <div class="">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
