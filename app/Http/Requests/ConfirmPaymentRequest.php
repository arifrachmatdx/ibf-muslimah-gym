<?php

namespace App\Http\Requests;

use App\Services\RegistrationDraftService;
use App\Support\PhpUploadLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class ConfirmPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $draftService = app(RegistrationDraftService::class);
        $hasProof = $draftService->isPaymentConfirmed();

        $proofRules = $hasProof
            ? ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.PhpUploadLimit::maxKilobytes()]
            : ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.PhpUploadLimit::maxKilobytes()];

        return [
            'payment_proof' => $proofRules,
        ];
    }

    public function messages(): array
    {
        $maxMb = PhpUploadLimit::maxMegabytes();

        return [
            'payment_proof.required' => 'Unggah bukti transfer terlebih dahulu.',
            'payment_proof.file' => "Bukti transfer gagal diunggah. Pastikan ukuran file maksimal {$maxMb} MB.",
            'payment_proof.uploaded' => "Bukti transfer gagal diunggah. Ukuran file melebihi batas server (maks. {$maxMb} MB) — coba kompres gambar atau restart server dengan `php artisan serve`.",
            'payment_proof.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'payment_proof.max' => "Ukuran bukti transfer maksimal {$maxMb} MB.",
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('payment_proof')) {
                return;
            }

            $file = $this->file('payment_proof');

            if ($file instanceof UploadedFile && ! $file->isValid()) {
                $validator->errors()->add('payment_proof', $this->uploadErrorMessage($file->getError()));
            }
        });
    }

    private function uploadErrorMessage(int $errorCode): string
    {
        $maxMb = PhpUploadLimit::maxMegabytes();

        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Ukuran file melebihi batas server (maks. {$maxMb} MB). Silakan kompres gambar atau restart server dengan `php artisan serve`.",
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diunggah.',
            default => 'Gagal mengunggah file. Silakan coba lagi.',
        };
    }
}
