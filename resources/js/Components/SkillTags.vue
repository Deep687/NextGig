<script setup>
import { computed } from 'vue';
const props = defineProps({ tags: { type: Array, default: () => [] }, compact: Boolean });
const names = computed(() => {
  const unique = new Map();
  for (const tag of props.tags ?? []) {
    const name = tag.name?.trim();
    if (name) unique.set(name.toLowerCase(), name);
  }
  return [...unique.values()];
});
</script>
<template>
  <ul v-if="names.length" class="flex min-w-0 flex-wrap items-center gap-1.5" aria-label="Skills">
    <li v-for="name in compact ? names.slice(0, 3) : names" :key="name"
      class="rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-800"
      :class="compact ? 'truncate max-w-[min(100%,10rem)]' : 'max-w-full [overflow-wrap:anywhere]'" :title="name">{{ name }}</li>
    <li v-if="compact && names.length > 3" class="rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">
      +{{ names.length - 3 }} more
    </li>
  </ul>
</template>
