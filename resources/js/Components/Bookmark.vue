<script setup>
import { router } from '@inertiajs/vue3';
import { Bookmark } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ job: Object, saved: Boolean });
const busy = ref(false);
function change() {
  busy.value = true;
  router.visit('/jobs/' + props.job.id + '/bookmark', {
    method: props.saved ? 'delete' : 'put', preserveScroll: true, preserveState: true,
    onFinish: () => { busy.value = false; },
  });
}
</script>

<template>
  <button v-if="saved || job.is_open" type="button" :disabled="busy" :aria-pressed="saved"
    :aria-label="(saved ? 'Unsave ' : 'Save ') + job.title" class="btn-secondary btn-sm text-indigo-700" @click="change">
    <Bookmark class="h-4 w-4" :class="saved && 'fill-current'" /> {{ saved ? 'Saved' : 'Save' }}
  </button>
</template>
