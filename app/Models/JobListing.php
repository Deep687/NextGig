<?php 
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class JobListing extends Model
{
    use HasFactory;



    protected $fillable = ['title', 'description', 'salary', 'employer_id', 'min_years_experience', 'location', 'work_mode', 'employment_type', 'expires_on'];

    protected $appends = ['is_open'];

    public function getIsOpenAttribute(): bool
    {
        return ! $this->closed_at && (! $this->expires_on || $this->expires_on >= today()->toDateString());
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('closed_at')->where(fn ($q) => $q
            ->whereNull('expires_on')->orWhere('expires_on', '>=', today()->toDateString()));
    }

    public function bookmarkedBy()
    {
        return $this->belongsToMany(Jobseeker::class, 'saved_jobs', 'job_listing_id', 'jobseeker_id');
    }

   
    public function employer()
    {
        return $this->belongsTo(Employer::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'job_listing_tag');
    }
    public function applications()
    {
        return $this->hasMany(Application::class, 'jobListing_id');
    }
}
