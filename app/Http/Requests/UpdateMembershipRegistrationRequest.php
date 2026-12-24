<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMembershipRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = (new StoreMembershipRegistrationRequest)->rules();
        unset($rules['type'], $rules['package_slug']);

        return $rules;
    }

    public function messages(): array
    {
        return (new StoreMembershipRegistrationRequest)->messages();
    }

    public function attributes(): array
    {
        return (new StoreMembershipRegistrationRequest)->attributes();
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['first_name', 'last_name', 'city', 'province', 'address', 'need_for_exercise', 'illness_description', 'injury_description', 'previous_sports'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merge[$field] = trim(preg_replace('/\s+/u', ' ', $this->input($field)));
            }
        }

        foreach (['need_for_exercise', 'illness_description', 'injury_description', 'previous_sports', 'first_name', 'last_name', 'city', 'province'] as $field) {
            if (isset($merge[$field])) {
                $merge[$field] = preg_replace('/[0-9０-９]+/u', '', $merge[$field]);
                $merge[$field] = trim(preg_replace('/\s+/u', ' ', $merge[$field]));
            } elseif ($this->has($field) && is_string($this->input($field))) {
                $value = preg_replace('/[0-9０-９]+/u', '', $this->input($field));
                $merge[$field] = trim(preg_replace('/\s+/u', ' ', $value));
            }
        }

        foreach (['height_cm', 'weight_kg', 'age'] as $field) {
            if ($this->has($field)) {
                $digits = preg_replace('/\D+/', '', (string) $this->input($field));
                $merge[$field] = $digits !== '' ? $digits : null;
            }
        }

        if ($this->has('email')) {
            $merge['email'] = strtolower(trim((string) $this->email));
        }

        if ($this->has('postal_code')) {
            $code = preg_replace('/\D+/', '', (string) $this->postal_code);
            $merge['postal_code'] = $code !== '' ? $code : null;
        }

        if ($this->has('phone')) {
            $phone = preg_replace('/\D+/', '', (string) $this->phone);

            if (str_starts_with($phone, '62')) {
                $phone = '0'.substr($phone, 2);
            }

            $merge['phone'] = $phone;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('birth_date') && $this->filled('age')) {
                try {
                    $expectedAge = \Illuminate\Support\Carbon::parse($this->input('birth_date'))->age;
                    if ((int) $this->input('age') !== $expectedAge) {
                        $validator->errors()->add('age', 'Usia tidak sesuai dengan tanggal lahir.');
                    }
                } catch (\Throwable) {
                    // birth_date format already validated separately
                }
            }

            if ($this->filled('birth_date') && ! $validator->errors()->has('birth_date')) {
                try {
                    $age = \Illuminate\Support\Carbon::parse($this->input('birth_date'))->age;
                    if ($age < 10 || $age > 100) {
                        $validator->errors()->add(
                            'birth_date',
                            'Tanggal lahir salah. Usia harus antara 10–100 tahun.'
                        );
                    }
                } catch (\Throwable) {
                    // already covered by date rules
                }
            }
        });
    }
}
