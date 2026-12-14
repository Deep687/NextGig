<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ application: Object, employer: Boolean });
const localTime = ref('');
const form = useForm({ at: '', response: '' });
function send(response) {
  form.at = props.employer ? new Date(localTime.value).toISOString() : props.application.interview_at;
  form.response = response;
  form.put('/applications/' + props.application.id + (props.employer ? '/interview' : '/response'), {
    preserveScroll: true,
    onSuccess: () => { localTime.value = ''; },
  });
}
</script>
<template>
  <div v-if="application.application_status === 'interview' && (employer || application.interview_at)" class="my-3 space-y-2 rounded-lg bg-indigo-50 p-3 text-sm">
    <p v-if="application.interview_at">
      Interview · {{ new Date(application.interview_at).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) }}
      ({{ Intl.DateTimeFormat().resolvedOptions().timeZone }}) · {{ application.interview_response }}
    </p>
    <form v-if="employer" class="space-y-2" @submit.prevent="send('')">
      <label class="label">Propose a time ({{ Intl.DateTimeFormat().resolvedOptions().timeZone }})
        <input type="datetime-local" v-model="localTime" required class="input mt-1 min-w-0" />
      </label>
      <button class="btn-primary btn-sm" :disabled="form.processing || !localTime">Send proposal</button>
    </form>
    <div v-else-if="application.interview_response === 'pending' && Date.parse(application.interview_at) > Date.now()" class="flex gap-2">
      <button class="btn-primary btn-sm" :disabled="form.processing" @click="send('accepted')">Accept</button>
      <button class="btn-secondary btn-sm" :disabled="form.processing" @click="send('declined')">Decline</button>
    </div>
    <p role="alert" class="text-red-700" v-if="form.hasErrors">{{ Object.values(form.errors)[0] }}</p>
  </div>
</template>
