<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
  links: {
    type: Array,
    required: true,
  },
});

// --- دالة مساعدة لتحديد النص الصحيح للرابط ---
const getLinkLabel = (link) => {
  // تحقق من النص الافتراضي لـ Previous في Laravel (قد يتضمن &laquo;)
  if (link.label.includes('&laquo;') || link.label.toLowerCase().includes('previous')) {
    return 'السابق';
  }
  // تحقق من النص الافتراضي لـ Next في Laravel (قد يتضمن &raquo;)
  if (link.label.includes('&raquo;') || link.label.toLowerCase().includes('next')) {
    return 'التالي';
  }
  // إذا لم يكن أياً منهما، فهو غالباً رقم صفحة، أرجعه كما هو
  return link.label;
};
</script>

<template>
  <div v-if="links.length > 3">
    <div class="flex flex-wrap -mb-1 justify-center">
      <template v-for="(link, key) in links" :key="key">

        <div
            v-if="link.url === null"
            class="mr-1 mb-1 px-3 py-2 text-sm leading-4 text-gray-400 border rounded cursor-not-allowed"
            v-html="getLinkLabel(link)"
        />

        <Link
            v-else
            class="mr-1 mb-1 px-3 py-2 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500"
            :class="{ 'bg-black text-white font-bold border-b-2 border-gray-300 shadow': link.active }"
            :href="link.url"
            preserve-scroll
            v-html="getLinkLabel(link)"
        />
      </template>
    </div>
  </div>
</template>