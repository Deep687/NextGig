<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  links: { type: Array, required: true },
  preserveScroll: Boolean,
});

const mobileStart = computed(() => {
  // Laravel puts Previous and Next at the ends. Keep three numbers around the current page.
  const current = props.links.findIndex(link => link.active);
  return Math.max(1, Math.min(current - 1, props.links.length - 4));
});

const direction = index => index === 0 ? ChevronLeft : index === props.links.length - 1 ? ChevronRight : null;
</script>

<template>
  <nav aria-label="Results pages" class="mt-6 flex flex-nowrap justify-center gap-1 whitespace-nowrap sm:flex-wrap">
    <component v-for="(link, index) in links" :key="index"
      :is="link.url && !link.active ? Link : 'span'"
      v-bind="link.url && !link.active ? { href: link.url, preserveScroll } : {}"
      :aria-current="link.active ? 'page' : undefined"
      class="min-h-11 min-w-11 items-center justify-center rounded-lg px-1 text-sm tabular-nums sm:min-h-10 sm:min-w-10 sm:px-3"
      :class="[
        direction(index) || (index >= mobileStart && index < mobileStart + 3) ? 'inline-flex' : 'hidden sm:inline-flex',
        link.active ? 'bg-indigo-600 font-semibold text-white'
          : link.url ? 'border bg-white font-medium text-gray-700 hover:border-indigo-400 hover:text-indigo-700'
          : 'text-gray-500',
      ]">
      <template v-if="direction(index)">
        <component :is="direction(index)" class="h-5 w-5 sm:hidden" aria-hidden="true" />
        <span class="sr-only sm:not-sr-only">{{ index === 0 ? 'Previous' : 'Next' }}</span>
      </template>
      <template v-else>{{ link.label }}</template>
    </component>
  </nav>
</template>
