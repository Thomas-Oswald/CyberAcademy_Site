<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Vich\UploaderBundle\Form\Type\VichFileType;

class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la formation',
                'attr' => [
                    'class' => 'input w-full',
                    'maxlength' => 120,
                    'placeholder' => 'Ex. : Sécuriser un réseau clandestin',
                ],
            ])

            ->add('imageFile', VichFileType::class, [
                'label' => 'Image de la formation',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'attr' => [
                    'class' => 'file-input w-full',
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ])

            ->add('programFile', VichFileType::class, [
                'label' => 'Programme PDF',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'attr' => [
                    'class' => 'file-input w-full',
                    'accept' => '.pdf,application/pdf',
                ],
            ])

            ->add('smallDescription', TextareaType::class, [
                'label' => 'Description courte',
                'attr' => [
                    'class' => 'textarea w-full',
                    'rows' => 3,
                ],
            ])
            ->add('fullDescription', TextareaType::class, [
                'label' => 'Description complète',
                'attr' => [
                    'class' => 'textarea w-full',
                    'rows' => 7,
                ],
            ])
            ->add('duration', TextType::class, [
                'label' => 'Durée (en heures)',
                'help' => 'Saisissez uniquement un nombre, par exemple 12.',
                'invalid_message' => 'Veuillez saisir un nombre d’heures valide.',
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'Ex. : 12',
                    'inputmode' => 'numeric',
                    'pattern' => '[0-9]+',
                ],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix (€)',
                'currency' => false,
                'input' => 'string',
                'scale' => 2,
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'Ex. : 49,00',
                ],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisir une catégorie',
                'attr' => [
                    'class' => 'select w-full',
                ],
            ])
            ->add('level', EntityType::class, [
                'label' => 'Niveau',
                'class' => Level::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisir un niveau',
                'attr' => [
                    'class' => 'select w-full',
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier la formation',
                'required' => false,
                'attr' => [
                    'class' => 'checkbox checkbox-primary',
                ],
            ]);

        // CallbackTransformer permet d'afficher une valeur sous une forme dans un formulaire et de l'enregistrer sous une autre
        $builder->get('duration')->addModelTransformer(new CallbackTransformer(
            static fn(?string $duration): string =>
            trim(preg_replace('/\s*heures?$/iu', '', $duration ?? '') ?? ''),

            static function (?string $duration): string {
                $hours = trim((string) $duration);

                if (!ctype_digit($hours) || (int) $hours < 1) {
                    throw new TransformationFailedException();
                }

                return $hours . ' heures';
            }
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
        ]);
    }
}
