<script setup>
import AppLayout from '@/Layout/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Link } from '@inertiajs/vue3';
defineProps({ notices: Object });
</script>
<template>
  <AppLayout>
    <div class="page-narrow">
      <h1 class="text-2xl font-bold">Notifications</h1>
      <p class="mt-2 text-sm text-gray-600">Application updates and interview invitations appear here.</p>
      <Link v-if="notices.data.length && $page.props.unreadNotices" as="button" method="post" href="/notifications/read"
        :data="{ through: notices.data[0].id }" class="btn-secondary mt-4">Mark these and older updates as read</Link>
      <ul class="card mt-5 divide-y">
        <li v-for="item in notices.data" :key="item.id">
          <Link :href="item.href" class="block p-4 hover:bg-gray-50">
            <span v-if="!item.read_at" class="badge mr-2 bg-indigo-100 text-indigo-700">New</span>
            {{ item.body }}
            <time class="mt-1 block text-xs text-gray-500">{{ new Date(item.created_at).toLocaleString() }}</time>
          </Link>
        </li>
        <li v-if="!notices.data.length" class="p-6 text-center">No updates yet</li>
      </ul>
      <Pagination v-if="notices.last_page > 1" :links="notices.links" />
    </div>
  </AppLayout>
</template>
