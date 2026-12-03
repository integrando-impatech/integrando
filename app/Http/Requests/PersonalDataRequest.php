<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\RequiredIf;

/**
 * The name, phone, place and education of a person. The sign-up, the page "my data" and the form
 * for a new tutor use these rules.
 */
abstract class PersonalDataRequest extends FormRequest
{
    private const array STATES = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    /** @return list<EducationLevel> */
    abstract protected function educationLevels(): array;

    protected function personalDataIsRequired(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone) && trim($phone) !== '' && preg_match('/^[\d\s()+.-]+$/', $phone)) {
            $digits = preg_replace('/\D/', '', $phone);

            if ($digits !== '') {
                $this->merge(['phone' => strlen($digits) > 11 && str_starts_with($digits, '55') ? substr($digits, 2) : $digits]);
            }
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $required = $this->personalDataIsRequired() ? 'required' : 'nullable';
        $level = EducationLevel::tryFrom((string) $this->string('education_level'));

        return [
            'name' => 'required|string|max:300',
            'phone' => ['nullable', 'regex:/^[1-9]\d{9,10}$/'],
            'state' => [$required, Rule::in(self::STATES)],
            'city' => [$required, 'string', 'max:120'],
            'education_level' => [$required, Rule::enum(EducationLevel::class)->only($this->educationLevels())],
            'school_year' => [
                new RequiredIf($level !== null && $level !== EducationLevel::NotGiven),
                'nullable',
                Rule::in($level === EducationLevel::HighSchool ? ['1º', '2º', '3º', '4º'] : ['1º', '2º', '3º', '4º', '5º']),
            ],
            'course' => [
                new RequiredIf((bool) $level?->needsCourse()),
                'nullable', 'string', 'max:150',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Informe o telefone com o DDD, como (21) 99999-9999.',
            'email.unique' => 'Este e-mail já tem uma conta.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'email' => 'e-mail',
            'phone' => 'telefone',
            'state' => 'estado',
            'city' => 'município',
            'education_level' => 'você é',
            'school_year' => 'ano',
            'course' => 'curso',
            'password' => 'senha',
            'terms' => 'termos de uso',
        ];
    }

    /** The fields of the users table. */
    public function personalData(): array
    {
        $data = $this->safe(['name', 'phone', 'state', 'city', 'education_level', 'school_year', 'course']);
        $level = EducationLevel::from($data['education_level'] ?? '');

        return [
            'name' => $data['name'],
            'phone' => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'state' => $data['state'] ?? '',
            'city' => $data['city'] ?? '',
            'education_level' => $level,
            'school_year' => $level === EducationLevel::NotGiven ? '' : $data['school_year'],
            'course' => $level->needsCourse() ? $data['course'] : null,
        ];
    }
}
