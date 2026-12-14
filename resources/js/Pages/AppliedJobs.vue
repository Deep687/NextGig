<template>
  <AppLayout>
    <div class="page max-w-5xl">
        <PageHeader title="My applications" subtitle="Status updates appear here live, no need to refresh.">
          <template #tabs>
            <Tabs v-model="activeTab" :tabs="tabs" label="Application status" />
          </template>
        </PageHeader>

        <EmptyState v-if="!shown.length" :icon="ClipboardList"
          :title="applications.length ? emptyTitle : 'No applications yet'"
          :text="applications.length ? '' : 'Find a role that matches your skills and apply. You\'ll follow every step here.'">
          <Link v-if="!applications.length" href="/jobs?sort=match" class="btn-primary">See your best matches</Link>
        </EmptyState>

        <ul class="space-y-4">
          <li v-for="app in shown" :key="app.id"
              class="card card-body transition-shadow"
              :class="{ 'ring-2 ring-indigo-400': flashId === app.id }">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
              <div>
                <Link :href="`/jobs/${app.job_listing.id}`" class="text-lg font-semibold text-gray-900 hover:text-indigo-600">
                  {{ app.job_listing.title }}
                </Link>
                <p class="text-sm text-gray-500">{{ app.job_listing.employer?.name }}</p>
              </div>
              <span class="self-start rounded-full px-3 py-1 text-xs font-semibold" :class="stageBadgeClass(app.application_status)">
                {{ STAGE_LABELS[app.application_status] ?? app.application_status }}
              </span>
            </div>

            <Interview :application="app" />
            <!-- Timeline -->
            <ol class="mt-6 grid gap-2 sm:grid-cols-5" :aria-label="`Progress for ${app.job_listing.title}`">
              <li v-for="stage in PIPELINE" :key="stage" class="flex items-center gap-3 sm:block sm:text-center">
                <div class="h-2 w-5 shrink-0 rounded-full sm:w-full" :class="stageBarClass(app, stage)"></div>
                <p class="text-xs font-medium sm:mt-2" :class="reached(app, stage) ? 'text-gray-900' : 'text-gray-400'">
                  {{ STAGE_LABELS[stage] }}
                </p>
                <p v-if="reachedAt(app, stage)" class="ml-auto text-[11px] text-gray-500">{{ formatDate(reachedAt(app, stage)) }}</p>
              </li>
            </ol>
            <p v-if="app.application_status === 'rejected'" class="mt-4 text-sm text-red-700">
              The employer decided not to move forward ({{ formatDate(reachedAt(app, 'rejected')) }}). <span v-if="app.job_listing.is_open">You can apply again from the job page.</span>
            </p>
            <div class="mt-4 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
              <button v-if="GROUPS.active(app.application_status)" type="button" class="btn-ghost btn-sm text-red-700" @click="withdrawing = app">Withdraw application</button>
              <a v-if="app.has_resume_file" :href="`/applications/${app.id}/resume`" target="_blank" rel="noopener" class="btn-secondary btn-sm">
                <FileText class="h-4 w-4" /> View submitted resume
              </a>
              <Link :href="assistantLinkFor(app.job_listing.id, app.job_listing.title, app.application_status).href" class="btn-secondary btn-sm">
                <Sparkles class="h-4 w-4 text-indigo-600" /> {{ assistantLinkFor(app.job_listing.id, app.job_listing.title, app.application_status).label }}
              </Link>
              <Link v-if="app.job_listing.employer?.user_id" :href="`/messages/${app.job_listing.employer.user_id}?job=${app.job_listing.id}`" class="btn-ghost btn-sm">
                <MessageSquare class="h-4 w-4" /> Message employer
              </Link>
            </div>
          </li>
        </ul>
    </div>
    <ConfirmDialog v-if="withdrawing" title="Withdraw application?" danger confirm-label="Withdraw"
      :message="'This ends your application for ' + withdrawing.job_listing.title + '. You cannot reapply to this listing.'"
      @cancel="withdrawing = null" @confirm="withdraw" />
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layout/AppLayout.vue';
import Interview from '@/Components/Interview.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Tabs from '@/Components/UI/Tabs.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { ClipboardList, Sparkles, MessageSquare, FileText } from 'lucide-vue-next';
import { useNotificationStore } from '@/store/notifications';
import { PIPELINE, STAGE_LABELS, stageBadgeClass, assistantLinkFor } from '@/utils/stages';

const props = defineProps({
  appliedJobs: { type: Array, default: () => [] },
});

const applications = ref(props.appliedJobs.map((a) => ({ ...a, timeline: [...a.timeline] })));
const flashId = ref(null);
const withdrawing = ref(null);
function withdraw() {
  router.post('/applications/' + withdrawing.value.id + '/withdraw', {}, { preserveState: false });
  withdrawing.value = null;
}
watch(() => props.appliedJobs, list => {
  applications.value = list.map(a => ({ ...a, timeline: [...a.timeline] }));
});

// Tabs: Active (still in the pipeline) / Offers / Closed (not selected).
const GROUPS = {
  active: (s) => !['offer', 'rejected', 'withdrawn'].includes(s),
  offers: (s) => s === 'offer',
  closed: (s) => ['rejected', 'withdrawn'].includes(s),
};
const initialTab = new URLSearchParams(window.location.search).get('tab');
const activeTab = ref(GROUPS[initialTab] ? initialTab : 'active');
const countOf = (key) => applications.value.filter((a) => GROUPS[key](a.application_status)).length;
const tabs = computed(() => [
  { key: 'active', label: 'Active', count: countOf('active') },
  { key: 'offers', label: 'Offers', count: countOf('offers') },
  { key: 'closed', label: 'Closed', count: countOf('closed') },
]);
const shown = computed(() => applications.value.filter((a) => GROUPS[activeTab.value](a.application_status)));
const emptyTitle = computed(() => ({ active: 'No active applications', offers: 'No offers yet', closed: 'Nothing closed' }[activeTab.value]));
const store = useNotificationStore();

onMounted(() => store.clearApplicationUpdates());

// Live updates from the private user channel (see store/notifications.js).
watch(() => store.lastApplicationUpdate, (event) => {
  if (!event) return;
  const app = applications.value.find((a) => a.id === event.application_id);
  if (!app) return;
  app.application_status = event.status;
  app.timeline.push({ status: event.status, at: event.at });
  flashId.value = app.id;
  setTimeout(() => { if (flashId.value === app.id) flashId.value = null; }, 2500);
  store.clearApplicationUpdates();
});

const lastIndexOf = (app, stage) => {
  for (let i = app.timeline.length - 1; i >= 0; i--) {
    if (app.timeline[i].status === stage) return i;
  }
  return -1;
};

// The current run of the pipeline starts at the most recent "applied" (re-applications restart it).
const currentRun = (app) => {
  const start = lastIndexOf(app, 'applied');
  return start === -1 ? app.timeline : app.timeline.slice(start);
};

const reachedAt = (app, stage) => [...currentRun(app)].reverse().find((t) => t.status === stage)?.at ?? null;

const reached = (app, stage) => {
  if (['withdrawn', 'rejected'].includes(app.application_status)) return !!reachedAt(app, stage);
  return PIPELINE.indexOf(stage) <= PIPELINE.indexOf(app.application_status);
};

const stageBarClass = (app, stage) => {
  if (!reached(app, stage)) return 'bg-gray-200';
  if (['withdrawn', 'rejected'].includes(app.application_status)) return 'bg-gray-400';
  return stage === app.application_status ? 'bg-indigo-600' : 'bg-indigo-300';
};

const formatDate = (iso) => (iso ? new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) : '');
</script>
