<?php

namespace App\Support;

/**
 * Texte affiché d'une notification enregistrée (DESIGN-3011) : les anciens messages
 * portaient un émoji « 🤖 » devant le nom de l'agent ; il est remplacé par « l'agent IA ».
 */
final class MessageNotification
{
    public static function texte(?string $message, string $parDefaut = '—'): string
    {
        if ($message === null || trim($message) === '') {
            return $parDefaut;
        }

        return trim(str_replace(['🤖 ', '🤖'], ["l'agent IA ", ''], $message));
    }
}
