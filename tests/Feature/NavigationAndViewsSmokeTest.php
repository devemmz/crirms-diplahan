<?php

namespace Tests\Feature;

use App\Enums\RecordStatus;
use App\Models\RegistryRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavigationAndViewsSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_administrator_can_render_all_primary_modules_and_seeded_records(): void
    {
        $admin = User::query()->where('username', 'sysadmin')->firstOrFail();

        $routes = [
            route('dashboard'),
            route('birth.index'),
            route('birth.create'),
            route('marriage.index'),
            route('marriage.create'),
            route('death.index'),
            route('death.create'),
            route('fetal-death.index'),
            route('fetal-death.create'),
            route('registry-books.index'),
            route('registry-books.create'),
            route('search.index', ['complete_name' => 'Villanueva']),
            route('persons.index'),
            route('locations.index'),
            route('maintenance.index', 'nationalities'),
            route('reports.index', ['report_type' => 'book_summary']),
            route('users.index'),
            route('users.create'),
            route('audit.index'),
            route('settings.index'),
            route('backups.index'),
            route('profile.show'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_invalid_file_upload_is_rejected_and_verified_records_block_encoder_uploads(): void
    {
        Storage::fake('local');

        $encoder = User::query()->where('username', 'encoder')->firstOrFail();
        $verifiedRecord = RegistryRecord::query()->where('status', RecordStatus::Verified)->firstOrFail();
        $draftRecord = RegistryRecord::query()->where('status', RecordStatus::Draft)->firstOrFail();

        $fakeExe = UploadedFile::fake()->create('malicious.exe', 50, 'application/x-msdownload');
        $validPng = UploadedFile::fake()->image('scan.png', 200, 200);

        // Encoder cannot upload even valid files to a verified record
        $this->actingAs($encoder)
            ->post(route('records.documents.store', $verifiedRecord), [
                'documents' => [$validPng],
            ])
            ->assertForbidden();

        // Invalid extension rejected on draft record
        $initialCount = $draftRecord->documents()->count();
        $this->actingAs($encoder)
            ->post(route('records.documents.store', $draftRecord), [
                'documents' => [$fakeExe],
            ])
            ->assertSessionHasErrors('documents.0');

        $this->assertSame($initialCount, $draftRecord->documents()->count());
    }
}
