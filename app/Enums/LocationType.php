<?php

namespace App\Enums;

enum LocationType: string
{
    case Country = 'COUNTRY';
    case Region = 'REGION';
    case Province = 'PROVINCE';
    case CityMunicipality = 'CITY_MUNICIPALITY';
    case Barangay = 'BARANGAY';

    public function label(): string
    {
        return match ($this) {
            self::Country => 'Country',
            self::Region => 'Region',
            self::Province => 'Province',
            self::CityMunicipality => 'City / Municipality',
            self::Barangay => 'Barangay',
        };
    }
}
