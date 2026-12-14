<?php

namespace App\Http\Requests;

use App\Models\JobListing;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobListingRequest extends FormRequest
{
    /**
     * Employers only, and only for their own employer profile.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user->can('create', JobListing::class)
            && (int) $this->input('employer_id') === $user->employer->id;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'salary' => 'required|numeric|min:0|max:99999999.99',
            'location' => 'nullable|string|max:120',
            'work_mode' => 'nullable|in:Remote,Hybrid,On-site',
            'employment_type' => 'nullable|in:Full-time,Part-time,Contract,Internship,Temporary',
            'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'min_years_experience' => 'nullable|integer|min:0|max:40',
            'employer_id' => 'required|exists:employers,id',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|distinct|exists:tags,id',
        ];
    }
}
