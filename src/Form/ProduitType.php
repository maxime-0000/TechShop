<?php

namespace App\Form;

use App\Entity\Fournisseur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

use App\Entity\Produit;
use App\Entity\Marque;
use App\Entity\Categorie;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;

class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', SearchType::class, [
                'label' => 'nom',
                'attr' => [
                    'placeholder' => 'Enter nom',
                ],
            ])
            ->add('marque', null, [
                'class' => Marque::class,
                'choice_label' => 'nom',
                'label' => 'Marque',
                'required' => true,
            ])
            ->add('categorie', null, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Categorie',
                'required' => true,
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'attr' => ['min' => 0],
            ])
            ->add('fournisseur', EntityType::class, [
                'class' => Fournisseur::class,
                'choice_label' => 'libelle',
                'placeholder' => 'Aucun fournisseur',
                'required' => false,
            ])
            ->add('description')
            ->add('imageUrl', null, [
                'label' => 'URL de l’image',
                'required' => true,
            ])
            ->add('prix', IntegerType::class, [
                'label' => 'Prix',
                'attr' => ['min' => 1],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}
