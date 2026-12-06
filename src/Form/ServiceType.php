<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Contraintes de sécurité sur le fichier envoyé
        $imageConstraints = [
            new File(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                maxSizeMessage: 'L\'image est trop lourde (2 Mo maximum).',
                mimeTypesMessage: 'Formats acceptés : JPG, PNG ou WEBP.',
            ),
        ];

        // À la création, l'image est obligatoire
        if ($options['image_required']) {
            array_unshift($imageConstraints, new NotNull(message: 'L\'image du service est obligatoire.'));
        }

        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du service',
                'empty_data' => '',
                'constraints' => [
                    new NotBlank(message: 'Le nom du service est obligatoire.'),
                    new Length(max: 255),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
                'required' => false,
                'placeholder' => '— Aucune catégorie —',
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image du service',
                'mapped' => false,
                'required' => $options['image_required'],
                'help' => 'JPG, PNG ou WEBP, 2 Mo maximum.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => $imageConstraints,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
            'image_required' => false,
        ]);
    }
}