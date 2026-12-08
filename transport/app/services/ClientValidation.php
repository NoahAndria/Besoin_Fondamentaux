<?php

namespace app\services;

class ClientValidation
{
    public static function text($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    public static function nameError(string $name, int $maxLength): ?string
    {
        return preg_match('/\A[^\p{Cc}]{1,' . $maxLength . '}\z/u', $name) === 1
            ? null
            : 'Saisissez un nom de 1 à ' . $maxLength . ' caractères.';
    }

    public static function newPasswordError($password): ?string
    {
        if (!is_string($password) || preg_match('/\A[^\x00]{8,}\z/u', $password) !== 1) {
            return 'Saisissez un mot de passe d’au moins 8 caractères.';
        }
        return strlen($password) > 72 ? 'Utilisez au maximum 72 octets pour ce mot de passe.' : null;
    }

    public static function phoneFormatError(string $tel): ?string
    {
        return strlen($tel) <= 40 && preg_match('/\A\+?[0-9 ().-]*[0-9][0-9 ().-]*\z/', $tel) === 1
            ? null
            : 'Saisissez un numéro de téléphone valide.';
    }
}
