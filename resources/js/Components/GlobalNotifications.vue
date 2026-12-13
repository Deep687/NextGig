<script setup>
import { computed, nextTick, onUnmounted, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useNotificationStore } from '@/store/notifications';
import { notify } from '@/utils/toast';

/**
 * Rendered once next to every page (app.js):
 *  - shows server notifications and validation errors across page visits;
 *  - keeps the real-time connection pointed at whoever is signed in, so toasts and badges work
 *    straight after login (no full reload) and stop after logout.
 */
const page = usePage();
const store = useNotificationStore();

const flash = computed(() => page.props.flash ?? {});
let lastFlashId = null;
watch(() => flash.value.id, (id) => {
  if (!id || id === lastFlashId) return;
  lastFlashId = id;
  const { success, status, error } = flash.value;
  // Toastification mounts its container on the next tick on first load.
  nextTick(() => {
    if (success || status) notify({ variant: 'success', body: success || status, id: `flash-${id}` });
    if (error) notify({ variant: 'error', body: error, id: `flash-${id}-e` });
  });
}, { immediate: true });

const stopErrors = router.on('error', ({ detail }) => {
  const body = Object.values(detail.errors).flat().find(message => typeof message === 'string');
  if (body && !flash.value.error) notify({ variant: 'error', body });
});
onUnmounted(stopErrors);

watch(() => page.props.auth?.user?.id ?? null, (id) => {
  if (id) {
    store.connect(id);
    store.fetchUnreadCount();
  } else {
    store.disconnect();
  }
}, { immediate: true });
</script>

<template>
  <span hidden></span>
</template>
