<?php

namespace App\Http\Requests;

use App\Support\MembershipPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(MembershipPackage::types()))],
            'package_slug' => ['required', 'string'],
            'with_pt' => ['nullable', 'boolean'],
            'first_name' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\s\'\-.]+$/u'],
            'last_name' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\s\'\-.]+$/u'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(['perempuan', 'laki_laki'])],
            'age' => ['required', 'integer', 'min:10', 'max:100'],
            'height_cm' => ['required', 'integer', 'min:100', 'max:250'],
            'weight_kg' => ['required', 'integer', 'min:30', 'max:300'],
            'address' => ['required', 'string', 'min:10', 'max:500', 'regex:/^[\p{L}\p{N}\s.,\/#\-()]+$/u'],
            'city' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\s\'\-.]+$/u'],
            'province' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\s\'\-.]+$/u'],
            'postal_code' => ['nullable', 'digits:5'],
            'email' => ['required', 'email:filter', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/'],
            'need_for_exercise' => ['required', 'string', 'min:5', 'max:2000', 'regex:/^[\p{L}\s.,!?\-\'\"\/():;]+$/u'],
            'has_illness' => ['required', Rule::in(['ya', 'tidak'])],
            'illness_description' => ['required_if:has_illness,ya', 'nullable', 'string', 'min:3', 'max:2000', 'regex:/^[\p{L}\s.,!?\-\'\"\/():;]+$/u'],
            'under_doctor_supervision' => ['required_if:has_illness,ya', 'nullable', Rule::in(['ya', 'tidak'])],
            'has_injury' => ['required', Rule::in(['ya', 'tidak'])],
            'injury_description' => ['required_if:has_injury,ya', 'nullable', 'string', 'min:3', 'max:2000', 'regex:/^[\p{L}\s.,!?\-\'\"\/():;]+$/u'],
            'injury_recurrence' => [
                'required_if:has_injury,ya',
                'nullable',
                Rule::in(['tidak_kambuh', 'selalu_kambuh', 'kambuh_bertahap']),
            ],
            'previous_sports' => ['nullable', 'string', 'max:2000', 'regex:/^[\p{L}\s.,!?\-\'\"\/():;]+$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis program terlebih dahulu.',
            'type.in' => 'Jenis program tidak valid.',
            'package_slug.required' => 'Pilih paket terlebih dahulu.',
            'first_name.required' => 'Nama depan wajib diisi.',
            'first_name.min' => 'Nama depan minimal 2 huruf.',
            'first_name.regex' => 'Nama depan hanya boleh huruf dan spasi (tanpa angka atau simbol).',
            'last_name.required' => 'Nama belakang wajib diisi.',
            'last_name.min' => 'Nama belakang minimal 2 huruf.',
            'last_name.regex' => 'Nama belakang hanya boleh huruf dan spasi (tanpa angka atau simbol).',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir salah. Tidak boleh hari ini atau tanggal di masa depan.',
            'birth_date.after' => 'Tanggal lahir tidak valid. Usia terlalu tua.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'age.required' => 'Usia wajib terisi dari tanggal lahir yang valid.',
            'age.min' => 'Usia minimal 10 tahun. Periksa kembali tanggal lahir Anda.',
            'age.max' => 'Usia maksimal 100 tahun. Periksa kembali tanggal lahir Anda.',
            'height_cm.required' => 'Tinggi badan wajib diisi.',
            'height_cm.integer' => 'Tinggi badan harus berupa angka saja.',
            'height_cm.min' => 'Tinggi badan minimal 100 cm.',
            'height_cm.max' => 'Tinggi badan maksimal 250 cm.',
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'weight_kg.integer' => 'Berat badan harus berupa angka saja.',
            'weight_kg.min' => 'Berat badan minimal 30 kg.',
            'weight_kg.max' => 'Berat badan maksimal 300 kg.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.min' => 'Alamat terlalu singkat. Lengkapi alamat tempat tinggal Anda.',
            'address.regex' => 'Alamat hanya boleh huruf, angka, spasi, dan tanda . , / # - ( ).',
            'city.required' => 'Kota wajib diisi.',
            'city.min' => 'Nama kota minimal 2 huruf.',
            'city.regex' => 'Kota hanya boleh huruf dan spasi (tanpa angka atau simbol).',
            'province.required' => 'Provinsi wajib diisi.',
            'province.min' => 'Nama provinsi minimal 2 huruf.',
            'province.regex' => 'Provinsi hanya boleh huruf dan spasi (tanpa angka atau simbol).',
            'postal_code.digits' => 'Kode pos harus 5 digit angka.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan login ke panel member.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon harus diawali 08 dan berisi 10–13 digit angka saja.',
            'need_for_exercise.required' => 'Kebutuhan latihan wajib diisi.',
            'need_for_exercise.min' => 'Jelaskan kebutuhan latihan minimal beberapa kata.',
            'need_for_exercise.regex' => 'Kebutuhan latihan hanya boleh huruf dan tanda baca biasa (tanpa angka atau simbol khusus).',
            'has_illness.required' => 'Pertanyaan riwayat penyakit wajib dijawab.',
            'illness_description.required_if' => 'Jelaskan riwayat penyakit Anda.',
            'illness_description.min' => 'Penjelasan penyakit terlalu singkat.',
            'illness_description.regex' => 'Penjelasan penyakit hanya boleh huruf dan tanda baca biasa (tanpa angka atau simbol khusus).',
            'under_doctor_supervision.required_if' => 'Pilih apakah masih dalam pengawasan dokter.',
            'has_injury.required' => 'Pertanyaan riwayat cedera wajib dijawab.',
            'injury_description.required_if' => 'Jelaskan riwayat cedera Anda.',
            'injury_description.min' => 'Penjelasan cedera terlalu singkat.',
            'injury_description.regex' => 'Penjelasan cedera hanya boleh huruf dan tanda baca biasa (tanpa angka atau simbol khusus).',
            'injury_recurrence.required_if' => 'Pilih pola kekambuhan cedera.',
            'previous_sports.regex' => 'Riwayat olahraga hanya boleh huruf dan tanda baca biasa (tanpa angka atau simbol khusus).',
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'nama depan',
            'last_name' => 'nama belakang',
            'birth_date' => 'tanggal lahir',
            'height_cm' => 'tinggi badan',
            'weight_kg' => 'berat badan',
            'postal_code' => 'kode pos',
            'phone' => 'nomor telepon',
            'need_for_exercise' => 'kebutuhan latihan',
            'illness_description' => 'penjelasan penyakit',
            'injury_description' => 'penjelasan cedera',
            'previous_sports' => 'riwayat olahraga',
        ];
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
            $type = $this->input('type');
            $slug = $this->input('package_slug');

            if ($type && $slug && ! MembershipPackage::find($type, $slug)) {
                $validator->errors()->add('package_slug', 'Paket membership tidak ditemukan.');

                return;
            }

            $package = MembershipPackage::find($type, $slug);

            if ($package && $this->boolean('with_pt') && ! MembershipPackage::allowsPtAddon($package)) {
                $validator->errors()->add('with_pt', 'Paket ini tidak mendukung tambahan PT.');
            }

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
