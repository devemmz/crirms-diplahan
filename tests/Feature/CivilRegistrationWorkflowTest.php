<?php

namespace Tests\Feature;

use App\Enums\RecordStatus;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Database\Seeders\CivilStatusesSeeder;
use Database\Seeders\DocumentTypesSeeder;
use Database\Seeders\LocationsSeeder;
use Database\Seeders\NationalitiesSeeder;
use Database\Seeders\OccupationsSeeder;
use Database\Seeders\ParticipantRolesSeeder;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RecordTypesSeeder;
use Database\Seeders\RegistryBooksSeeder;
use Database\Seeders\RegistryOfficesSeeder;
use Database\Seeders\ReligionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CivilRegistrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $encoder;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesSeeder::class,
            PermissionsSeeder::class,
            RolePermissionsSeeder::class,
            RecordTypesSeeder::class,
            ParticipantRolesSeeder::class,
            NationalitiesSeeder::class,
            ReligionsSeeder::class,
            OccupationsSeeder::class,
            CivilStatusesSeeder::class,
            DocumentTypesSeeder::class,
            LocationsSeeder::class,
            RegistryOfficesSeeder::class,
            RegistryBooksSeeder::class,
            SystemSettingsSeeder::class,
        ]);

        $this->encoder = User::factory()->withRole('Encoder')->create();
        $this->registrar = User::factory()->withRole('Registrar')->create();
    }

    private function bookFor(string $code): RegistryBook
    {
        return RegistryBook::query()
            ->whereHas('recordType', fn ($q) => $q->where('code', $code))
            ->firstOrFail();
    }

    public function test_live_birth_draft_update_name_preservation_and_verification(): void
    {
        $book = $this->bookFor('BIRTH');

        $this->actingAs($this->encoder)
            ->post(route('birth.store'), [
                'submit_action' => 'draft',
                'registry_book_id' => $book->id,
                'registration_date' => '2026-12-10',
                'child_first_name' => 'Maria Clara',
                'child_middle_name' => 'De Los Santos',
                'child_last_name' => 'Dela Cruz',
                'sex_at_birth' => 'Female',
                'birth_date' => '2026-12-01',
                'birth_place' => 'Poblacion, Diplahan, Zamboanga Sibugay',
                'mother_first_name' => 'Juana',
                'mother_middle_name' => 'Reyes',
                'mother_last_name' => 'De Los Santos',
            ])
            ->assertRedirect();

        $record = RegistryRecord::query()->latest('id')->firstOrFail();
        $this->assertSame(RecordStatus::Draft, $record->status);

        $child = $record->participantByRole('CHILD');
        $mother = $record->participantByRole('MOTHER');
        $this->assertSame('Maria Clara', $child?->recorded_first_name);
        $this->assertSame('De Los Santos', $child?->recorded_middle_name);
        $this->assertSame('Dela Cruz', $child?->recorded_last_name);
        $this->assertSame('Maria Clara De Los Santos Dela Cruz', $child?->recorded_full_name);
        $this->assertSame('De Los Santos', $mother?->recorded_last_name);

        $this->actingAs($this->encoder)
            ->put(route('birth.update', $record), [
                'submit_action' => 'draft',
                'registry_book_id' => $book->id,
                'registration_date' => '2026-12-10',
                'child_first_name' => 'Maria Clara',
                'child_middle_name' => 'De Los Santos',
                'child_last_name' => 'Dela Cruz',
                'sex_at_birth' => 'Female',
                'birth_date' => '2026-12-01',
                'birth_place' => 'Ditay, Diplahan, Zamboanga Sibugay',
                'mother_first_name' => 'Juana',
                'mother_middle_name' => 'Reyes',
                'mother_last_name' => 'De Los Santos',
            ])
            ->assertRedirect(route('birth.show', $record));

        $this->assertSame('Ditay, Diplahan, Zamboanga Sibugay', $record->fresh()->birthRecord->birth_place);

        // Encoder cannot verify
        $this->actingAs($this->encoder)
            ->post(route('records.verify', $record))
            ->assertForbidden();

        // Registrar verifies
        $this->actingAs($this->registrar)
            ->post(route('records.verify', $record))
            ->assertRedirect();

        $verified = $record->fresh();
        $this->assertSame(RecordStatus::Verified, $verified->status);
        $this->assertSame($this->registrar->id, $verified->verified_by);

        // Verified record cannot be edited through ordinary edit/update routes
        $this->actingAs($this->registrar)->get(route('birth.edit', $verified))->assertForbidden();
        $this->actingAs($this->registrar)->put(route('birth.update', $verified), [
            'registry_book_id' => $book->id,
            'registration_date' => '2026-12-10',
        ])->assertForbidden();

        // Formal annotation works on verified record
        $this->actingAs($this->registrar)->post(route('records.annotate', $verified), [
            'annotation_type' => 'R.A. 9048 Clerical Error',
            'annotation_date' => '2026-12-11',
            'supporting_reference' => 'PET-2026-001',
            'annotation_text' => 'Corrected barangay spelling per petition.',
        ])->assertRedirect();

        $this->assertDatabaseHas('record_annotations', [
            'registry_record_id' => $verified->id,
            'supporting_reference' => 'PET-2026-001',
        ]);
    }

    public function test_marriage_death_and_fetal_death_registrations_work_end_to_end(): void
    {
        $marriageBook = $this->bookFor('MARRIAGE');
        $deathBook = $this->bookFor('DEATH');
        $fetalBook = $this->bookFor('FETAL_DEATH');

        $this->actingAs($this->registrar)->post(route('marriage.store'), [
            'submit_action' => 'verify',
            'registry_book_id' => $marriageBook->id,
            'registration_date' => '2026-12-10',
            'marriage_date' => '2026-12-08',
            'marriage_place' => 'Diplahan Municipal Hall',
            'groom_first_name' => 'Jose',
            'groom_last_name' => 'Ramos',
            'bride_first_name' => 'Liza',
            'bride_last_name' => 'Torres',
            'groom_consent_provider' => 'Pedro Ramos',
            'groom_consent_type' => 'PARENTAL_ADVICE',
        ])->assertRedirect();

        $this->assertDatabaseHas('marriage_consents', ['provider_name' => 'Pedro Ramos']);

        // Death supports incomplete historical data in draft
        $this->actingAs($this->encoder)->post(route('death.store'), [
            'submit_action' => 'draft',
            'registry_book_id' => $deathBook->id,
            'registration_date' => '2026-12-10',
            'deceased_first_name' => 'Tomas',
            'deceased_last_name' => 'Bautista',
            'death_date' => '1985-04-12',
            'death_place' => 'Diplahan',
        ])->assertRedirect();

        $deathRecord = RegistryRecord::query()->whereHas('recordType', fn ($q) => $q->where('code', 'DEATH'))->firstOrFail();
        $this->assertSame(RecordStatus::Draft, $deathRecord->status);

        // Fetal death registration & verification
        $this->actingAs($this->registrar)->post(route('fetal-death.store'), [
            'submit_action' => 'verify',
            'registry_book_id' => $fetalBook->id,
            'registration_date' => '2026-12-11',
            'delivery_date' => '2026-12-09',
            'delivery_place' => 'Diplahan RHU',
            'gestational_age_weeks' => 28,
            'mother_first_name' => 'Elena',
            'mother_last_name' => 'Castro',
        ])->assertRedirect();

        $this->assertDatabaseHas('fetal_death_records', [
            'delivery_place' => 'Diplahan RHU',
            'gestational_age_weeks' => 28,
        ]);
    }
}
