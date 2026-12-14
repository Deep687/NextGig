<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobListingRequest extends FormRequest
{
    /**
     * Only the owner may update, and the listing cannot be moved to another employer.
     */
    public function authorize(): bool
    {
        $jobListing = $this->route('jobListing');

        return $this->user()->can('update', $jobListing)
            && (int) $this->input('employer_id') === $jobListing->employer_id;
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
            'expires_on' => 'nullable|date_format:Y-m-d',
            'min_years_experience' => 'nullable|integer|min:0|max:40',
            'employer_id' => 'required|exists:employers,id',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|distinct|exists:tags,id',
        ];
    }
}
