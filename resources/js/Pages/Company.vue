<script setup>
import AppLayout from '@/Layout/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import JobCard from '@/Components/JobCard.vue';
import { Link } from '@inertiajs/vue3';
defineProps({ company: Object, jobs: Object });
</script>
<template>
  <AppLayout>
    <div class="page">
      <Link href="/jobs" class="text-sm text-indigo-700">← All jobs</Link>
      <h1 class="mt-4 text-3xl font-bold">{{ company.name }}</h1>
      <p v-if="company.description" class="mt-3 max-w-2xl whitespace-pre-line text-gray-600">{{ company.description }}</p>
      <h2 class="mb-4 mt-8 text-lg font-semibold">Open jobs ({{ jobs.total }})</h2>
      <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        <JobCard v-for="job in jobs.data" :key="job.id" :job="job" />
      </div>
      <p v-if="!jobs.total">This employer has no open jobs right now.</p>
      <Pagination v-if="jobs.last_page > 1" :links="jobs.links" />
    </div>
  </AppLayout>
</template>
