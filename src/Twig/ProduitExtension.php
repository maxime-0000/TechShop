<?php

namespace App\Twig;

use Symfony\Component\String\UnicodeString;
use Twig\Attribute\AsTwigFilter;

final class ProduitExtension
{
    #[AsTwigFilter('nom_produit_court')]
    public function nomCourt(string $nom): string
    {
        $nom = (new UnicodeString($nom))->trim();
        if ($nom->length() <= 30) {
            return $nom->toString();
        }

        if (1 === preg_match('/\A(\X{1,29})(?=\s)/u', $nom->toString(), $motifs)) {
            return trim($motifs[1]).'…';
        }

        return 'Produit…';
    }
}
