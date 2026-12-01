<?php

namespace App\DataFixtures;

use App\Entity\Level;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class LevelFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $levels = [
            'Débutant' => 'Aucune connaissance préalable requise.',
            'Intermédiaire' => 'Connaissances de base dans le domaine.',
            'Avancé' => 'Bonne maîtrise des concepts et techniques du domaine.',
        ];

        foreach ($levels as $name => $prerequisites) {
            $level = new Level();
            $level->setName($name);
            $level->setPrerequisites($prerequisites);

            $manager->persist($level);
        }

        $manager->flush();
    }
}