<script setup>
import AppLayout from '../Layout/AppLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Pagination from '../Components/Pagination.vue';
import { ref, computed, watch } from 'vue';
import JobCard from '@/Components/JobCard.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Tabs from '@/Components/UI/Tabs.vue';
import withRecentlyPostedBanner from '@/Components/withRecentlyPostedBanner.vue';
import { PlusIcon, SearchIcon } from 'lucide-vue-next';

// Props
const props = defineProps({
  jobListings: {
    type: Object,
    required: true
  },
  isEmployer: {
    type: Boolean,
    default: false
  },
  isJobSeeker: {
    type: Boolean,
    default: false
  },
  tags: {
    type: Array,
    default: () => []
  }
});

const page = usePage();
const params = computed(() => new URL(page.url, window.location.origin).searchParams);
const keyword = computed(() => params.value.get('q') || '');
const selectedTag = computed(() => params.value.get('tag') || '');
const sortByMatch = computed(() => props.isJobSeeker && params.value.get('sort') === 'match');
const searchQuery = ref(keyword.value);
const busy = ref(false);
const filtered = computed(() => keyword.value || selectedTag.value);
watch(() => page.url, () => { searchQuery.value = keyword.value; });

function browse({ q = searchQuery.value.trim(), tag = selectedTag.value, match = sortByMatch.value } = {}) {
  if (busy.value) return;
  busy.value = true;
  router.get('/jobs', {
    ...(q && { q }),
    ...(tag && { tag }),
    ...(match && { sort: 'match' }),
  }, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => { busy.value = false; },
  });
}
const setTab = key => browse({ match: key === 'match' });
function clearFilters() {
  searchQuery.value = '';
  browse({ q: '', tag: '' });
}
</script>

<template>
  <AppLayout>
    <div class="page">

        <PageHeader title="Jobs" :subtitle="isJobSeeker ? 'Every job shows how well it matches your skills.' : 'Browse every open role on NextGig.'">
          <template v-if="isEmployer" #actions>
            <Link href="/jobs/create" class="btn-primary"><PlusIcon class="h-4 w-4" /> Post a job</Link>
          </template>
          <template v-if="isJobSeeker" #tabs>
            <Tabs :model-value="sortByMatch ? 'match' : 'all'" @update:model-value="setTab" :tabs="[{ key: 'all', label: 'All jobs' }, { key: 'match', label: 'Best matches' }]" label="Job list" />
          </template>
        </PageHeader>

      <form class="card space-y-4 p-4 sm:p-5" @submit.prevent="browse()">
        <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_14rem_auto]">
          <label class="min-w-0 sm:col-span-2 md:col-span-1">
            <span class="label mb-1">Search jobs</span>
            <input v-model="searchQuery" type="search" class="input" placeholder="Job title, company or skill"
              @search="!searchQuery && keyword && browse({ q: '' })" />
          </label>
          <label class="min-w-0">
            <span class="label mb-1">Filter by tag</span>
            <select class="input" :value="selectedTag" :disabled="busy" @change="browse({ tag: $event.target.value })">
              <option value="">All tags</option>
              <option v-if="selectedTag && !tags.some(t => t.name === selectedTag)" :value="selectedTag">{{ selectedTag }}</option>
              <option v-for="tag in tags" :key="tag.id" :value="tag.name">{{ tag.name }} ({{ tag.job_listings_count }})</option>
            </select>
          </label>
          <button type="submit" class="btn-primary" :disabled="busy"><SearchIcon class="h-4 w-4" /> Search</button>
        </div>
      </form>

      <div class="my-5 flex flex-wrap items-center justify-between gap-2 text-sm">
        <p role="status" class="text-gray-600">
          <template v-if="busy">Updating jobs…</template>
          <template v-else>{{ jobListings.total }} {{ jobListings.total === 1 ? 'job' : 'jobs' }}<span v-if="keyword"> for “{{ keyword }}”</span><span v-if="selectedTag"> tagged {{ selectedTag }}</span></template>
        </p>
        <button v-if="filtered" type="button" class="font-medium text-indigo-700 hover:underline" :disabled="busy" @click="clearFilters">Clear filters</button>
      </div>

      <div v-if="jobListings.data.length" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3" :aria-busy="busy">
        <Link v-for="job in jobListings.data" :key="job.id" :href="'/jobs/' + job.id" class="block min-w-0">
          <withRecentlyPostedBanner :job="job">
            <JobCard :job="job" />
          </withRecentlyPostedBanner>
        </Link>
      </div>
      <div v-else class="card px-4 py-12 text-center">
        <h3 class="card-title">{{ filtered ? 'No jobs match these filters' : 'No jobs to show on this page' }}</h3>
        <p class="mt-2 text-sm text-gray-600">{{ filtered ? 'Try another keyword or choose a different tag.' : 'Check back later for new openings.' }}</p>
        <Link v-if="jobListings.current_page > 1" href="/jobs" class="btn-secondary mt-4">Back to all jobs</Link>
      </div>
      <Pagination v-if="jobListings.last_page > 1" :links="jobListings.links" />
    </div>
  </AppLayout>
</template>
