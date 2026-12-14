<script setup>
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { Plus, X } from 'lucide-vue-next';

const props = defineProps({ tags: { type: Array, required: true }, errors: Object });
const selected = defineModel({ type: Array, required: true });
const added = ref([]);
const query = ref('');
const busy = ref(false);
const error = ref('');
const name = computed(() => query.value.trim().replace(/\s+/g, ' '));
const term = computed(() => name.value.toLowerCase());
const all = computed(() => [...props.tags, ...added.value.filter(t => !props.tags.some(tag => tag.id === t.id))]);
const chosen = computed(() => all.value.filter(t => selected.value.includes(t.id)));
const options = computed(() => all.value.filter(t => !selected.value.includes(t.id) && t.name.toLowerCase().includes(term.value)));
const exists = computed(() => all.value.some(t => t.name.toLowerCase() === term.value));
const invalid = computed(() => Object.entries(props.errors || {}).find(([key]) => key === 'tags' || key.startsWith('tags.'))?.[1]);
watch(query, () => { error.value = ''; });

function choose(tag) {
  selected.value = [...new Set([...selected.value, tag.id])];
  query.value = '';
}
async function create() {
  if (!term.value || exists.value || busy.value) return;
  busy.value = true;
  try {
    const { data } = await axios.post('/create-tags', { name: name.value }, { headers: { Accept: 'application/json' } });
    if (!data.id) throw new Error();
    added.value.push(data);
    choose(data);
  } catch (e) {
    error.value = e.response?.data?.errors?.name?.[0] || 'Could not create this tag. Please try again.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <fieldset class="min-w-0 space-y-3">
    <legend class="card-title">Job tags ({{ chosen.length }})</legend>
    <p class="text-sm text-gray-600">Choose the skills required for this job. They help candidates find the role and affect match scores.</p>
    <div v-if="chosen.length" class="flex flex-wrap gap-2">
      <button v-for="tag in chosen" :key="tag.id" type="button" :aria-label="'Remove ' + tag.name"
        class="inline-flex max-w-full items-center gap-2 rounded-full bg-indigo-100 px-3 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-200"
        @click="selected = selected.filter(id => id !== tag.id)">
        <span class="min-w-0 [overflow-wrap:anywhere]">{{ tag.name }}</span><X class="h-4 w-4 shrink-0" />
      </button>
    </div>
    <input v-model="query" class="input" type="search" aria-label="Search job tags" maxlength="60"
      placeholder="Search skills, e.g. Laravel" :disabled="busy" @keydown.enter.prevent="options.length === 1 && choose(options[0])" />
    <div v-if="options.length" class="flex max-h-44 flex-wrap gap-2 overflow-y-auto p-1">
      <button v-for="tag in options.slice(0, 8)" :key="tag.id" type="button" class="btn-secondary btn-sm max-w-full rounded-full [overflow-wrap:anywhere]"
        @click="choose(tag)"><Plus class="h-3.5 w-3.5 shrink-0" />{{ tag.name }}</button>
    </div>
    <p v-else class="text-sm text-gray-500">{{ term ? (exists ? 'Already selected.' : 'No matching tags.') : 'Type a skill to add another tag.' }}</p>
    <p v-if="options.length > 8" class="text-xs text-gray-600">Showing 8 of {{ options.length }}. Type to narrow the list.</p>
    <button v-if="term && !exists" type="button" class="btn-secondary max-w-full [overflow-wrap:anywhere]" :disabled="busy" @click="create">
      {{ busy ? 'Creating…' : 'Create and select “' + name + '”' }}
    </button>
    <p v-if="error || invalid" role="alert" class="text-sm text-red-700">{{ error || invalid }}</p>
  </fieldset>
</template>
