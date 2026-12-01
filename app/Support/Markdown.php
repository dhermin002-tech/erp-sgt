<?php

namespace App\Support;

use Illuminate\Support\Str;

// Rendu Markdown sûr des contenus rédigés par les agents et les doyens (DESIGN-3011) :
// tout HTML saisi est supprimé et les liens javascript:, data:… sont refusés.
class Markdown
{
    public static function html(?string $texte): string
    {
        if ($texte === null || trim($texte) === '') {
            return '';
        }

        $html = Str::markdown($texte, [
            'html_input'         => 'escape', // le HTML saisi est affiché comme texte (rien n'est perdu, rien ne s'exécute)
            'allow_unsafe_links' => false,
            'max_nesting_level'  => 20,
        ]);

        // Images externes retirées (pas de pistage par pixel) : seules les images du SGT (/…) restent.
        return preg_replace_callback('/<img\b[^>]*>/i', function (array $m): string {
            if (preg_match('/\ssrc="(\/[^"\/][^"]*)"/i', $m[0])) {
                return $m[0];
            }
            $alt = preg_match('/\salt="([^"]*)"/i', $m[0], $a) ? $a[1] : '';

            return '<span class="sgt-md-image-retiree">[image externe retirée' . ($alt !== '' ? ' : ' . $alt : '') . ']</span>';
        }, $html) ?? '';
    }
}
