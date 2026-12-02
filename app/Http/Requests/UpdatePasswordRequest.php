<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    /** Pesan galat masuk ke kantong "password" supaya tidak tercampur dengan formulir data diri. */
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'password' => [
                'required', 'confirmed', Password::min(8)->letters()->numbers(),
                fn ($attr, $value, $fail) => Hash::check((string) $value, (string) $this->user()->password)
                    ? $fail('Kata sandi baru harus berbeda dari yang lama.') : null,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Pengulangan kata sandi baru tidak sama.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.letters' => 'Kata sandi baru harus memuat huruf.',
            'password.numbers' => 'Kata sandi baru harus memuat angka.',
        ];
    }
}
