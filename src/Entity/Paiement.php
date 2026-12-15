<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Paiement
{
    #[ORM\Column(length: 16)]
    public private(set) string $statut = 'en_attente';

    /** @param array<int, int> $quantites */
    public function __construct(
        #[ORM\Id, ORM\Column(length: 191)]
        public readonly string $sessionId,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
        public readonly Utilisateur $utilisateur,
        #[ORM\Column]
        public readonly array $quantites,
        #[ORM\Column]
        public readonly int $centimes,
    ) {
    }

    public function confirmer(): void
    {
        $this->statut = 'paye';
    }

    public function expirer(): void
    {
        $this->statut = 'expire';
    }
}
