<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layout/AppLayout.vue';
import SkillTags from '@/Components/SkillTags.vue';
import Bookmark from '@/Components/Bookmark.vue';
import MatchPanel from '@/Components/MatchPanel.vue';
import { STAGE_LABELS } from '@/utils/stages';

// ✅ Import only icons that exist in lucide-vue-next
import {
  CalendarIcon,
  MapPinIcon,
  ChevronLeftIcon,
  PlusIcon,
  Trash2,
  Building2,       // instead of <Building>
  IndianRupeeIcon,  // instead of <CurrencyDollarIcon>
  X,               // close button
  FileText,
  Upload,
  ExternalLink
} from 'lucide-vue-next';

const props = defineProps({
  job: {
    type: Object,
    required: true
  },
  isJobSeeker: {
    type: Boolean,
    default: false
  },
  applicationStatus: {
    type: String,
  },
  isOwner: {
    type: Boolean,
    default: false
  },
  match: {
    type: Object,
    default: null
  },
  saved: Boolean,
  resumeOptions: Object,
  resumeOnFile: {
    type: Object,
    default: null
  }
});

const showApplyForm = ref(false);

const handleApplyClick = () => {
  form.reset();
  form.clearErrors();
  showApplyForm.value = true;
};

const form = useForm({
  version_id: props.resumeOptions?.defaultId ?? null,
  resume_source: props.resumeOptions?.defaultId ? 'version' : props.resumeOnFile ? 'saved' : 'upload',
  resume: null,
  cover_letter: ''
});

const needsFile = computed(() => form.resume_source === 'upload');
const selectSource = (source) => {
  form.resume_source = source;
  form.version_id = null;
  form.resume = null;
  form.clearErrors('resume');
};
const onResumeFile = (e) => {
  form.resume = e.target.files[0] ?? null;
  form.clearErrors('resume');
};
const updatedAgo = computed(() => {
  if (!props.resumeOnFile?.updated_at) return '';
  const days = Math.floor((Date.now() - new Date(props.resumeOnFile.updated_at)) / 86400000);
  return days < 1 ? 'today' : days === 1 ? 'yesterday' : `${days} days ago`;
});

const submitApplication = () => {
  form.post(`/apply/${props.job.id}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showApplyForm.value = false;
      form.clearErrors();
      form.reset();
    }
  });
};

const handleBack = () => {
  window.history.back();
};

const formattedSalary = computed(() => {
  return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(props.job.salary);
});
</script>

<template>
  <AppLayout>
    <div>
      <div class="page">
        <!-- Page Header -->
        <div class="pb-6 border-b border-gray-200">
            <Link :href="isOwner ? '/posted-jobs' : '/jobs'" class="mb-3 inline-flex items-center text-sm text-gray-500 hover:text-gray-800">
                <ChevronLeftIcon class="h-4 w-4 mr-1" />
                {{ isOwner ? 'My postings' : 'All jobs' }}
            </Link>
            <div class="lg:flex lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">{{ job.title }}</h1>
                    <p class="mt-1 text-sm text-gray-600">{{ [job.work_mode, job.employment_type, job.expires_on && 'Deadline ' + job.expires_on].filter(Boolean).join(' · ') }}</p>
                    <div class="mt-2 flex items-center text-sm text-gray-500">
                        <!-- FIXED Building icon -->
                        <Building2 class="flex-shrink-0 mr-1.5 h-5 w-5 text-gray-400" />
                        <Link :href="'/companies/' + job.employer.id" class="text-indigo-700 hover:underline">{{ job.employer.name }}</Link>
                        <template v-if="job.location">
                            <MapPinIcon class="flex-shrink-0 ml-4 mr-1.5 h-5 w-5 text-gray-400" />
                            <span>{{ job.location }}</span>
                        </template>
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap gap-3 lg:mt-0 lg:ml-4">
                    <Bookmark v-if="isJobSeeker" :job="job" :saved="saved" />
                    <p v-if="!job.is_open" class="self-center text-sm font-medium text-red-700">Applications closed</p>
                    <button
                      v-if="isJobSeeker && job.is_open"
                      :disabled="!!applicationStatus && applicationStatus !== 'rejected'"
                      class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white"
                      :class="{
                        'bg-gray-400 cursor-not-allowed': applicationStatus && applicationStatus !== 'rejected' && applicationStatus !== 'offer',
                        'bg-green-600 cursor-not-allowed': applicationStatus === 'offer',
                        'bg-indigo-600 hover:bg-indigo-700': !applicationStatus || applicationStatus === 'rejected'
                      }"
                      @click="handleApplyClick"
                    >
                      {{
                        !applicationStatus ? 'Apply Now'
                        : applicationStatus === 'rejected' ? 'Apply Again'
                        : `Application: ${STAGE_LABELS[applicationStatus] ?? applicationStatus}`
                      }}
                    </button>

                    <Link
                      v-if="isJobSeeker && job.employer?.user_id"
                      :href="`/messages/${job.employer.user_id}?job=${job.id}`"
                      class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50"
                    >
                      Message employer
                    </Link>

                    <Link
                      v-if="isOwner"
                      :href="`/jobs/${job.id}/edit`"
                      class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50"
                    >
                      Edit Job
                    </Link>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="mt-8 lg:grid lg:grid-cols-3 lg:gap-8">
            <!-- Left Column (Job Description) -->
            <div class="lg:col-span-2 bg-white p-4 sm:p-8 rounded-xl shadow-md">
                <h2 class="text-xl font-bold text-gray-900">Job Description</h2>
                <div class="mt-4 prose prose-indigo text-gray-600 max-w-none">
                    <p>{{ job.description }}</p>
                </div>
            </div>

            <!-- Right Column (Summary) -->
            <div class="mt-8 lg:mt-0 space-y-6">
                <MatchPanel v-if="match" :job-id="job.id" :job-title="job.title" :match="match" />
                <div class="bg-white p-6 rounded-xl shadow-md space-y-5">
                    <h3 class="text-lg font-bold text-gray-900">Job Overview</h3>
                    <div class="flex items-center">
                        <!-- FIXED Dollar icon -->
                        <IndianRupeeIcon class="h-5 w-5 text-gray-400 mr-3" />
                        <div>
                            <p class="text-sm text-gray-500">Salary</p>
                            <p class="font-semibold text-gray-800">{{ formattedSalary }}</p>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <CalendarIcon class="h-5 w-5 text-gray-400 mr-3" />
                        <div>
                            <p class="text-sm text-gray-500">Date Posted</p>
                            <p class="font-semibold text-gray-800">{{ new Date(job.created_at).toLocaleDateString() }}</p>
                        </div>
                    </div>
                    <div v-if="job.min_years_experience" class="flex items-center">
                        <CalendarIcon class="h-5 w-5 text-gray-400 mr-3" />
                        <div>
                            <p class="text-sm text-gray-500">Experience</p>
                            <p class="font-semibold text-gray-800">{{ job.min_years_experience }}+ years</p>
                        </div>
                    </div>
                    <div v-if="job.tags.length > 0">
                        <h4 class="text-sm font-medium text-gray-500 mb-2">Tags</h4>
                        <SkillTags :tags="job.tags" />
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- Application Form Slide-over -->
    <div v-if="showApplyForm" class="fixed inset-0 overflow-hidden z-40" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
      <div class="absolute inset-0 overflow-hidden">
        <div class="absolute inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showApplyForm = false"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md [overflow-wrap:anywhere]">
          <div class="h-full">
            <div class="h-full flex flex-col bg-white shadow-xl overflow-y-scroll">
              <div class="p-4 sm:p-6">
                <div class="flex items-start justify-between">
                  <h2 class="text-lg font-medium text-gray-900" id="slide-over-title">Apply for: {{ job.title }}</h2>
                  <div class="ml-3 h-7 flex items-center">
                    <button @click="showApplyForm = false" class="bg-white rounded-md text-gray-400 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                      <span class="sr-only">Close panel</span>
                      <!-- FIXED X icon -->
                      <X class="h-6 w-6" />
                    </button>
                  </div>
                </div>
              </div>
              <div class="border-t border-gray-200 px-6 py-4">
                <form @submit.prevent="submitApplication" class="space-y-6">
                  <p class="rounded-md bg-blue-50 p-3 text-xs text-blue-800">
                    Employers may sort applicants by a match score calculated from skills and experience only.
                    It is a suggestion: a person reviews every application and makes every decision.
                  </p>
                  <fieldset class="space-y-2" :disabled="form.processing">
                    <legend class="label mb-2">Resume</legend>
                    <label v-for="version in resumeOptions?.versions" :key="version.id" class="flex items-center gap-3 rounded-lg border p-3 text-sm [overflow-wrap:anywhere]">
                      <input type="radio" name="resume_source" :checked="form.resume_source === 'version' && form.version_id === version.id"
                        @change="selectSource('version'); form.version_id = version.id" />
                      {{ version.name }} {{ version.id === resumeOptions.defaultId ? '(default)' : '' }}
                      <a :href="'/resume/versions/' + version.id" target="_blank" rel="noopener" class="shrink-0 text-indigo-700">View PDF</a>
                    </label>
                    <div v-if="resumeOnFile" class="rounded-lg border p-3"
                      :class="form.resume_source === 'saved' ? 'border-indigo-500 bg-indigo-50/50' : 'border-gray-200'">
                      <label class="flex cursor-pointer items-start gap-3">
                        <input type="radio" name="resume_source" value="saved" class="mt-1 text-indigo-600"
                          :checked="form.resume_source === 'saved'" @change="selectSource('saved')" />
                        <span class="min-w-0">
                          <span class="block text-sm font-medium text-gray-900">Use saved resume</span>
                          <span class="mt-1 block break-words text-xs text-gray-600">{{ resumeOnFile.name }} · Updated {{ updatedAgo }}</span>
                        </span>
                      </label>
                      <a href="/resume/file" target="_blank" rel="noopener" class="ml-7 mt-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-700 hover:underline">
                        <ExternalLink class="h-3.5 w-3.5" /> View PDF
                      </a>
                    </div>
                    <div class="rounded-lg border p-3" :class="needsFile ? 'border-indigo-500 bg-indigo-50/50' : 'border-gray-200'">
                      <label v-if="resumeOnFile || resumeOptions?.versions.length" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-gray-900">
                        <input type="radio" name="resume_source" value="upload" class="text-indigo-600"
                          :checked="needsFile" @change="selectSource('upload')" />
                        Upload a new resume
                      </label>
                      <div v-if="needsFile" :class="{ 'mt-3': resumeOnFile }">
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-dashed border-indigo-300 bg-white p-3 focus-within:ring-2 focus-within:ring-indigo-500">
                          <input type="file" accept="application/pdf,.pdf" class="sr-only" @change="onResumeFile" />
                          <component :is="form.resume ? FileText : Upload" class="h-5 w-5 shrink-0 text-indigo-600" />
                          <span class="min-w-0 break-words text-sm text-gray-800">
                            {{ form.resume?.name || 'Choose a PDF' }}
                            <span class="block text-xs text-gray-500">Up to 5 MB</span>
                          </span>
                        </label>
                        <p class="mt-2 text-xs text-gray-600">{{ resumeOnFile ? 'This replaces your saved resume. Previous applications keep their original PDF.' : 'This PDF will also be saved to your profile.' }}</p>
                      </div>
                    </div>
                    <p v-if="form.errors.resume" class="text-sm text-red-600">{{ form.errors.resume }}</p>
                  </fieldset>

                  <!-- Cover letter (optional) -->
                  <div>
                    <div class="flex items-baseline justify-between">
                      <label for="cover_letter" class="label">Cover letter <span class="font-normal text-gray-400">(optional)</span></label>
                      <span class="text-xs text-gray-400">{{ form.cover_letter.length }}/5000</span>
                    </div>
                    <textarea v-model="form.cover_letter" id="cover_letter" rows="6" maxlength="5000" class="input mt-1"
                      :placeholder="`A few lines on why you'd be great for ${job.title}`"></textarea>
                    <p v-if="form.errors.cover_letter" class="mt-1 text-sm text-red-600">{{ form.errors.cover_letter }}</p>
                  </div>

                  <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button @click="showApplyForm = false" type="button" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="form.processing || (needsFile && !form.resume)" class="btn-primary">
                      {{ form.processing ? 'Sending…' : 'Send application' }}
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
