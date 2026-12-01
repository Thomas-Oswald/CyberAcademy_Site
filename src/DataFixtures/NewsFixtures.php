<?php

namespace App\DataFixtures;

use App\Entity\News;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class NewsFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $actualites = [
            [
                'name' => 'Nouveau module : IA tactique',
                'slug' => 'nouveau-module-ia-tactique',
                'date' => '2026-10-24',
                'image' => 'actualite-ia.webp',
                'content' => 'Les systèmes autonomes entrent dans le programme avancé. Suivez les prochaines annonces de l’académie pour découvrir les séances à venir.',
            ],
            [
                'name' => 'Ouverture du laboratoire réseau',
                'slug' => 'ouverture-laboratoire-reseau',
                'date' => '2026-10-20',
                'image' => 'actualite-laboratoire.webp',
                'content' => 'Un nouvel environnement pour pratiquer en toute sécurité. Suivez les prochaines annonces de l’académie pour découvrir les séances à venir.',
            ],
            [
                'name' => 'Session nocturne : infiltration',
                'slug' => 'session-nocturne-infiltration',
                'date' => '2026-10-16',
                'image' => 'actualite-infiltration.webp',
                'content' => 'Découvrez le programme de simulation en zone urbaine. Suivez les prochaines annonces de l’académie pour découvrir les séances à venir.',
            ],
            [
                'name' => 'Atelier : survivre en ville',
                'slug' => 'atelier-survivre-en-ville',
                'date' => '2026-10-12',
                'image' => 'actualite-survie.webp',
                'content' => 'Les bases de l’orientation et de la survie en mégalopole. Suivez les prochaines annonces de l’académie pour découvrir les séances à venir.',
            ],
        ];

        foreach ($actualites as $actualite) {
            $existingNews = $manager->getRepository(News::class)->findOneBy([
                'slug' => $actualite['slug'],
            ]);

            if ($existingNews !== null) {
                continue;
            }

            $news = new News();
            $news->setName($actualite['name']);
            $news->setSlug($actualite['slug']);
            $news->setCreatedAt(new \DateTimeImmutable($actualite['date']));
            $news->setImage($actualite['image']);
            $news->setContent($actualite['content']);

            $manager->persist($news);
        }

        $manager->flush();
    }
}