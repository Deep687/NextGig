<script setup>
import ResumeLibrary from '@/Components/ResumeLibrary.vue';
import AppLayout from '@/Layout/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import AccountTabs from '@/Components/UI/AccountTabs.vue';
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { FileText, Upload, UserRound, X, ExternalLink, Download } from 'lucide-vue-next';

const props = defineProps({
  resumeOptions: Object,
  hasResume: Boolean,
  resumeFile: Object,
  profile: { type: Object, default: null },
  profileUpdatedAt: { type: String, default: null },
});

const page = usePage();
const status = computed(() => page.props.flash?.status);

const upload = useForm({ resume: null });
const fileName = ref('');

const onFile = (e) => {
  upload.resume = e.target.files[0] ?? null;
  fileName.value = upload.resume?.name ?? '';
};

const submitUpload = () => {
  upload.post('/resume', { forceFormData: true, preserveScroll: true, preserveState: 'errors' });
};

const form = useForm({
  skills: [...(props.profile?.skills ?? [])],
  years_experience: props.profile?.years_experience ?? 0,
  roles: [...(props.profile?.roles ?? [])],
  summary: props.profile?.summary ?? '',
});

const newSkill = ref('');
const addSkill = () => {
  const s = newSkill.value.trim();
  if (s && !form.skills.some(skill => skill.toLowerCase() === s.toLowerCase())) form.skills.push(s);
  newSkill.value = '';
};
const removeSkill = (i) => form.skills.splice(i, 1);

const rolesText = ref(form.roles.join('\n'));

const fieldError = field => Object.entries(form.errors)
  .find(([key]) => key === field || key.startsWith(field + '.'))?.[1];

const saveProfile = () => {
  addSkill();
  form.roles = rolesText.value.split('\n').map(role => role.trim()).filter(Boolean);
  form.put('/resume/profile', { preserveScroll: true, preserveState: 'errors' });
};
</script>

<template>
  <AppLayout>
    <div>
      <div class="page-narrow space-y-6">
        <PageHeader title="Account" subtitle="Enter your details manually or upload a PDF to fill them in with AI.">
          <template #tabs><AccountTabs /></template>
        </PageHeader>

        <div v-if="status" class="rounded-md p-4 text-sm" :class="status.includes('fewer than expected') ? 'bg-amber-50 text-amber-900' : 'bg-green-50 text-green-800'">{{ status }}</div>

        <section v-if="resumeFile" class="card card-body flex flex-col gap-4 sm:flex-row sm:items-center">
          <div class="flex min-w-0 flex-1 items-center gap-3">
            <span class="rounded-lg bg-indigo-50 p-3 text-indigo-600"><FileText class="h-6 w-6" /></span>
            <div class="min-w-0">
              <h2 class="text-xs font-medium text-gray-500">Saved resume</h2>
              <p class="break-words font-semibold text-gray-900">{{ resumeFile.name }}</p>
              <p v-if="resumeFile.updated_at" class="mt-1 text-xs text-gray-500">
                Uploaded {{ new Date(resumeFile.updated_at).toLocaleDateString(undefined, { dateStyle: 'medium' }) }}
              </p>
              <p v-else class="mt-1 text-xs text-amber-700">We couldn't verify this file. Try opening it or upload a replacement.</p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <a href="/resume/file" target="_blank" rel="noopener" class="btn-secondary btn-sm">
              <ExternalLink class="h-4 w-4" /> View PDF
            </a>
            <a href="/resume/file" :download="resumeFile.name" class="btn-ghost btn-sm">
              <Download class="h-4 w-4" /> Download
            </a>
          </div>
        </section>

        <!-- Upload -->
        <section class="card card-body">
          <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
            <FileText class="h-5 w-5 text-indigo-600" /> {{ hasResume ? 'Replace resume' : 'Upload resume' }}
          </h2>
          <form @submit.prevent="submitUpload" class="mt-4 flex flex-col sm:flex-row gap-3 sm:items-center">
            <label class="min-w-0 flex-1 cursor-pointer [overflow-wrap:anywhere] rounded-md border border-dashed border-gray-300 px-4 py-3 text-sm text-gray-600 hover:border-indigo-400">
              <input type="file" accept="application/pdf" class="sr-only" @change="onFile" />
              {{ fileName || 'Choose a PDF (max 5 MB)' }}
            </label>
            <button type="submit" :disabled="!upload.resume || upload.processing"
              class="inline-flex items-center justify-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
              <Upload class="h-4 w-4" />
              {{ upload.processing ? 'Reading your resume…' : 'Upload & parse' }}
            </button>
          </form>
          <p v-if="upload.errors.resume" class="mt-2 text-sm text-red-600">{{ upload.errors.resume }}</p>
          <p v-if="page.props.errors?.ai" class="mt-2 text-sm text-red-600">{{ page.props.errors.ai }}</p>
          <p class="mt-3 text-xs text-gray-500">
            Your contact details are removed before the text is sent to the AI. Uploading here replaces your matching profile. Review the details after upload.
          </p>
        </section>

        <section class="card card-body">
          <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
            <UserRound class="h-5 w-5 text-indigo-600" /> Professional profile
          </h2>
          <p class="text-xs text-gray-500 mt-1">Save your skills and experience for job matching, even without a PDF.</p>

          <form @submit.prevent="saveProfile" class="mt-6 space-y-6">
            <div>
              <label for="skills" class="block text-sm font-medium text-gray-700">Skills</label>
              <div class="mt-2 flex flex-wrap gap-2">
                <span v-for="(skill, i) in form.skills" :key="skill + i"
                  class="inline-flex max-w-full items-center gap-1 [overflow-wrap:anywhere] rounded-full bg-indigo-50 px-3 py-1 text-sm text-indigo-700">
                  {{ skill }}
                  <button type="button" @click="removeSkill(i)" :aria-label="`Remove ${skill}`"><X class="h-3 w-3" /></button>
                </span>
              </div>
              <div class="mt-2 flex gap-2">
                <input id="skills" v-model="newSkill" @keydown.enter.prevent="addSkill" maxlength="60" placeholder="Add a skill"
                  class="min-w-0 flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm" />
                <button type="button" @click="addSkill" class="rounded-md border border-gray-300 px-3 py-2 text-sm hover:bg-gray-50">Add</button>
              </div>
              <p v-if="fieldError('skills')" class="mt-1 text-sm text-red-600">{{ fieldError('skills') }}</p>
            </div>

            <div>
              <label for="experience" class="block text-sm font-medium text-gray-700">Years of experience</label>
              <input id="experience" v-model.number="form.years_experience" type="number" min="0" max="60" step="0.1" required
                class="mt-2 w-32 rounded-md border border-gray-300 px-3 py-2 text-sm" />
              <p v-if="form.errors.years_experience" class="mt-1 text-sm text-red-600">{{ form.errors.years_experience }}</p>
            </div>

            <div>
              <label for="roles" class="block text-sm font-medium text-gray-700">Roles (one per line, most recent first)</label>
              <textarea id="roles" v-model="rolesText" rows="3" class="mt-2 w-full rounded-md border border-gray-300 px-3 py-2 text-sm"></textarea>
              <p v-if="fieldError('roles')" class="mt-1 text-sm text-red-600">{{ fieldError('roles') }}</p>
            </div>

            <div>
              <label for="summary" class="block text-sm font-medium text-gray-700">Summary</label>
              <textarea id="summary" v-model="form.summary" maxlength="1000" rows="3" class="mt-2 w-full rounded-md border border-gray-300 px-3 py-2 text-sm"></textarea>
              <p v-if="fieldError('summary')" class="mt-1 text-sm text-red-600">{{ fieldError('summary') }}</p>
            </div>

            <button type="submit" :disabled="form.processing"
              class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
              Save profile
            </button>
          </form>
        </section>

        <ResumeLibrary v-if="resumeOptions" :options="resumeOptions" :primary="resumeFile" />
      </div>
    </div>
  </AppLayout>
</template>
