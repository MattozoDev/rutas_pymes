<?php

namespace App\Services;

final class EnlaceWhatsapp
{
    public static function crear(?string $telefono, string $texto): string
    {
        $telefono = preg_replace('/\D+/', '', (string) $telefono);

        if (strlen($telefono) === 9) {
            $telefono = '56'.$telefono;
        }

        return 'https://wa.me/'.$telefono.'?text='.rawurlencode($texto);
    }
}
