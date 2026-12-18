<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MahasiswaIdentityValidator
{
    public static function message(string $nim, string $email, ?int $mahasiswaId = null, ?int $userId = null): ?string
    {
        $nimRule = Rule::unique('mahasiswa', 'nim');

        if ($mahasiswaId !== null) {
            $nimRule->ignore($mahasiswaId);
        }

        $validator = Validator::make(
            compact('nim'),
            ['nim' => [$nimRule]],
            ['nim.unique' => 'NIM sudah terdaftar dalam sistem.'],
        );

        return $validator->errors()->first() ?: self::emailMessage($email, $mahasiswaId, $userId);
    }

    public static function emailMessage(string $email, ?int $mahasiswaId = null, ?int $userId = null): ?string
    {
        $mahasiswaEmailRule = Rule::unique('mahasiswa', 'email');
        $userEmailRule = Rule::unique('users', 'email');

        if ($mahasiswaId !== null) {
            $mahasiswaEmailRule->ignore($mahasiswaId);
        }

        if ($userId !== null) {
            $userEmailRule->ignore($userId);
        }

        $validator = Validator::make(
            compact('email'),
            ['email' => [$mahasiswaEmailRule, $userEmailRule]],
            ['email.unique' => 'Email sudah digunakan oleh akun lain.'],
        );

        return $validator->errors()->first() ?: null;
    }
}
