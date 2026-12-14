<?php

namespace Database\Seeders;

use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Services\BirthRegistrationService;
use App\Services\DeathRegistrationService;
use App\Services\FetalDeathRegistrationService;
use App\Services\MarriageRegistrationService;
use Illuminate\Database\Seeder;

class DemoCivilRecordsSeeder extends Seeder
{
    public function run(): void
    {
        if (RegistryRecord::query()->exists()) {
            return;
        }

        $encoder = User::query()->where('username', 'encoder')->first() ?? User::query()->first();
        $registrar = User::query()->where('username', 'registrar')->first() ?? $encoder;
        if ($encoder === null || $registrar === null) {
            return;
        }

        $year = (int) now()->year;
        $books = RegistryBook::query()
            ->with('recordType')
            ->where('registry_year', $year)
            ->get()
            ->keyBy(fn (RegistryBook $b): string => $b->recordType?->code ?? '');

        $birthBook = $books->get('BIRTH');
        $marriageBook = $books->get('MARRIAGE');
        $deathBook = $books->get('DEATH');
        $fetalBook = $books->get('FETAL_DEATH');

        if ($birthBook !== null) {
            $birthService = app(BirthRegistrationService::class);
            $birthService->create([
                'registry_book_id' => $birthBook->id,
                'registration_date' => now()->subDays(12)->toDateString(),
                'page_number' => '1',
                'line_number' => '1',
                'child_first_name' => 'Mateo',
                'child_middle_name' => 'Cruz',
                'child_last_name' => 'Villanueva',
                'sex_at_birth' => 'Male',
                'birth_date' => now()->subDays(20)->toDateString(),
                'birth_time' => '08:45',
                'birth_place' => 'Poblacion, Diplahan, Zamboanga Sibugay',
                'birth_type' => 'Single',
                'birth_order' => 'First',
                'mother_first_name' => 'Clarissa',
                'mother_middle_name' => 'Reyes',
                'mother_last_name' => 'Cruz',
                'mother_age' => '26',
                'mother_nationality' => 'Filipino',
                'mother_religion' => 'Roman Catholic',
                'mother_residence' => 'Poblacion, Diplahan, Zamboanga Sibugay',
                'mother_occupation' => 'Teacher',
                'father_first_name' => 'Rafael',
                'father_middle_name' => 'Diaz',
                'father_last_name' => 'Villanueva',
                'father_age' => '29',
                'father_nationality' => 'Filipino',
                'father_religion' => 'Roman Catholic',
                'father_residence' => 'Poblacion, Diplahan, Zamboanga Sibugay',
                'father_occupation' => 'Farmer',
                'parents_marriage_date' => '2023-05-14',
                'parents_marriage_place' => 'Diplahan, Zamboanga Sibugay',
                'remarks' => 'Fictional demonstration birth record.',
            ], $registrar, true);

            $birthService->create([
                'registry_book_id' => $birthBook->id,
                'registration_date' => now()->subDays(3)->toDateString(),
                'page_number' => '1',
                'line_number' => '2',
                'child_first_name' => 'Sofia',
                'child_middle_name' => 'Bautista',
                'child_last_name' => 'Navarro',
                'sex_at_birth' => 'Female',
                'birth_date' => now()->subDays(7)->toDateString(),
                'birth_time' => '14:15',
                'birth_place' => 'Ditay, Diplahan, Zamboanga Sibugay',
                'birth_type' => 'Single',
                'birth_order' => 'Second',
                'mother_first_name' => 'Lorna',
                'mother_middle_name' => 'Flores',
                'mother_last_name' => 'Bautista',
                'mother_age' => '31',
                'mother_nationality' => 'Filipino',
                'mother_religion' => 'Iglesia ni Cristo',
                'mother_residence' => 'Ditay, Diplahan, Zamboanga Sibugay',
                'mother_occupation' => 'Business Owner',
                'father_first_name' => 'Marco',
                'father_middle_name' => 'Torres',
                'father_last_name' => 'Navarro',
                'father_age' => '33',
                'father_nationality' => 'Filipino',
                'father_religion' => 'Iglesia ni Cristo',
                'father_residence' => 'Ditay, Diplahan, Zamboanga Sibugay',
                'father_occupation' => 'Driver',
                'remarks' => 'Fictional draft birth record awaiting verification.',
            ], $encoder, false);
        }

        if ($marriageBook !== null) {
            $marriageService = app(MarriageRegistrationService::class);
            $marriageService->create([
                'registry_book_id' => $marriageBook->id,
                'registration_date' => now()->subDays(10)->toDateString(),
                'page_number' => '1',
                'line_number' => '1',
                'marriage_date' => now()->subDays(15)->toDateString(),
                'marriage_place' => 'Municipal Hall, Poblacion, Diplahan, Zamboanga Sibugay',
                'certificate_filed_date' => now()->subDays(10)->toDateString(),
                'certificate_filed_office' => 'MCR Diplahan',
                'solemnizing_officer_name' => 'Hon. Fictional Mayor',
                'solemnizing_officer_title' => 'Municipal Mayor',
                'groom_first_name' => 'Daniel',
                'groom_middle_name' => 'Lim',
                'groom_last_name' => 'Soriano',
                'groom_age' => '28',
                'groom_nationality' => 'Filipino',
                'groom_religion' => 'Roman Catholic',
                'groom_civil_status' => 'Single',
                'groom_residence' => 'Guinoman, Diplahan, Zamboanga Sibugay',
                'groom_occupation' => 'Programmer',
                'bride_first_name' => 'Camille',
                'bride_middle_name' => 'Gomez',
                'bride_last_name' => 'Mendoza',
                'bride_age' => '27',
                'bride_nationality' => 'Filipino',
                'bride_religion' => 'Roman Catholic',
                'bride_civil_status' => 'Single',
                'bride_residence' => 'Poblacion, Diplahan, Zamboanga Sibugay',
                'bride_occupation' => 'Nurse',
                'witness_1_name' => 'Roberto Dela Cruz',
                'witness_2_name' => 'Elena Ramos',
                'remarks' => 'Fictional demonstration marriage record.',
            ], $registrar, true);
        }

        if ($deathBook !== null) {
            $deathService = app(DeathRegistrationService::class);
            $deathService->create([
                'registry_book_id' => $deathBook->id,
                'registration_date' => now()->subDays(6)->toDateString(),
                'page_number' => '1',
                'line_number' => '1',
                'deceased_first_name' => 'Ernesto',
                'deceased_middle_name' => 'Pascual',
                'deceased_last_name' => 'Aquino',
                'deceased_sex' => 'Male',
                'death_date' => now()->subDays(8)->toDateString(),
                'death_time' => '05:20',
                'death_place' => 'Santa Cruz, Diplahan, Zamboanga Sibugay',
                'age_years' => 74,
                'civil_status' => 'Widowed',
                'nationality' => 'Filipino',
                'usual_residence' => 'Santa Cruz, Diplahan, Zamboanga Sibugay',
                'usual_occupation' => 'Farmer',
                'immediate_cause' => 'Acute Myocardial Infarction',
                'underlying_cause' => 'Hypertensive Cardiovascular Disease',
                'certifying_officer_name' => 'Dr. Ramon Castillo',
                'certifying_officer_title' => 'Municipal Health Officer',
                'informant_name' => 'Teresa Aquino-Lopez',
                'informant_relationship' => 'Daughter',
                'remarks' => 'Fictional demonstration death record.',
            ], $registrar, true);
        }

        if ($fetalBook !== null) {
            $fetalService = app(FetalDeathRegistrationService::class);
            $fetalService->create([
                'registry_book_id' => $fetalBook->id,
                'registration_date' => now()->subDays(2)->toDateString(),
                'page_number' => '1',
                'line_number' => '1',
                'fetus_sex' => 'Female',
                'delivery_date' => now()->subDays(4)->toDateString(),
                'delivery_time' => '11:10',
                'delivery_place' => 'Rural Health Unit, Poblacion, Diplahan, Zamboanga Sibugay',
                'type_of_delivery' => 'Single',
                'birth_order' => 'First',
                'gestational_age_weeks' => 26,
                'fetus_weight_grams' => 780,
                'when_fetus_died' => 'Before labor',
                'delivery_method' => 'Normal Spontaneous Delivery',
                'mother_first_name' => 'Marisol',
                'mother_middle_name' => 'Dizon',
                'mother_last_name' => 'Garcia',
                'mother_age_at_delivery' => 24,
                'mother_nationality' => 'Filipino',
                'mother_residence' => 'Kauswagan, Diplahan, Zamboanga Sibugay',
                'immediate_cause' => 'Severe Placental Insufficiency',
                'certifying_officer_name' => 'Dr. Ramon Castillo',
                'certifying_officer_title' => 'Municipal Health Officer',
                'informant_name' => 'Marisol D. Garcia',
                'remarks' => 'Fictional demonstration fetal death record.',
            ], $encoder, false);
        }
    }
}
