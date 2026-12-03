<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Tutor = 'tutor';
    case Admin = 'admin';

    /** The name of the route that a person of this role sees after the login. */
    public function home(): string
    {
        return match ($this) {
            self::Student => 'student',
            self::Tutor => 'tutor',
            self::Admin => 'admin',
        };
    }
}
