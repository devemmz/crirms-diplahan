<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\RecordStatus;
use App\Models\RecordDocument;
use App\Models\RegistryBook;
use App\Models\User;
use App\Services\BirthRegistrationService;
use Database\Seeders\DocumentTypesSeeder;
use Database\Seeders\LocationsSeeder;
use Database\Seeders\ParticipantRolesSeeder;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RecordTypesSeeder;
use Database\Seeders\RegistryBooksSeeder;
use Database\Seeders\RegistryOfficesSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegistryNumberingAndDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $encoder;

    private User $registrar;

    private RegistryBook $birthBook;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesSeeder::class,
            PermissionsSeeder::class,
            RolePermissionsSeeder::class,
            RecordTypesSeeder::class,
            ParticipantRolesSeeder::class,
            DocumentTypesSeeder::class,
            LocationsSeeder::class,
            RegistryOfficesSeeder::class,
            RegistryBooksSeeder::class,
            SystemSettingsSeeder::class,
        ]);

        $this->encoder = User::factory()->withRole('Encoder')->create();
        $this->registrar = User::factory()->withRole('Registrar')->create();
        $this->birthBook = RegistryBook::query()
            ->whereHas('recordType', fn ($q) => $q->where('code', 'BIRTH'))
            ->firstOrFail();
    }

    public function test_automatic_sequential_numbering_and_void_never_recycled(): void
    {
        $service = app(BirthRegistrationService::class);
        $year = $this->birthBook->registry_year;

        $first = $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Alpha',
            'child_last_name' => 'One',
        ], $this->encoder);

        $second = $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Beta',
            'child_last_name' => 'Two',
        ], $this->encoder);

        $this->assertSame("LB-{$year}-000001", $first->registry_number);
        $this->assertSame("LB-{$year}-000002", $second->registry_number);

        // Voiding second must not recycle 000002
        $this->actingAs($this->registrar)->post(route('records.void', $second), [
            'void_reason' => 'Duplicate encoding error by clerk.',
        ])->assertRedirect();

        $this->assertSame(RecordStatus::Void, $second->fresh()->status);

        $third = $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Gamma',
            'child_last_name' => 'Three',
        ], $this->encoder);

        $this->assertSame("LB-{$year}-000003", $third->registry_number);
    }

    public function test_manual_override_requires_permission_rejects_duplicates_and_logs_audit(): void
    {
        $service = app(BirthRegistrationService::class);

        $this->expectException(AuthorizationException::class);
        $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registry_number' => 'LB-CUSTOM-999',
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Unauthorized',
            'child_last_name' => 'Override',
        ], $this->encoder);
    }

    public function test_registrar_can_override_registry_number_and_duplicates_are_rejected(): void
    {
        $service = app(BirthRegistrationService::class);

        $record = $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registry_number' => 'LB-MANUAL-001',
            'override_reason' => 'Legacy register book alignment',
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Manual',
            'child_last_name' => 'Entry',
        ], $this->registrar);

        $this->assertSame('LB-MANUAL-001', $record->registry_number);
        $this->assertDatabaseHas('audit_trails', [
            'registry_record_id' => $record->id,
            'module' => 'registry_numbering',
            'action' => 'MANUAL_NUMBER_ASSIGNED',
        ]);

        $this->expectException(ValidationException::class);
        $service->create([
            'registry_book_id' => $this->birthBook->id,
            'registry_number' => 'LB-MANUAL-001',
            'override_reason' => 'Should fail duplicate',
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Dup',
            'child_last_name' => 'Entry',
        ], $this->registrar);
    }

    public function test_multi_document_upload_private_access_and_detach_workflow(): void
    {
        Storage::fake('local');

        $record = app(BirthRegistrationService::class)->create([
            'registry_book_id' => $this->birthBook->id,
            'registration_date' => now()->toDateString(),
            'child_first_name' => 'Doc',
            'child_last_name' => 'Test',
        ], $this->encoder);

        $pdf = UploadedFile::fake()->createWithContent('birth_cert.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $img = UploadedFile::fake()->image('supporting_id.png', 300, 300);

        $this->actingAs($this->encoder)
            ->post(route('records.documents.store', $record), [
                'documents' => [$pdf, $img],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('record_documents', 2);
        $doc = RecordDocument::query()->firstOrFail();
        Storage::disk('local')->assertExists($doc->storage_path);

        // Unauthenticated users cannot access private document download
        $this->app['auth']->guard()->logout();
        $this->get(route('documents.download', $doc))->assertRedirect(route('login'));

        // Authenticated user can download
        $this->actingAs($this->encoder)->get(route('documents.download', $doc))->assertOk();

        // Encoder cannot detach; Registrar can detach with mandatory reason
        $this->actingAs($this->encoder)->post(route('documents.detach', $doc), [
            'detach_reason' => 'Wrong file',
        ])->assertForbidden();

        $this->actingAs($this->registrar)->post(route('documents.detach', $doc), [
            'detach_reason' => 'Uploaded wrong page scan',
        ])->assertRedirect();

        $this->assertSame(DocumentStatus::Detached, $doc->fresh()->status);
        $this->assertDatabaseHas('audit_trails', [
            'registry_record_id' => $record->id,
            'action' => 'DOCUMENT_DETACHED',
        ]);
    }
}
