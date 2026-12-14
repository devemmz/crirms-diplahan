<?php

namespace App\Support;

use App\Enums\LocationType;
use App\Enums\RegistryBookStatus;
use App\Models\CivilStatus;
use App\Models\DocumentType;
use App\Models\Location;
use App\Models\Nationality;
use App\Models\Occupation;
use App\Models\Person;
use App\Models\RegistryBook;
use App\Models\Religion;

class RegistryFormOptions
{
    /**
     * Load active maintenance options for civil registration forms.
     *
     * @return array<string, mixed>
     */
    public static function forType(string $recordTypeCode): array
    {
        return [
            'books' => RegistryBook::query()
                ->with(['recordType', 'registryOffice'])
                ->whereHas('recordType', fn ($q) => $q->where('code', $recordTypeCode))
                ->where('status', RegistryBookStatus::Open)
                ->orderByDesc('registry_year')
                ->orderBy('book_number')
                ->get(),
            'nationalities' => Nationality::query()->active()->orderBy('name')->get(),
            'religions' => Religion::query()->active()->orderBy('name')->get(),
            'occupations' => Occupation::query()->active()->orderBy('name')->get(),
            'civilStatuses' => CivilStatus::query()->active()->orderBy('name')->get(),
            'documentTypes' => DocumentType::query()
                ->active()
                ->where(function ($q) use ($recordTypeCode): void {
                    $q->whereNull('record_type_id')
                        ->orWhereHas('recordType', fn ($rq) => $rq->where('code', $recordTypeCode));
                })
                ->orderBy('name')
                ->get(),
            'barangays' => Location::query()
                ->active()
                ->where('location_type', LocationType::Barangay)
                ->orderBy('name')
                ->get(),
            'persons' => Person::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->limit(200)
                ->get(),
        ];
    }
}
