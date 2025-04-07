<script setup>
defineProps({
    value: {
        type: String,
    },
    required: {
        type: Boolean,
    },
  optional: {
      type: Boolean,
  }
});
</script>

<template>
    <label class="block font-medium text-sm text-gray-700">
        <span v-if="value">{{ value }}<span v-if="required" class="text-red-600">*</span><span v-else-if="optional" class="text-gray-400"> (اختياري)</span></span>
        <span v-else><slot /></span>
    </label>
</template>
