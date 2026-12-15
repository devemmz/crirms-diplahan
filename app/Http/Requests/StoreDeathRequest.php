<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeathRequest extends FormRequest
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

            'deceased_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'deceased_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'deceased_middle_name' => ['nullable', 'string', 'max:100'],
            'deceased_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'deceased_extension_name' => ['nullable', 'string', 'max:32'],
            'deceased_prn' => ['nullable', 'string', 'max:64'],
            'deceased_sex' => ['nullable', 'in:Male,Female'],
            'death_date' => [$isVerify ? 'required' : 'nullable', 'date'],
            'death_time' => ['nullable', 'string', 'max:16'],
            'death_place' => [$isVerify ? 'required' : 'nullable', 'string', 'max:255'],
            'age_years' => ['nullable', 'integer', 'min:0', 'max:150'],
            'age_months' => ['nullable', 'integer', 'min:0', 'max:11'],
            'age_days' => ['nullable', 'integer', 'min:0', 'max:31'],
            'age_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
            'civil_status' => ['nullable', 'string', 'max:64'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'usual_residence' => ['nullable', 'string', 'max:255'],
            'usual_occupation' => ['nullable', 'string', 'max:120'],
            'immediate_cause' => ['nullable', 'string', 'max:255'],
            'antecedent_cause' => ['nullable', 'string', 'max:255'],
            'underlying_cause' => ['nullable', 'string', 'max:255'],
            'other_significant_conditions' => ['nullable', 'string', 'max:1000'],
            'certifying_officer_name' => ['nullable', 'string', 'max:150'],
            'certifying_officer_title' => ['nullable', 'string', 'max:120'],
            'certified_at' => ['nullable', 'date'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'informant_relationship' => ['nullable', 'string', 'max:120'],
            'informant_residence' => ['nullable', 'string', 'max:255'],

            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,tif,tiff'],
        ];
    }
}
