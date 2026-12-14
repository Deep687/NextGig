<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/Layout/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import AccountTabs from '@/Components/UI/AccountTabs.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({ tags: { type: Array, default: () => [] } });
const create = useForm({ name: '' });
const remove = useForm({ tags: [] });
const limit = ref(12);
const query = ref('');
const mine = ref(false);
const confirming = ref(false);
const pending = computed(() => create.processing || remove.processing);
const normalize = text => text.trim().replace(/\s+/g, ' ').toLowerCase();
const existing = computed(() => props.tags.find(t => normalize(t.name) === normalize(create.name)));
const visible = computed(() => props.tags.filter(t => (!mine.value || t.mine) && normalize(t.name).includes(normalize(query.value))));
const selected = computed(() => props.tags.filter(t => remove.tags.includes(t.id)));

function add() {
  if (!create.name.trim() || existing.value || pending.value) return;
  create.post('/create-tags', {
    preserveScroll: true,
    onSuccess: () => {
      create.reset();
      query.value = '';
    },
  });
}
function destroy() {
  if (pending.value || !remove.tags.length) return;
  confirming.value = false;
  remove.post('/delete-tags', { preserveScroll: true, onSuccess: () => remove.reset() });
}
</script>

<template>
  <AppLayout>
    <div class="page-narrow">
      <PageHeader title="Job tags" subtitle="Manage the skills employers can add to job listings.">
        <template #tabs><AccountTabs /></template>
      </PageHeader>
      <form class="card card-body" @submit.prevent="add">
        <label for="new-tag" class="label">Create a shared tag</label>
        <div class="mt-2 flex flex-col gap-2 sm:flex-row">
          <input id="new-tag" v-model="create.name" class="input min-w-0" maxlength="60" placeholder="Skill name, e.g. Vue.js"
            :disabled="pending" @input="create.clearErrors()" />
          <button class="btn-primary shrink-0" :disabled="pending || !create.name.trim() || !!existing">
            <Plus class="h-4 w-4" />{{ create.processing ? 'Creating…' : 'Create tag' }}
          </button>
        </div>
        <p v-if="create.errors.name" role="alert" class="mt-2 text-sm text-red-700">{{ create.errors.name }}</p>
        <p v-else-if="existing" class="mt-2 text-sm text-indigo-700" role="status">“{{ existing.name }}” is already available when posting a job.</p>
      </form>

      <section class="card mt-6">
        <div class="space-y-3 border-b p-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="card-title">Tag library ({{ visible.length }})</h2>
            <label class="flex items-center gap-2 text-sm text-gray-700">
              <input v-model="mine" type="checkbox" class="rounded text-indigo-600" /> Created by me
            </label>
          </div>
          <input v-model="query" type="search" placeholder="Search tags" aria-label="Search tags" class="input" />
          <p class="text-xs text-gray-600">You can delete tags you created if no other employer uses them.</p>
          <div v-if="selected.length" class="flex flex-wrap items-center justify-between gap-2">
            <button class="btn-ghost btn-sm" :disabled="pending" @click="remove.reset()">Clear selection</button>
            <button type="button" class="btn-danger btn-sm" :disabled="pending" @click="confirming = true">
              <Trash2 class="h-4 w-4" /> Delete selected ({{ selected.length }})
            </button>
          </div>
          <p v-if="remove.hasErrors" role="alert" class="text-sm text-red-700">{{ Object.values(remove.errors)[0] }}</p>
        </div>
        <ul v-if="visible.length" class="divide-y">
          <li v-for="tag in visible.slice(0, limit)" :key="tag.id">
            <label class="flex items-center gap-3 p-4" :class="tag.can_delete && 'cursor-pointer hover:bg-gray-50'">
              <input v-if="tag.can_delete" v-model="remove.tags" :disabled="pending" type="checkbox" :value="tag.id"
                :aria-label="'Select ' + tag.name" class="rounded text-indigo-600" />
              <span class="min-w-0 flex-1 text-sm font-medium text-gray-900">{{ tag.name }}</span>
              <span class="text-xs text-gray-500">{{ tag.uses }} {{ tag.uses === 1 ? 'job' : 'jobs' }}</span>
              <span class="badge bg-gray-100 text-gray-700">{{ tag.can_delete ? 'Yours' : 'Shared' }}</span>
            </label>
          </li>
        </ul>
        <div v-else class="p-6 text-center text-sm text-gray-600">
          <p>{{ query.trim() ? 'No matching tags.' : mine ? 'You haven’t created any tags yet.' : 'Create your first tag above.' }}</p>
          <button v-if="query || mine" class="btn-ghost mt-2" @click="query = ''; mine = false">Show all tags</button>
        </div>
        <button v-if="visible.length > limit" class="btn-ghost w-full" @click="limit += 12">Show more tags ({{ visible.length - limit }} remaining)</button>
      </section>
      <ConfirmDialog v-if="confirming" title="Delete selected tags?" danger confirm-label="Delete"
        :message="'This removes ' + selected.map(t => t.name).join(', ') + ' from your job listings and may change match scores.'"
        @cancel="confirming = false" @confirm="destroy" />
    </div>
  </AppLayout>
</template>
