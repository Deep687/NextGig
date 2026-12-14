<script setup>
import { useForm, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

defineProps({ options: Object, primary: Object });
const upload = useForm({ resume: null });
const file = ref(null);
const removing = ref(null);
function save() {
  upload.post('/resume/versions', { preserveScroll: true, onSuccess: () => {
    upload.reset();
    file.value.value = '';
  } });
}
function remove() {
  router.delete('/resume/versions/' + removing.value.id, { preserveScroll: true });
  removing.value = null;
}
</script>
<template>
  <section class="card card-body my-5">
    <h2 class="card-title">Application resumes</h2>
    <p class="mt-1 text-sm text-gray-600">Choose a default PDF for applications. Alternate PDFs keep your matching profile unchanged.</p>
    <ul class="my-3 divide-y">
      <li v-for="item in [...(primary ? [{ id: null, name: primary.name }] : []), ...options.versions]" :key="item.id ?? 'primary'"
        class="flex flex-wrap items-center gap-2 py-3 text-sm">
        <a :href="item.id ? '/resume/versions/' + item.id : '/resume/file'" target="_blank" rel="noopener" class="mr-auto text-indigo-700 hover:underline">{{ item.name }}</a>
        <span v-if="item.id === options.defaultId" class="badge bg-green-50 text-green-800">Default</span>
        <Link v-else href="/resume/default" method="put" as="button" :data="{id:item.id}" preserve-scroll class="btn-secondary btn-sm">Set default</Link>
        <button v-if="item.id" class="btn-ghost btn-sm text-red-700" @click="removing = item">Remove</button>
      </li>
    </ul>
    <form v-if="options.versions.length < 5" class="flex flex-wrap items-end gap-3" @submit.prevent="save">
      <label class="label min-w-0 flex-1 basis-52">Alternate PDF (up to 5 MB)
        <input ref="file" type="file" required accept=".pdf,application/pdf" class="input mt-2" @change="upload.resume = $event.target.files[0]" />
      </label>
      <button class="btn-secondary" :disabled="!upload.resume || upload.processing">Add resume</button>
    </form>
    <p v-if="upload.errors.resume" role="alert" class="text-sm text-red-700">{{ upload.errors.resume }}</p>
    <ConfirmDialog v-if="removing" title="Remove this resume?" :message="removing.name + ' will be removed from your library. Submitted applications keep their copies.'"
      danger confirm-label="Remove" @cancel="removing = null" @confirm="remove" />
  </section>
</template>
