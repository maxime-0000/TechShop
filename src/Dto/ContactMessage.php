<?php

namespace App\Dto;

use App\Entity\Produit;
use Symfony\Component\Validator\Constraints as Assert;

class ContactMessage
{
    #[Assert\NotBlank(message: 'Veuillez indiquer votre adresse e-mail.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse e-mail valide.')]
    private ?string $email = null;

    private ?Produit $produit = null;

    #[Assert\Range(min: 1, max: 5)]
    private ?int $note = null;

    #[Assert\NotBlank(message: 'Veuillez choisir le type de problème.')]
    private ?string $probleme = null;

    #[Assert\NotBlank(message: 'Veuillez décrire votre demande.')]
    #[Assert\Length(max: 5000, maxMessage: 'Votre description ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $description = null;

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getProduit(): ?Produit
    {
        return $this->produit;
    }

    public function setProduit(?Produit $produit): static
    {
        $this->produit = $produit;

        return $this;
    }

    public function getProbleme(): ?string
    {
        return $this->probleme;
    }

    public function getNote(): ?int
    {
        return $this->note;
    }

    public function setNote(?int $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function setProbleme(?string $probleme): static
    {
        $this->probleme = $probleme;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }
}
