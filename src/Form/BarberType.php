<?php

namespace App\Form;

use App\Entity\Barber;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class BarberType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['is_edit'] ?? false;
        
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du salon / Votre nom',
                'attr' => ['placeholder' => 'ex: Le Barbier Moderne'],
                'constraints' => [new NotBlank(['message' => 'Le nom est obligatoire'])],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email du salon',
                'attr' => ['placeholder' => 'contact@monsalon.com'],
                'constraints' => [new NotBlank(['message' => 'L\'email est obligatoire'])],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Numéro de téléphone',
                'attr' => ['placeholder' => '+33 6 12 34 56 78'],
                'constraints' => [new NotBlank(['message' => 'Le téléphone est obligatoire'])],
            ])
            ->add('location', TextType::class, [
                'label' => 'Adresse / Localisation',
                'attr' => ['placeholder' => '123 Rue de la République, Ville'],
                'constraints' => [new NotBlank(['message' => 'La localisation est obligatoire'])],
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo de profil',
                'mapped' => false,
                'required' => !$isEdit,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/jpg',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image valide (JPG, PNG)',
                    ]),
                    ...(!$isEdit ? [new NotBlank(['message' => 'La photo est obligatoire'])] : []),
                ],
                'attr' => ['accept' => 'image/*'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Barber::class,
            'is_edit' => false,
        ]);
    }
}