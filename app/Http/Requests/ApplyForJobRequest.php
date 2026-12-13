<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\PrivateUploads;
use Illuminate\Validation\Validator;

class ApplyForJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role?->name === 'Job Seeker' && $this->user()->jobseeker !== null;
    }

    /**
     * A resume PDF is needed only if the seeker has none on file. The cover letter is optional.
     */
    public function rules(): array
    {
        return [
            'resume_source' => 'sometimes|in:saved,upload',
            'resume' => 'required_if:resume_source,upload|prohibited_if:resume_source,saved|nullable|file|mimes:pdf|max:5120',
            'cover_letter' => 'nullable|string|max:5000',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('resume')) {
                    return;
                }
                $onFile = $this->user()->jobseeker->resumePath();

                if (! $this->hasFile('resume') && (blank($onFile) || ! PrivateUploads::exists($onFile))) {
                    $validator->errors()->add('resume', 'Add your resume (PDF) to apply.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'resume.required_if' => 'Choose a PDF to upload.',
            'resume.prohibited_if' => 'Select the upload option to use a different PDF.',
            'resume.mimes' => 'Your resume must be a PDF.',
            'resume.max' => 'Your resume must be 5 MB or smaller.',
        ];
    }
}
