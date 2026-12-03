<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use App\Enums\Role;

class MyDataRequest extends PersonalDataRequest
{
    protected function educationLevels(): array
    {
        return match ($this->user()->role) {
            Role::Student => [EducationLevel::HighSchool, EducationLevel::Undergraduate],
            Role::Tutor => [EducationLevel::HighSchool, EducationLevel::Undergraduate, EducationLevel::Postgraduate],
            Role::Admin => EducationLevel::cases(),
        };
    }

    protected function personalDataIsRequired(): bool
    {
        return $this->user()->role !== Role::Admin;
    }
}
