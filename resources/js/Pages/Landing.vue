<script setup>
import { Link } from '@inertiajs/vue3';
import Navbar from '@/Layout/Navbar.vue';
</script>

<template>
  <div class="bg-gray-50 text-gray-800 font-sans antialiased">
    <!-- Navigation -->
    <navbar />
    <!-- Hero Section -->
    <header class="overflow-hidden bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-24 text-center relative">
        <div class="absolute top-0 left-0 w-64 h-64 bg-indigo-100 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-purple-100 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
        <div class="absolute bottom-8 left-20 w-64 h-64 bg-pink-100 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-4000"></div>

        <div class="relative">
            <h1 class="text-balance text-[clamp(2rem,8vw,3.75rem)] leading-tight font-extrabold tracking-tight text-gray-900">
                Find Your <span class="text-indigo-600">Next Opportunity</span>
            </h1>
            <p class="mt-4 sm:mt-6 max-w-2xl mx-auto text-base sm:text-lg md:text-xl text-gray-600">
                Find jobs that match your skills, ask employers questions and track your applications in one place.
            </p>

            <div class="mx-auto mt-8 flex max-w-xs flex-col justify-center gap-3 sm:max-w-none sm:flex-row sm:gap-4">
                <Link
                href="/jobs"
                class="inline-block bg-indigo-600 text-white px-8 py-3 rounded-lg shadow-lg font-semibold hover:bg-indigo-700 transform hover:-translate-y-1 transition-all duration-300"
                >
                Browse All Jobs
                </Link>
                <Link
                href="/register?role=employer"
                class="inline-block bg-white text-indigo-600 border border-indigo-200 px-8 py-3 rounded-lg font-semibold hover:bg-indigo-50 transform hover:-translate-y-1 transition-all duration-300"
                >
                Post a Job
                </Link>
            </div>
        </div>
      </div>
    </header>

    <!-- Features Section -->
    <section id="features" class="scroll-mt-16 py-10 md:scroll-mt-20 md:py-20 bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center">
          <h2 class="text-balance text-2xl md:text-3xl font-extrabold text-gray-900">A Better Way to Find Work</h2>
          <p class="mt-4 max-w-2xl mx-auto text-base sm:text-xl text-gray-600">
            We've built a platform to simplify your job search and connect you with the best opportunities.
          </p>
        </div>

        <div class="mt-6 grid gap-4 sm:gap-6 md:mt-16 md:grid-cols-3 lg:gap-12">
          <!-- Feature 1 -->
          <div class="grid grid-cols-[auto_1fr] items-center gap-x-3 p-4 md:block md:text-center lg:p-8 bg-white rounded-xl shadow-md hover:shadow-xl transition-shadow duration-300">
            <div class="flex items-center justify-center h-11 w-11 md:h-16 md:w-16 rounded-full bg-indigo-100 text-indigo-600 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 md:h-8 md:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <h3 class="md:mt-6 text-lg lg:text-xl font-bold text-gray-900">Smart Search</h3>
            <p class="col-span-2 mt-2 text-sm leading-6 sm:text-base text-gray-600">
              Search by job title, company or skill. Filter by tag and sort results by how closely they match your profile.
            </p>
          </div>

          <!-- Feature 2 -->
          <div class="grid grid-cols-[auto_1fr] items-center gap-x-3 p-4 md:block md:text-center lg:p-8 bg-white rounded-xl shadow-md hover:shadow-xl transition-shadow duration-300">
            <div class="flex items-center justify-center h-11 w-11 md:h-16 md:w-16 rounded-full bg-indigo-100 text-indigo-600 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 md:h-8 md:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
              </svg>
            </div>
            <h3 class="md:mt-6 text-lg lg:text-xl font-bold text-gray-900">Resume options</h3>
            <p class="col-span-2 mt-2 text-sm leading-6 sm:text-base text-gray-600">
              Use your saved resume or upload a different version for a specific job.
            </p>
          </div>

          <!-- Feature 3 -->
          <div class="grid grid-cols-[auto_1fr] items-center gap-x-3 p-4 md:block md:text-center lg:p-8 bg-white rounded-xl shadow-md hover:shadow-xl transition-shadow duration-300">
            <div class="flex items-center justify-center h-11 w-11 md:h-16 md:w-16 rounded-full bg-indigo-100 text-indigo-600 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 md:h-8 md:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
            </div>
            <h3 class="md:mt-6 text-lg lg:text-xl font-bold text-gray-900">Application updates</h3>
            <p class="col-span-2 mt-2 text-sm leading-6 sm:text-base text-gray-600">
              Follow each application from submission to interview and check for messages from employers.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="bg-indigo-700">
        <div class="max-w-4xl mx-auto text-center py-10 md:py-16 px-4 sm:px-6 lg:px-8">
            <h2 class="text-balance text-2xl font-extrabold text-white sm:text-4xl">
                Ready to Find Your Next Gig?
            </h2>
            <p class="mt-4 text-lg text-indigo-100">
                Create a profile to apply for jobs or start hiring for your team.
            </p>
            <div class="mt-8">
                <Link href="/register" class="inline-block bg-white text-indigo-600 font-bold rounded-lg px-8 py-3 hover:bg-indigo-50 transition-colors duration-300">
                    Create Your Account
                </Link>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white">
      <div class="max-w-7xl mx-auto py-6 md:py-12 px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between">
            <nav aria-label="Footer" class="flex flex-wrap justify-center gap-x-6 gap-y-3 text-sm font-medium text-gray-600 md:order-2">
              <Link href="/about" class="hover:text-indigo-600">About</Link>
              <Link href="/jobs" class="hover:text-indigo-600">Browse jobs</Link>
              <Link href="/contact" class="hover:text-indigo-600">Contact</Link>
            </nav>
            <div class="mt-4 md:mt-0 md:order-1">
                <p class="text-center text-sm sm:text-base text-gray-500">&copy; {{ new Date().getFullYear() }} NextGig. All rights reserved.</p>
            </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.animate-blob {
  animation: blob 7s infinite;
}
.animation-delay-2000 {
  animation-delay: 2s;
}
.animation-delay-4000 {
  animation-delay: 4s;
}
@keyframes blob {
  0% {
    transform: translate(0px, 0px) scale(1);
  }
  33% {
    transform: translate(30px, -50px) scale(1.1);
  }
  66% {
    transform: translate(-20px, 20px) scale(0.9);
  }
  100% {
    transform: translate(0px, 0px) scale(1);
  }
}
</style>
