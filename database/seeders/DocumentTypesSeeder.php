<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use App\Models\RecordType;
use Illuminate\Database\Seeder;

class DocumentTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = RecordType::query()->pluck('id', 'code');

        $items = [
            ['code' => 'COLB_FORM_102', 'name' => 'Certificate of Live Birth (Municipal Form No. 102)', 'record_type_id' => $types->get('BIRTH'), 'is_required' => true],
            ['code' => 'AFFIDAVIT_PATERNITY', 'name' => 'Affidavit to Use the Surname of the Father / Paternity', 'record_type_id' => $types->get('BIRTH'), 'is_required' => false],
            ['code' => 'DELAYED_BIRTH_AFFIDAVIT', 'name' => 'Affidavit for Delayed Registration of Birth', 'record_type_id' => $types->get('BIRTH'), 'is_required' => false],
            ['code' => 'COM_FORM_97', 'name' => 'Certificate of Marriage (Municipal Form No. 97)', 'record_type_id' => $types->get('MARRIAGE'), 'is_required' => true],
            ['code' => 'MARRIAGE_LICENSE', 'name' => 'Marriage License / Application', 'record_type_id' => $types->get('MARRIAGE'), 'is_required' => false],
            ['code' => 'PARENTAL_CONSENT_ADVICE', 'name' => 'Parental Consent / Advice', 'record_type_id' => $types->get('MARRIAGE'), 'is_required' => false],
            ['code' => 'COD_FORM_103', 'name' => 'Certificate of Death (Municipal Form No. 103)', 'record_type_id' => $types->get('DEATH'), 'is_required' => true],
            ['code' => 'BURIAL_PERMIT', 'name' => 'Burial / Transfer Permit', 'record_type_id' => $types->get('DEATH'), 'is_required' => false],
            ['code' => 'COFD_FORM_103A', 'name' => 'Certificate of Fetal Death (Municipal Form No. 103A)', 'record_type_id' => $types->get('FETAL_DEATH'), 'is_required' => true],
            ['code' => 'VALID_ID_SUPPORT', 'name' => 'Valid Government ID / Supporting Proof', 'record_type_id' => null, 'is_required' => false],
        ];

        foreach ($items as $item) {
            DocumentType::query()->updateOrCreate(['code' => $item['code']], [
                'record_type_id' => $item['record_type_id'],
                'name' => $item['name'],
                'is_required' => $item['is_required'],
                'is_active' => true,
            ]);
        }
    }
}
