<?php

namespace App\Enums;

enum RecordStatus: string
{
    case Draft = 'DRAFT';
    case ForReview = 'FOR_REVIEW';
    case Verified = 'VERIFIED';
    case Void = 'VOID';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::ForReview => 'For Review',
            self::Verified => 'Verified',
            self::Void => 'Void',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            self::ForReview => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Verified => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Void => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
