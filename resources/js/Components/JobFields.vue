<script setup>
defineProps({ form: Object });
</script>

<template>
  <div class="grid gap-4 sm:grid-cols-2">
    <label class="label">Location
      <input v-model.trim="form.location" maxlength="120" placeholder="City or region" class="input mt-1" />
      <span class="text-red-700">{{ form.errors.location }}</span>
    </label>
    <label class="label">Work arrangement
      <select v-model="form.work_mode" class="input mt-1">
        <option value="">Unspecified</option><option>Remote</option><option>Hybrid</option><option>On-site</option>
      </select>
      <span class="text-red-700">{{ form.errors.work_mode }}</span>
    </label>
    <label class="label">Employment type
      <select v-model="form.employment_type" class="input mt-1">
        <option value="">Unspecified</option><option>Full-time</option><option>Part-time</option><option>Contract</option><option>Internship</option><option>Temporary</option>
      </select>
      <span class="text-red-700">{{ form.errors.employment_type }}</span>
    </label>
    <label class="label">Last day to apply (UTC)
      <input v-model="form.expires_on" type="date" class="input mt-1 min-w-0" />
      <span class="text-red-700">{{ form.errors.expires_on }}</span>
    </label>
  </div>
</template>
