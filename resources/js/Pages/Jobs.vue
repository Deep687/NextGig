<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search, SlidersHorizontal, Plus } from 'lucide-vue-next';
import AppLayout from '@/Layout/AppLayout.vue';
import JobCard from '@/Components/JobCard.vue';
import Pagination from '@/Components/Pagination.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Tabs from '@/Components/UI/Tabs.vue';

defineProps({ jobListings: Object, isEmployer: Boolean, isJobSeeker: Boolean, tags: Array });
const page = usePage();
const fields = ['q', 'tag', 'location', 'salary', 'years', 'employment_type', 'work_mode'];
const params = computed(() => new URL(page.url, window.location.origin).searchParams);
const current = computed(() => Object.fromEntries(fields.map(k => [k, params.value.get(k) || ''])));
const draft = ref({ ...current.value });
const tab = computed(() => params.value.get('saved') === '1' ? 'saved' : params.value.get('sort') === 'match' ? 'match' : 'all');
const tabs = [{ key: 'all', label: 'All jobs' }, { key: 'match', label: 'Best matches' }, { key: 'saved', label: 'Saved' }];
const applied = computed(() => Object.entries(current.value).filter(([, value]) => value));
const advanced = computed(() => applied.value.filter(([key]) => key !== 'q').length);
const expanded = ref(false);
const busy = ref(false);
const prefix = { q: 'Search', tag: 'Skill', location: 'Location', years: 'Experience', salary: 'Min. salary', employment_type: 'Type', work_mode: 'Work' };
watch(() => page.url, () => { draft.value = { ...current.value }; });

function visit(key = tab.value, values = draft.value) {
  if (busy.value) return;
  busy.value = true;
  const filters = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== '' && v != null));
  router.get('/jobs', {
    ...filters,
    ...(key === 'match' && { sort: 'match' }),
    ...(key === 'saved' && { saved: 1 }),
  }, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { expanded.value = false; draft.value = { ...current.value }; },
    onFinish: () => { busy.value = false; },
  });
}
</script>

<template>
  <AppLayout>
    <div class="page">
      <PageHeader title="Jobs" :subtitle="tab === 'saved' ? 'Your bookmarked jobs, including closed listings.' : 'Find your next role by title, company or skill.'">
        <template v-if="isEmployer" #actions>
          <Link href="/jobs/create" class="btn-primary"><Plus class="h-4 w-4" /> Post a job</Link>
        </template>
        <template v-if="isJobSeeker" #tabs>
          <Tabs :model-value="tab" @update:model-value="visit($event, current)" :tabs="tabs" label="Job list" />
        </template>
      </PageHeader>

      <form class="card space-y-3 p-3 sm:p-5" role="search" @submit.prevent="visit()">
        <div class="grid min-w-0 grid-cols-2 gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
          <input type="search" v-model.trim="draft.q" aria-label="Search jobs" maxlength="150" placeholder="Title, company or skill"
            class="input col-span-2 h-11 min-w-0 text-base sm:col-span-1" />
          <button type="button" class="btn-secondary h-11 gap-1.5 px-2" aria-controls="job-filters" :aria-expanded="expanded" @click="expanded = !expanded">
            <SlidersHorizontal class="h-4 w-4" /> Filters {{ advanced ? '(' + advanced + ')' : '' }}
          </button>
          <button class="btn-primary h-11 px-2 sm:px-5" type="submit" :disabled="busy"><Search class="h-4 w-4" /> Search</button>
        </div>
        <div v-show="expanded" id="job-filters" class="grid grid-cols-1 gap-3 border-t pt-4 sm:grid-cols-2 lg:grid-cols-3">
          <label class="label min-w-0">Skill tag
            <select v-model="draft.tag" class="input mt-1 min-w-0">
              <option value="">All tags</option>
              <option v-if="draft.tag && !tags.some(t => t.name === draft.tag)" :value="draft.tag">{{ draft.tag }}</option>
              <option v-for="tag in tags" :key="tag.id" :value="tag.name">{{ tag.name }} ({{ tag.job_listings_count }})</option>
            </select>
          </label>
          <label class="label">Location<input v-model.trim="draft.location" class="input mt-1" placeholder="City or region" maxlength="120" /></label>
          <label class="label">Work arrangement<select v-model="draft.work_mode" class="input mt-1">
            <option value="">Any arrangement</option><option>Remote</option><option>Hybrid</option><option>On-site</option>
          </select></label>
          <label class="label">Employment type<select v-model="draft.employment_type" class="input mt-1">
            <option value="">Any type</option><option>Full-time</option><option>Part-time</option><option>Internship</option><option>Contract</option><option>Temporary</option>
          </select></label>
          <label class="label">Minimum annual salary (₹)<input type="number" min="0" max="99999999" class="input mt-1" v-model="draft.salary" placeholder="Any salary" /></label>
          <label class="label">Years of experience you have<input type="number" min="0" max="60" class="input mt-1" v-model="draft.years" placeholder="Any experience" /></label>
          <div class="flex flex-wrap justify-end gap-2 sm:col-span-2 lg:col-span-3">
            <button type="button" class="btn-ghost" :disabled="busy" @click="visit(tab, {})">Reset</button>
            <button class="btn-primary" :disabled="busy">Apply filters</button>
          </div>
        </div>
        <div v-if="applied.length" class="flex flex-wrap items-center gap-2">
          <button v-for="[key, value] in applied" :key="key" type="button" :disabled="busy" :aria-label="'Remove ' + prefix[key] + ' ' + value"
            class="flex max-w-full items-center gap-2 rounded-md bg-indigo-50 px-3 py-2 text-left text-sm text-indigo-800" @click="visit(tab, { ...current, [key]: '' })">
            <span class="min-w-0 truncate">{{ prefix[key] }} · {{ value }}</span> ×
          </button>
          <button type="button" :disabled="busy" class="btn-ghost btn-sm" @click="visit(tab, {})">Clear all</button>
        </div>
      </form>
      <p role="status" class="my-4 text-sm text-gray-600">{{ busy ? 'Updating jobs…' : jobListings.total + (jobListings.total === 1 ? ' job' : ' jobs') }}</p>
      <div v-if="busy" class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3" aria-hidden="true">
        <div v-for="n in 3" :key="n" class="card space-y-4 p-5 motion-safe:animate-pulse">
          <div class="h-5 w-2/3 rounded bg-gray-200" /><div class="h-4 w-1/3 rounded bg-gray-100" /><div class="h-20 rounded bg-gray-100" />
        </div>
      </div>
      <div v-else-if="jobListings.data.length" class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        <JobCard v-for="job in jobListings.data" :key="job.id" :job="job" :can-save="isJobSeeker" />
      </div>
      <div v-else class="card px-4 py-12 text-center">
        <h2 class="card-title">{{ applied.length ? 'No jobs match these filters' : tab === 'saved' ? 'No saved jobs on this page' : 'No openings on this page' }}</h2>
        <p v-if="tab === 'saved' && !applied.length" class="mt-2 text-sm text-gray-600">Choose Save on a job to find it here.</p>
        <Link href="/jobs" class="btn-secondary mt-4" v-if="applied.length || tab !== 'all' || jobListings.current_page > 1">Browse all jobs</Link>
      </div>
      <Pagination v-if="!busy && jobListings.last_page > 1" :links="jobListings.links" />
    </div>
  </AppLayout>
</template>
