<?php

namespace App\Form;

use App\Entity\News;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Form\Type\VichFileType;

final class NewsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Titre de l’actualité',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 120),
                ],
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'Ex. : Les nouvelles menaces en cybersécurité',
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de l’actualité',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
                'attr' => [
                    'class' => 'textarea w-full min-h-48',
                    'placeholder' => 'Rédigez le contenu de votre actualité...',
                ],
            ])
            ->add('imageFile', VichFileType::class, [
                'label' => 'Image de l’actualité',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'attr' => [
                    'class' => 'file-input w-full',
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => News::class,
        ]);
    }
}
