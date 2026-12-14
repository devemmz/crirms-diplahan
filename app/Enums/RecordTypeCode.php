<?php

namespace App\Enums;

enum RecordTypeCode: string
{
    case Birth = 'BIRTH';
    case Marriage = 'MARRIAGE';
    case Death = 'DEATH';
    case FetalDeath = 'FETAL_DEATH';

    public function label(): string
    {
        return match ($this) {
            self::Birth => 'Live Birth',
            self::Marriage => 'Marriage',
            self::Death => 'Death',
            self::FetalDeath => 'Fetal Death',
        };
    }

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::Birth => 'LB',
            self::Marriage => 'MR',
            self::Death => 'DR',
            self::FetalDeath => 'FD',
        };
    }

    public function routePrefix(): string
    {
        return match ($this) {
            self::Birth => 'birth',
            self::Marriage => 'marriage',
            self::Death => 'death',
            self::FetalDeath => 'fetal-death',
        };
    }
}
