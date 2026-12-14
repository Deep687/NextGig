<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ status: Number });
</script>
<template>
  <main class="grid min-h-screen place-items-center bg-gray-50 p-5">
    <section class="card card-body max-w-md text-center">
      <p class="font-bold text-indigo-700">NextGig · {{ status }}</p>
      <h1 class="my-3 text-2xl font-semibold">{{ status === 404 ? 'Page not found' : 'Something went wrong' }}</h1>
      <p class="mb-6 text-sm text-gray-600">{{ status === 404 ? 'The link may be out of date or the listing may have been removed.' : 'Please try again in a few minutes.' }}</p>
      <Link class="btn-primary" href="/">Back to home</Link>
    </section>
  </main>
</template>
