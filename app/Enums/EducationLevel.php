<?php

namespace App\Enums;

enum EducationLevel: string
{
    case HighSchool = 'high_school';
    case Undergraduate = 'undergraduate';
    case Postgraduate = 'postgraduate';

    /** Admins don't give their education, and some accounts of the old site didn't either. */
    case NotGiven = '';

    public function needsCourse(): bool
    {
        return $this === self::Undergraduate || $this === self::Postgraduate;
    }

    public function label(): string
    {
        return match ($this) {
            self::HighSchool => 'Ensino Médio',
            self::Undergraduate => 'Graduação',
            self::Postgraduate => 'Pós-Graduação',
            self::NotGiven => 'Não informada',
        };
    }
}
