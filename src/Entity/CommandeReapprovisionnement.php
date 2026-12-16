<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class CommandeReapprovisionnement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public private(set) ?int $id = null;

    /** @param list<array{produitId: int, nom: string, quantite: int}> $lignes */
    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
        public readonly Fournisseur $fournisseur,
        #[ORM\Column]
        public readonly array $lignes,
        #[ORM\Column]
        public readonly \DateTimeImmutable $creeLe = new \DateTimeImmutable(),
    ) {
    }
}
