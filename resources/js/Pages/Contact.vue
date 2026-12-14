<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Briefcase, Users, MessageSquare } from 'lucide-vue-next';
import Navbar from '@/Layout/Navbar.vue';
import Header from '@/Layout/Header.vue';
import { ROLE_EMPLOYER, ROLE_SEEKER } from '@/utils/nav';

const user = usePage().props.auth?.user;
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Header v-if="user" />
    <Navbar v-else />
    <main class="page mx-auto max-w-4xl">
      <div class="mx-auto max-w-xl py-6 text-center sm:py-12">
        <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Get in touch</h1>
        <p class="mt-3 text-gray-600">Use NextGig messages to ask about a role or follow up on an application.</p>
      </div>
      <div class="grid gap-5 sm:grid-cols-2">
        <section v-if="!user || user.role_id === ROLE_SEEKER" class="card card-body flex flex-col items-start">
          <Briefcase class="h-6 w-6 text-indigo-600" />
          <h2 class="mt-4 text-lg font-semibold">Contact an employer</h2>
          <p class="mb-6 mt-2 flex-1 text-sm leading-6 text-gray-600">Open a job listing and choose <strong>Message employer</strong>. You can ask a question before applying.</p>
          <Link class="btn-primary" :href="user ? '/jobs' : '/login'">{{ user ? 'Browse jobs' : 'Log in as a job seeker' }}</Link>
        </section>
        <section v-if="!user || user.role_id === ROLE_EMPLOYER" class="card card-body flex flex-col items-start">
          <Users class="h-6 w-6 text-indigo-600" />
          <h2 class="mt-4 text-lg font-semibold">Contact an applicant</h2>
          <p class="mb-6 mt-2 flex-1 text-sm leading-6 text-gray-600">Open Applicants, find someone who applied to your job and choose <strong>Message</strong> to discuss next steps.</p>
          <Link class="btn-primary" :href="user ? '/view-applications' : '/login'">{{ user ? 'View applicants' : 'Log in as an employer' }}</Link>
        </section>
        <section v-if="user" class="card card-body flex flex-col items-start">
          <MessageSquare class="h-6 w-6 text-indigo-600" />
          <h2 class="mt-4 text-lg font-semibold">Continue a conversation</h2>
          <p class="mb-6 mt-2 flex-1 text-sm leading-6 text-gray-600">Open your inbox to read replies or search your conversations by name.</p>
          <Link class="btn-primary" href="/messages">Open inbox</Link>
        </section>
      </div>
      <p v-if="!user" class="mt-8 text-center text-sm text-gray-600">Trouble signing in? <Link href="/forgot-password" class="font-medium text-indigo-700 hover:underline">Reset your password</Link></p>
    </main>
  </div>
</template>
