<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';

const open = ref(false);
const toggle = ref(null);
const nav = ref(null);
function closeOutside(event) {
  if (!nav.value?.contains(event.target)) open.value = false;
}
onMounted(() => document.addEventListener('pointerdown', closeOutside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeOutside));

function dismiss() {
  if (!open.value) return;
  open.value = false;
  toggle.value?.focus();
}
</script>

<template>
  <nav ref="nav" aria-label="Main" class="sticky top-0 z-30 bg-white/95 shadow-sm backdrop-blur-md"
    @keydown.esc="dismiss" @focusout="$event.relatedTarget && !$event.currentTarget.contains($event.relatedTarget) && (open = false)">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-1 px-3 sm:px-6 md:h-20 lg:px-8">
      <Link href="/" class="text-2xl font-bold text-indigo-600 sm:text-3xl">NextGig</Link>
      <div class="flex items-center gap-1 sm:gap-3 md:order-last">
        <Link href="/login" class="btn-ghost px-2 py-3 sm:px-4">Log In</Link>
        <Link href="/register" class="btn-primary px-3 py-2.5 sm:px-4">Sign Up</Link>
        <button ref="toggle" type="button" aria-controls="public-links" :aria-expanded="open"
          :aria-label="open ? 'Close menu' : 'Open menu'" class="rounded-lg p-2.5 text-gray-700 hover:bg-gray-100 md:hidden"
          @click="open = !open">
          <component :is="open ? X : Menu" class="h-6 w-6" />
        </button>
      </div>
      <div id="public-links" :class="open ? 'flex' : 'hidden'" @click="open = false"
        class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] flex-col overflow-y-auto border-t bg-white p-3 text-gray-700 shadow-md md:static md:flex md:max-h-none md:flex-row md:gap-4 md:overflow-visible md:border-0 md:bg-transparent md:p-0 md:shadow-none lg:gap-8">
        <Link href="/jobs" class="rounded-md p-3 hover:text-indigo-600 md:px-0">Browse Jobs</Link>
        <a href="/#features" class="rounded-md p-3 hover:text-indigo-600 md:px-0">Features</a>
        <Link href="/contact" class="rounded-md p-3 hover:text-indigo-600 md:px-0">Contact</Link>
      </div>
    </div>
  </nav>
</template>
