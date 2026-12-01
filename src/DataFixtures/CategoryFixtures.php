<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CategoryFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $categories = [
            'Hacking' => 'Sécurité informatique et hacking éthique.',
            'Implants cybernétiques' => 'Technologies et implants du futur.',
            'Infiltration' => 'Techniques d’infiltration et de discrétion.',
            'Survie urbaine' => 'Survie et adaptation en milieu urbain.',
            'Intelligence artificielle' => 'Découverte des systèmes intelligents.',
        ];

        foreach ($categories as $name => $description) {
            $category = new Category();
            $category->setName($name);
            $category->setDescription($description);

            $manager->persist($category);
        }

        $manager->flush();
    }
}