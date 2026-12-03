<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use App\Enums\Role;

class MyDataRequest extends PersonalDataRequest
{
    protected function educationLevels(): array
    {
        return EducationLevel::cases();
    }

    protected function personalDataIsRequired(): bool
    {
        return $this->user()->role !== Role::Admin;
    }
}
