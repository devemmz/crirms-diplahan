<?php

namespace Database\Seeders;

use App\Enums\RegistryBookStatus;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryNumberCounter;
use App\Models\RegistryOffice;
use Illuminate\Database\Seeder;

class RegistryBooksSeeder extends Seeder
{
    public function run(): void
    {
        $office = RegistryOffice::query()->where('office_code', 'MCR-DIPLAHAN')->first();
        if ($office === null) {
            return;
        }

        $year = (int) now()->year;
        $types = RecordType::query()->get();

        foreach ($types as $type) {
            $book = RegistryBook::query()->firstOrCreate(
                [
                    'record_type_id' => $type->id,
                    'registry_office_id' => $office->id,
                    'book_number' => '1',
                    'registry_year' => $year,
                ],
                [
                    'description' => "{$type->name} Register — Book 1 ({$year})",
                    'status' => RegistryBookStatus::Open,
                ]
            );

            RegistryNumberCounter::query()->firstOrCreate(
                ['registry_book_id' => $book->id],
                ['last_number' => 0]
            );
        }
    }
}
