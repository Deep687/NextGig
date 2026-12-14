<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->string('location', 120)->nullable();
            $table->string('work_mode', 20)->nullable();
            $table->string('employment_type', 30)->nullable();
            $table->date('expires_on')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->index(['closed_at', 'expires_on']);
        });
        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->foreignId('jobseeker_id')->constrained('jobseekers')->cascadeOnDelete();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->primary(['jobseeker_id', 'job_listing_id']);
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('interview_at')->nullable();
            $table->string('interview_response', 16)->nullable();
        });
        Schema::create('resume_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jobseeker_id')->constrained('jobseekers')->cascadeOnDelete();
            $table->string('name');
            $table->string('path')->unique();
            $table->longText('content');
            $table->timestamps();
        });
        Schema::table('jobseekers', function (Blueprint $table) {
            $table->foreignId('default_resume_id')->nullable()->constrained('resume_versions')->nullOnDelete();
        });
        Schema::create('activity_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 600);
            $table->string('href');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_notices');
        Schema::table('jobseekers', fn (Blueprint $table) => $table->dropConstrainedForeignId('default_resume_id'));
        Schema::dropIfExists('resume_versions');
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn(['interview_at', 'interview_response']));
        Schema::dropIfExists('saved_jobs');
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex(['closed_at', 'expires_on']);
            $table->dropColumn(['location', 'work_mode', 'employment_type', 'expires_on', 'closed_at']);
        });
    }
};
