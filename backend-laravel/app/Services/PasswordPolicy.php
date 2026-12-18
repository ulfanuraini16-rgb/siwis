<?php

namespace App\Services;

class PasswordPolicy
{
    public static function error(string $password, int $minimumLength = 6, string $label = 'Password'): ?string
    {
        if (mb_strlen($password) < $minimumLength) {
            return "{$label} minimal {$minimumLength} karakter.";
        }

        if (!preg_match('/\p{Lu}/u', $password)) {
            return "{$label} harus mengandung minimal 1 huruf besar.";
        }

        if (!preg_match('/\p{N}/u', $password)) {
            return "{$label} harus mengandung minimal 1 angka.";
        }

        if (!preg_match('/[\p{P}\p{S}]/u', $password)) {
            return "{$label} harus mengandung minimal 1 simbol.";
        }

        return null;
    }
}
