<script setup>
import { Link } from '@inertiajs/vue3';
import { MapPin, Banknote } from 'lucide-vue-next';
import Bookmark from './Bookmark.vue';
import SkillTags from './SkillTags.vue';

defineProps({ job: Object, canSave: Boolean });
const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 });
const posted = date => new Date(date).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
const recent = date => Date.now() - Date.parse(date) < 3 * 86400000;
</script>

<template>
  <article class="card relative flex h-full min-w-0 flex-col gap-3 p-4 transition hover:border-indigo-300 hover:shadow-md focus-within:ring-2 focus-within:ring-indigo-500 sm:p-5">
    <div class="flex flex-wrap items-center gap-2">
      <span v-if="job.is_open === false" class="badge bg-red-50 text-red-700">Closed</span>
      <span v-else-if="recent(job.created_at)" class="badge bg-green-50 text-green-700">New</span>
      <span v-if="job.match_score != null" class="badge bg-indigo-50 text-indigo-800">{{ job.match_score }}% match</span>
      <span v-if="job.created_at" class="ml-auto text-xs text-gray-500">{{ posted(job.created_at) }}</span>
    </div>
    <div>
      <h2 class="text-lg font-semibold leading-snug text-gray-900 [overflow-wrap:anywhere]">
        <Link :href="'/jobs/' + job.id" class="after:absolute after:inset-0 after:rounded-xl hover:text-indigo-700">{{ job.title }}</Link>
      </h2>
      <p v-if="job.employer?.name" class="mt-1 text-sm text-gray-600">{{ job.employer.name }}</p>
    </div>
    <div class="space-y-1.5 text-sm text-gray-700">
      <p v-if="job.location || job.work_mode || job.employment_type" class="flex items-start gap-2">
        <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" />{{ [job.location, job.work_mode, job.employment_type].filter(Boolean).join(' · ') }}
      </p>
      <p class="flex items-center gap-2"><Banknote class="h-4 w-4 shrink-0 text-gray-400" />{{ Number(job.salary) > 0 ? money.format(job.salary) + ' per year' : 'Salary not specified' }}</p>
      <p v-if="job.expires_on && job.is_open" class="text-xs">Apply by {{ job.expires_on }}</p>
    </div>
    <p class="line-clamp-2 text-sm leading-6 text-gray-600">{{ job.description }}</p>
    <SkillTags compact :tags="job.tags" />
    <div class="mt-auto flex min-h-12 flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3">
      <span class="text-sm font-semibold text-indigo-700">View job →</span>
      <Bookmark v-if="canSave" class="relative z-10" :job="job" :saved="!!job.saved" />
    </div>
  </article>
</template>
