<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMarriageRequest extends FormRequest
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

            'marriage_date' => [$isVerify ? 'required' : 'nullable', 'date'],
            'marriage_place' => [$isVerify ? 'required' : 'nullable', 'string', 'max:255'],
            'marriage_license_number' => ['nullable', 'string', 'max:64'],
            'marriage_license_date' => ['nullable', 'date'],
            'marriage_license_place' => ['nullable', 'string', 'max:255'],
            'certificate_filed_date' => ['nullable', 'date'],
            'certificate_filed_office' => ['nullable', 'string', 'max:255'],
            'solemnizing_officer_name' => ['nullable', 'string', 'max:150'],
            'solemnizing_officer_title' => ['nullable', 'string', 'max:120'],

            'groom_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'groom_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'groom_middle_name' => ['nullable', 'string', 'max:100'],
            'groom_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'groom_prn' => ['nullable', 'string', 'max:64'],
            'groom_age' => ['nullable', 'string', 'max:32'],
            'groom_nationality' => ['nullable', 'string', 'max:100'],
            'groom_religion' => ['nullable', 'string', 'max:100'],
            'groom_civil_status' => ['nullable', 'string', 'max:64'],
            'groom_residence' => ['nullable', 'string', 'max:255'],
            'groom_occupation' => ['nullable', 'string', 'max:120'],
            'groom_mother_name' => ['nullable', 'string', 'max:255'],
            'groom_father_name' => ['nullable', 'string', 'max:255'],

            'bride_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'bride_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'bride_middle_name' => ['nullable', 'string', 'max:100'],
            'bride_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'bride_prn' => ['nullable', 'string', 'max:64'],
            'bride_age' => ['nullable', 'string', 'max:32'],
            'bride_nationality' => ['nullable', 'string', 'max:100'],
            'bride_religion' => ['nullable', 'string', 'max:100'],
            'bride_civil_status' => ['nullable', 'string', 'max:64'],
            'bride_residence' => ['nullable', 'string', 'max:255'],
            'bride_occupation' => ['nullable', 'string', 'max:120'],
            'bride_mother_name' => ['nullable', 'string', 'max:255'],
            'bride_father_name' => ['nullable', 'string', 'max:255'],

            'witness_1_name' => ['nullable', 'string', 'max:255'],
            'witness_2_name' => ['nullable', 'string', 'max:255'],
            'groom_consent_provider' => ['nullable', 'string', 'max:150'],
            'groom_consent_type' => ['nullable', 'string', 'max:32'],
            'groom_consent_relationship' => ['nullable', 'string', 'max:64'],
            'groom_consent_date' => ['nullable', 'date'],
            'bride_consent_provider' => ['nullable', 'string', 'max:150'],
            'bride_consent_type' => ['nullable', 'string', 'max:32'],
            'bride_consent_relationship' => ['nullable', 'string', 'max:64'],
            'bride_consent_date' => ['nullable', 'date'],

            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,tif,tiff'],
        ];
    }
}
