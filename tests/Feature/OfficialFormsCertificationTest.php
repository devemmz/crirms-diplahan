<?php

namespace Tests\Feature;

use App\Models\RecordCertification;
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

class OfficialFormsCertificationTest extends TestCase
{
    use RefreshDatabase;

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

        $this->registrar = User::factory()->withRole('Registrar')->create();
    }

    public function test_birth_form_1a_issuance_print_and_pdf_match_official_format(): void
    {
        $book = RegistryBook::query()->whereHas('recordType', fn ($q) => $q->where('code', 'BIRTH'))->firstOrFail();

        $this->actingAs($this->registrar)->post(route('birth.store'), [
            'submit_action' => 'verify',
            'registry_book_id' => $book->id,
            'registration_date' => '2000-12-15',
            'page_number' => '90',
            'child_first_name' => 'Danilo, Jr.',
            'child_middle_name' => 'Asong',
            'child_last_name' => 'Abico',
            'sex_at_birth' => 'Male',
            'birth_date' => '1979-12-14',
            'birth_place' => 'Paradise, Diplahan, ZDS.',
            'mother_first_name' => 'Agripina',
            'mother_middle_name' => 'C.',
            'mother_last_name' => 'Asong',
            'mother_nationality' => 'Filipino',
            'father_first_name' => 'Danilo, Sr.',
            'father_middle_name' => 'S.',
            'father_last_name' => 'Abico',
            'father_nationality' => 'Filipino',
            'parents_marriage_date' => '1974-08-28',
            'parents_marriage_place' => 'Siay, Zamboanga del Sur',
        ])->assertRedirect();

        $record = RegistryRecord::query()->latest('id')->firstOrFail();

        $this->actingAs($this->registrar)->post(route('records.certifications.store', $record), [
            'issued_to' => 'DANILO, JR. A. ABICO',
            'issuance_date' => '2026-11-05',
            'amount_paid' => 'P200.00',
            'or_number' => '0469855 - 141279',
            'date_paid' => 'November 05, 2026',
            'signatory_name' => 'JOSEPH ABBEY F. VILLARUEL',
            'signatory_title' => 'OIC-Municipal Civil Registrar',
            'verified_by_name' => 'JOSEPH ABBEY F. VILLARUEL',
            'verified_by_title' => 'OIC-Municipal Civil Registrar',
            'output' => 'print',
        ])->assertRedirect();

        $cert = RecordCertification::query()->latest('id')->firstOrFail();
        $this->assertSame('FORM_1A', $cert->form_code);

        $this->actingAs($this->registrar)
            ->get(route('certifications.print', $cert))
            ->assertOk()
            ->assertSee('Registry Form No. 1A')
            ->assertSee('(Birth-Available)')
            ->assertSee('DANILO, JR. A. ABICO')
            ->assertSee('0469855 - 141279')
            ->assertSee('NOTE: A mark, erasure or alteration of any entry invalidates this certification.');

        $pdf = $this->actingAs($this->registrar)->get(route('certifications.pdf', $cert));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_marriage_form_3a_and_death_form_2a_support_prn_and_parents(): void
    {
        $marriageBook = RegistryBook::query()->whereHas('recordType', fn ($q) => $q->where('code', 'MARRIAGE'))->firstOrFail();
        $deathBook = RegistryBook::query()->whereHas('recordType', fn ($q) => $q->where('code', 'DEATH'))->firstOrFail();

        $this->actingAs($this->registrar)->post(route('marriage.store'), [
            'submit_action' => 'verify',
            'registry_book_id' => $marriageBook->id,
            'registration_date' => '2021-09-09',
            'page_number' => '73',
            'marriage_date' => '2021-08-26',
            'marriage_place' => 'Diplahan, Zamboanga Sibugay',
            'groom_first_name' => 'Jezreel',
            'groom_middle_name' => 'C.',
            'groom_last_name' => 'Pendulas',
            'groom_prn' => 'PRN-H-001',
            'groom_age' => '28 years old',
            'groom_nationality' => 'Filipino',
            'groom_civil_status' => 'Single',
            'groom_mother_name' => 'EMMA R. CONCILLADO',
            'groom_father_name' => 'ROSENDO D. PENDULAS (D)',
            'bride_first_name' => 'Gerveenne Mae',
            'bride_middle_name' => 'P.',
            'bride_last_name' => 'Igdon',
            'bride_prn' => 'PRN-W-002',
            'bride_age' => '28 years old',
            'bride_nationality' => 'Filipino',
            'bride_civil_status' => 'Single',
            'bride_mother_name' => 'EVANGELINE T. POGOY',
            'bride_father_name' => 'GORDON A. IGDON',
        ])->assertRedirect();

        $marriage = RegistryRecord::query()->whereHas('recordType', fn ($q) => $q->where('code', 'MARRIAGE'))->firstOrFail();

        $this->actingAs($this->registrar)
            ->get(route('marriage.print', $marriage))
            ->assertOk()
            ->assertSee('Civil Registry Form No. 3A')
            ->assertSee('HUSBAND')
            ->assertSee('WIFE')
            ->assertSee('EMMA R. CONCILLADO')
            ->assertSee('GORDON A. IGDON')
            ->assertSee('PRN-H-001');

        $this->actingAs($this->registrar)->post(route('death.store'), [
            'submit_action' => 'verify',
            'registry_book_id' => $deathBook->id,
            'registration_date' => '2010-03-05',
            'page_number' => '64',
            'deceased_first_name' => 'Lourdes',
            'deceased_middle_name' => 'L.',
            'deceased_last_name' => 'Gemarino',
            'deceased_prn' => 'PRN-D-900',
            'deceased_sex' => 'Female',
            'age_years' => 81,
            'civil_status' => 'Widowed',
            'death_date' => '2010-03-10',
            'death_place' => 'Kauswagan, Diplahan, Zamboanga Sibugay',
            'immediate_cause' => 'Hepatic Failure',
        ])->assertRedirect();

        $death = RegistryRecord::query()->whereHas('recordType', fn ($q) => $q->where('code', 'DEATH'))->firstOrFail();

        $this->actingAs($this->registrar)
            ->get(route('death.print', $death))
            ->assertOk()
            ->assertSee('Civil Registry Form No. 2A')
            ->assertSee('PRN-D-900')
            ->assertSee('Hepatic Failure');
    }
}
