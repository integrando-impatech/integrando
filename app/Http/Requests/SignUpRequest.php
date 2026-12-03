<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use App\Http\Controllers\Accounts\PasswordController;

class SignUpRequest extends PersonalDataRequest
{
    protected function educationLevels(): array
    {
        return [EducationLevel::HighSchool, EducationLevel::Undergraduate];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'email' => ['required', 'email:filter', 'max:200', 'regex:/@gmail\.com$/'],
            'password' => PasswordController::PASSWORD,
            'referral_code' => 'nullable|string|exists:referral_links,code',
            'terms' => 'accepted',
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'email.regex' => 'Use um endereço do Gmail, que termina em @gmail.com.',
            'referral_code.exists' => 'Este link de afiliado não existe. Corrija o código ou apague-o para continuar.',
            'terms.accepted' => 'Leia e aceite os termos de uso para se cadastrar.',
        ];
    }
}
