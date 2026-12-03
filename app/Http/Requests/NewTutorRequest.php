<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;

class NewTutorRequest extends PersonalDataRequest
{
    protected function educationLevels(): array
    {
        return [EducationLevel::HighSchool, EducationLevel::Undergraduate, EducationLevel::Postgraduate];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'email' => ['required', 'email:filter', 'max:200', 'regex:/@(gmail\.com|impatech\.edu\.br)$/', 'unique:users'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'email.regex' => 'Use um endereço que termina em @gmail.com ou @impatech.edu.br.',
        ];
    }
}
