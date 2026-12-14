<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const page = usePage();
const titles = {
  Landing: 'Find jobs and hire talent', LogIn: 'Sign in', RegisterDetails: 'Finish registration',
  'Auth/ForgotPassword': 'Forgot password', 'Auth/ResetPassword': 'Reset password',
  'Messages/Inbox': 'Messages', 'Applications/ViewApplication': 'Applicants', 'Jobs/Create': 'Post a job',
  'Jobs/Edit': 'Edit job', AppliedJobs: 'My applications', PostedJobs: 'My postings',
  'Resume/Edit': 'Resume and skills', Chat: 'Assistant', JobDetails: 'Job details',
};
const title = computed(() => titles[page.component] || page.component);
</script>
<template><Head :title="title" /></template>
