<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Regex;

final class ReapprovisionnementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        foreach ($options['produits'] as $produit) {
            if (null === $produit->getFournisseur()) {
                continue;
            }

            $builder->add('produit_'.$produit->getId(), TextType::class, [
                'label' => 'Quantité pour '.$produit->getNom(),
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'inputmode' => 'numeric',
                    'maxlength' => 6,
                    'pattern' => '[0-9]{1,6}',
                    'placeholder' => '0',
                ],
                'constraints' => [
                    new Regex('/\A[0-9]{1,6}\z/', message: 'Saisissez un nombre entier entre 0 et 999 999.'),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('produits');
        $resolver->setAllowedTypes('produits', 'array');
    }
}
