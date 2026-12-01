<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class UserFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;
    private SluggerInterface $slugger;

    public function __construct(
        UserPasswordHasherInterface $hasher,
        SluggerInterface $slugger
    ) {
        $this->hasher = $hasher;
        $this->slugger = $slugger;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $genders = ['male', 'female'];

        for ($i = 10; $i <= 65; $i++) {
            $gender = $faker->randomElement($genders);

            $user = new User();
            $user->setFirstName($faker->firstName($gender));
            $user->setLastName($faker->lastName());

            $email = $this->slugger->slug($user->getFirstName())->lower()
                . '.' . $this->slugger->slug($user->getLastName())->lower()
                . $i . '@example.test';

            $user->setEmail($email);
            $user->setPassword(
                $this->hasher->hashPassword($user, 'Test1234!')
            );

            $user->setRoles(['ROLE_USER']);
            $user->setIsDisabled(false);
            $user->setCreatedAt(new \DateTimeImmutable());
            $user->setUpdatedAt(new \DateTimeImmutable());

            $manager->persist($user);
        }

        $manager->flush();

        // Premier administrateur
        $admin = new User();
        $admin->setFirstName('John');
        $admin->setLastName('Doe');
        $admin->setEmail('john.doe@example.test');
        $admin->setPassword(
            $this->hasher->hashPassword($admin, 'Test1234!')
        );
        $admin->setCreatedAt(new \DateTimeImmutable());
        $admin->setUpdatedAt(new \DateTimeImmutable());
        $admin->setIsDisabled(false);
        $admin->setRoles(['ROLE_ADMIN']);

        $manager->persist($admin);
        $manager->flush();

        // Deuxième administrateur
        $admin = new User();
        $admin->setFirstName('Thomas');
        $admin->setLastName('Oswald');
        $admin->setEmail('thomas.oswald@example.test');
        $admin->setPassword(
            $this->hasher->hashPassword($admin, 'Test1234!')
        );
        $admin->setCreatedAt(new \DateTimeImmutable());
        $admin->setUpdatedAt(new \DateTimeImmutable());
        $admin->setIsDisabled(false);
        $admin->setRoles(['ROLE_SUPER_ADMIN']);

        $manager->persist($admin);
        $manager->flush();
    }
}
