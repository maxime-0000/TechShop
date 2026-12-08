<?php

namespace App\Form;

use App\Entity\Produit;
use App\Entity\Marque;
use App\Entity\Categorie;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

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
            ->add('save', SubmitType::class, [
                'attr' => ['class' => 'save'],
            ])
            ->add('marque', null, [
                'class' => Marque::class,
                'choice_label' => 'nom',
                'label' => 'Marque',
            ])
            ->add('categorie', null, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Categorie',
            ])
            ->add('nom')
            ->add('quantite')
            ->add('description')
            ->add('imageUrl')
            ->add('prix')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}
