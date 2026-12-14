<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFetalDeathRequest extends FormRequest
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

            'fetus_sex' => ['nullable', 'in:Male,Female,Undetermined'],
            'delivery_date' => [$isVerify ? 'required' : 'nullable', 'date'],
            'delivery_time' => ['nullable', 'string', 'max:16'],
            'delivery_place' => [$isVerify ? 'required' : 'nullable', 'string', 'max:255'],
            'type_of_delivery' => ['nullable', 'string', 'max:64'],
            'birth_order' => ['nullable', 'string', 'max:64'],
            'gestational_age_weeks' => ['nullable', 'integer', 'min:1', 'max:45'],
            'fetus_weight_grams' => ['nullable', 'integer', 'min:10', 'max:9999'],
            'length_of_fetus_cm' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'when_fetus_died' => ['nullable', 'string', 'max:64'],
            'delivery_method' => ['nullable', 'string', 'max:100'],
            'attendant_name' => ['nullable', 'string', 'max:150'],
            'attendant_title' => ['nullable', 'string', 'max:100'],
            'mother_age_at_delivery' => ['nullable', 'integer', 'min:10', 'max:65'],
            'total_children_born_alive' => ['nullable', 'integer', 'min:0', 'max:30'],
            'children_still_living' => ['nullable', 'integer', 'min:0', 'max:30'],
            'children_born_dead' => ['nullable', 'integer', 'min:0', 'max:30'],
            'immediate_cause' => ['nullable', 'string', 'max:255'],
            'maternal_condition' => ['nullable', 'string', 'max:255'],
            'underlying_cause' => ['nullable', 'string', 'max:255'],
            'certifying_officer_name' => ['nullable', 'string', 'max:150'],
            'certifying_officer_title' => ['nullable', 'string', 'max:120'],

            'mother_person_id' => ['nullable', 'integer', 'exists:persons,id'],
            'mother_first_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
            'mother_middle_name' => ['nullable', 'string', 'max:100'],
            'mother_last_name' => [$isVerify ? 'required' : 'nullable', 'string', 'max:100'],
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

            'informant_name' => ['nullable', 'string', 'max:255'],
            'informant_relationship' => ['nullable', 'string', 'max:120'],
            'informant_residence' => ['nullable', 'string', 'max:255'],

            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,tif,tiff'],
        ];
    }
}
