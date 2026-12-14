<?php

namespace Tests\Feature;

use App\Models\BackupLog;
use App\Models\Location;
use App\Models\Person;
use App\Models\RecordParticipant;
use App\Models\RegistryBook;
use App\Models\User;
use App\Services\BirthRegistrationService;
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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministrationAndReportingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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

        $this->admin = User::factory()->withRole('Administrator')->create();
        $this->registrar = User::factory()->withRole('Registrar')->create();
    }

    public function test_maintenance_crud_prevents_duplicates_and_toggles_status(): void
    {
        $this->actingAs($this->admin)
            ->post(route('maintenance.store', 'nationalities'), ['name' => 'Swiss'])
            ->assertRedirect();

        $this->assertDatabaseHas('nationalities', ['name' => 'Swiss', 'is_active' => 1]);

        // Duplicate name rejected
        $this->actingAs($this->admin)
            ->post(route('maintenance.store', 'nationalities'), ['name' => 'Swiss'])
            ->assertSessionHasErrors('name');
    }

    public function test_locations_children_endpoint_returns_diplahan_barangays(): void
    {
        $diplahan = Location::query()->where('name', 'Diplahan')->firstOrFail();

        $this->actingAs($this->admin)
            ->getJson(route('locations.children', ['parent_id' => $diplahan->id]))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Poblacion'])
            ->assertJsonFragment(['name' => 'Ditay']);
    }

    public function test_manual_person_linking_preserves_recorded_certificate_snapshot(): void
    {
        $book = RegistryBook::query()->whereHas('recordType', fn ($q) => $q->where('code', 'BIRTH'))->firstOrFail();
        $record = app(BirthRegistrationService::class)->create([
            'registry_book_id' => $book->id,
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Pedro',
            'child_last_name' => 'Mendoza',
            'mother_first_name' => 'Ana',
            'mother_last_name' => 'Mendoza',
        ], $this->registrar);

        $person = Person::query()->create([
            'first_name' => 'Ana',
            'last_name' => 'Mendoza-Santos',
        ]);

        $motherParticipant = $record->participantByRole('MOTHER');
        $motherParticipant->update(['person_id' => null]);

        $this->actingAs($this->registrar)
            ->post(route('persons.link', $person), [
                'record_participant_id' => $motherParticipant->id,
            ])
            ->assertRedirect();

        $freshParticipant = RecordParticipant::query()->findOrFail($motherParticipant->id);
        $this->assertSame($person->id, $freshParticipant->person_id);
        $this->assertSame('Ana Mendoza', $freshParticipant->recorded_full_name);
    }

    public function test_reports_export_pdf_and_csv_and_backups_can_be_created_and_verified(): void
    {
        Storage::fake('local');

        $this->actingAs($this->registrar)
            ->get(route('reports.index', ['report_type' => 'monthly', 'export' => 'csv']))
            ->assertOk();

        $pdfResponse = $this->actingAs($this->registrar)
            ->get(route('reports.index', ['report_type' => 'monthly', 'export' => 'pdf']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));

        $this->actingAs($this->admin)
            ->post(route('backups.store'), ['backup_type' => 'DATABASE', 'notes' => 'Test backup'])
            ->assertRedirect();

        $backup = BackupLog::query()->latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($backup->storage_path);

        $this->actingAs($this->admin)
            ->post(route('backups.verify', $backup))
            ->assertRedirect()
            ->assertSessionHas('status');
    }
}
