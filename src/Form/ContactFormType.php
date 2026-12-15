<?php

namespace App\Form;

use App\Dto\ContactMessage;
use App\Entity\Produit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class ContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'disabled' => $options['email_readonly'],
                'attr' => ['class' => 'form-control', 'autocomplete' => 'email'],
            ])
            ->add('produit', EntityType::class, [
                'class' => Produit::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisissez un produit (facultatif)',
                'required' => false,
                'label' => 'Produit concerné',
                'attr' => ['class' => 'form-control'],
            ]);

        if ($options['avis_client']) {
            $builder->add('note', ChoiceType::class, [
                'label' => 'Votre note',
                'choices' => [
                    '1 étoile' => 1,
                    '2 étoiles' => 2,
                    '3 étoiles' => 3,
                    '4 étoiles' => 4,
                    '5 étoiles' => 5,
                ],
                'expanded' => true,
                'constraints' => [new NotNull(message: 'Veuillez choisir une note de 1 à 5 étoiles.')],
            ]);
        } else {
            $builder->add('probleme', ChoiceType::class, [
                'choices' => [
                    'Défaut technique' => 'Défaut technique',
                    'Défaut visuel' => 'Défaut visuel',
                    'Commande ou livraison' => 'Commande ou livraison',
                    'Question sur un produit' => 'Question sur un produit',
                    'Autre demande' => 'Autre demande',
                ],
                'placeholder' => 'Choisissez le type de demande',
                'label' => 'Motif de votre demande',
                'attr' => ['class' => 'form-control'],
            ]);
        }

        $builder->add('description', TextareaType::class, [
            'label' => $options['avis_client'] ? 'Votre avis' : 'Description',
            'attr' => [
                'class' => 'form-control',
                'rows' => 7,
                'maxlength' => 5000,
                'placeholder' => $options['avis_client'] ? 'Partagez votre expérience avec nous.' : 'Décrivez précisément le problème rencontré ou votre demande.',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContactMessage::class,
            'email_readonly' => false,
            'avis_client' => false,
        ]);
        $resolver->setAllowedTypes('email_readonly', 'bool');
        $resolver->setAllowedTypes('avis_client', 'bool');
    }
}
