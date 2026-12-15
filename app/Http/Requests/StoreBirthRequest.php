<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBirthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('records.create') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $isVerify = $this->input('submit_action') === 'verify';

        return [
            'submit_action' => ['nullable', 'in:draft,verify'],
            'registry_book_id' => ['required', 'integer', 'exists:registry_books,id'],
            'registry_number' => ['nullable', 'string', 'max:64'],
            'official_registry_number' => ['nullable', 'string', 'max:64'],
            'override_reason' => ['nullable', 'string', 'max:500'],
            'registration_date' => ['required', 'date'],
            'page_number' => ['nullable', 'string', 'max:32'],
            'line_number' => ['nullable', 'string', 'max:32'],
            'remarks' => ['nullable', 'string', 'max:2000'],

            'child_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'child_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'child_middle_name' => ['nullable', 'string', 'max:100'],
            'child_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'child_extension_name' => ['nullable', 'string', 'max:32'],
            'child_prn' => ['nullable', 'string', 'max:64'],
            'sex_at_birth' => [$isVerify ? 'required' : 'nullable', 'in:Male,Female'],
            'birth_date' => [$isVerify ? 'required' : 'nullable', 'date'],
            'birth_time' => ['nullable', 'string', 'max:16'],
            'birth_place' => [$isVerify ? 'required' : 'nullable', 'string', 'max:255'],
            'birth_type' => ['nullable', 'string', 'max:64'],
            'birth_order' => ['nullable', 'string', 'max:64'],
            'weight_grams' => ['nullable', 'integer', 'min:100', 'max:9999'],
            'attendant_type' => ['nullable', 'string', 'max:100'],
            'parents_marriage_date' => ['nullable', 'date'],
            'parents_marriage_place' => ['nullable', 'string', 'max:255'],

            'mother_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'mother_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'mother_middle_name' => ['nullable', 'string', 'max:100'],
            'mother_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'mother_age' => ['nullable', 'string', 'max:32'],
            'mother_nationality' => ['nullable', 'string', 'max:100'],
            'mother_religion' => ['nullable', 'string', 'max:100'],
            'mother_residence' => ['nullable', 'string', 'max:255'],
            'mother_occupation' => ['nullable', 'string', 'max:120'],

            'father_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'father_first_name' => ['nullable', 'string', 'max:100'],
            'father_middle_name' => ['nullable', 'string', 'max:100'],
            'father_last_name' => ['nullable', 'string', 'max:100'],
            'father_age' => ['nullable', 'string', 'max:32'],
            'father_nationality' => ['nullable', 'string', 'max:100'],
            'father_religion' => ['nullable', 'string', 'max:100'],
            'father_residence' => ['nullable', 'string', 'max:255'],
            'father_occupation' => ['nullable', 'string', 'max:120'],

            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,tif,tiff'],
        ];
    }
}
