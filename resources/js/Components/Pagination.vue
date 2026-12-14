<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: { type: Array, required: true } });
const label = text => text.replace('&laquo;', '«').replace('&raquo;', '»');
</script>

<template>
  <nav aria-label="Job results pages" class="mt-6 flex flex-wrap justify-center gap-1">
    <template v-for="(link, index) in links" :key="index">
      <Link v-if="link.url && !link.active" :href="link.url"
        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg border bg-white px-3 text-sm font-medium text-gray-700 hover:border-indigo-400 hover:text-indigo-700">
        {{ label(link.label) }}
      </Link>
      <span v-else :aria-current="link.active ? 'page' : undefined"
        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm"
        :class="link.active ? 'bg-indigo-600 font-semibold text-white' : 'text-gray-500'">
        {{ label(link.label) }}
      </span>
    </template>
  </nav>
</template>
