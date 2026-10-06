<?php

namespace Database\Factories;

use App\Models\ServiceRequirement;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionFile> */
class SubmissionFileFactory extends Factory
{
    public function definition(): array
    {
        return ['submission_id' => Submission::factory(),
            'service_requirement_id' => fn (array $attributes) => ServiceRequirement::factory()->create(['service_type_id' => Submission::where('id', $attributes['submission_id'])->firstOrFail()->service_type_id])->id,
            'uploaded_by' => null, 'document_category' => 'DOKUMEN', 'original_name' => 'dokumen.pdf',
            'stored_name' => fake()->uuid().'.pdf', 'file_path' => 'submissions/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 128, 'version' => 1, 'is_current' => true];
    }
}
