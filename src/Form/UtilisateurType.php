<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;


class UtilisateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email')
            ->add('roles', ChoiceType::class, [
            'choices' => [
                'Client' => 'ROLE_CLIENT',
                'Administrateur' => 'ROLE_ADMIN',
                'Responsable Marketing' => 'ROLE_RESPONSABLE_MARKETING',
                'Responsable Entrepro' => 'ROLE_RESPONSABLE_ENTREPROT',
            ],
            'multiple' => true,
            'expanded' => true, // cases à cocher ; mettre false pour une liste déroulante
            'label' => 'Rôles',
        ])
            ->add('password', PasswordType::class, [
                'label' => 'Mot de passe',
                'constraints' => [new NotBlank(message: 'Le mot de passe est obligatoire.'), new Length(min: 6, minMessage: '6 caractères minimum.'),],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}
