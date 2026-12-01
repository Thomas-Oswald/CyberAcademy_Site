<?php

namespace App\Form;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class ContactType extends AbstractType
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Seuls les administrateurs actifs peuvent recevoir un message.
        $administrators = array_values(array_filter(
            $this->userRepository->findAll(),
            static fn (User $user): bool =>
                !$user->isDisabled()
                && (
                    in_array('ROLE_ADMIN', $user->getRoles(), true)
                    || in_array('ROLE_SUPER_ADMIN', $user->getRoles(), true)
                )
        ));

        $builder
            ->add('name', TextType::class, [
                'label' => 'Votre nom',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 120),
                ],
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'Votre nom',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse email',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Email(),
                ],
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'exemple@email.com',
                ],
            ])
            ->add('recipient', EntityType::class, [
                'class' => User::class,
                'choices' => $administrators,
                'choice_label' => static fn (User $user): string =>
                    $user->getFirstName() . ' ' . $user->getLastName(),
                'label' => 'Administrateur destinataire',
                'placeholder' => 'Choisir un administrateur',
                'constraints' => [
                    new Assert\NotNull(),
                ],
                'attr' => [
                    'class' => 'select w-full',
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => 'Sujet',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 150),
                ],
                'attr' => [
                    'class' => 'input w-full',
                    'placeholder' => 'Objet de votre demande',
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Votre message',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 10, max: 3000),
                ],
                'attr' => [
                    'class' => 'textarea w-full min-h-40',
                    'placeholder' => 'Décrivez votre demande...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
