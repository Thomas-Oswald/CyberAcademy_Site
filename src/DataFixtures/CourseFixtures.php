<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\String\Slugger\SluggerInterface;

class CourseFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly SluggerInterface $slugger
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $courses = [
            [
                'name' => 'Initiation au hacking éthique',
                'category' => 'Hacking',
                'level' => 'Débutant',
                'duration' => '12 heures',
                'price' => '79.00',
                'image' => 'formations_hacking.webp',
            ],
            [
                'name' => 'Neuro-implants : bases & sécurité',
                'category' => 'Implants cybernétiques',
                'level' => 'Intermédiaire',
                'duration' => '18 heures',
                'price' => '129.00',
                'image' => 'formations_implants.webp',
            ],
            [
                'name' => 'Protocoles d’infiltration urbaine',
                'category' => 'Infiltration',
                'level' => 'Avancé',
                'duration' => '14 heures',
                'price' => '99.00',
                'image' => 'formations_infiltration.webp',
            ],
            [
                'name' => 'IA & systèmes autonomes',
                'category' => 'Intelligence artificielle',
                'level' => 'Intermédiaire',
                'duration' => '16 heures',
                'price' => '119.00',
                'image' => 'formations_ia.webp',
            ],
            [
                'name' => 'Survivre dans une mégalopole',
                'category' => 'Survie urbaine',
                'level' => 'Débutant',
                'duration' => '10 heures',
                'price' => '69.00',
                'image' => 'formations_survie.webp',
            ],
            [
                'name' => 'Sécuriser un réseau clandestin',
                'category' => 'Hacking',
                'level' => 'Avancé',
                'duration' => '20 heures',
                'price' => '149.00',
                'image' => 'formations_hacking02.webp',
            ],
        ];

        foreach ($courses as $data) {
            $category = $manager->getRepository(Category::class)
                ->findOneBy(['name' => $data['category']]);

            $level = $manager->getRepository(Level::class)
                ->findOneBy(['name' => $data['level']]);

            if ($category === null || $level === null) {
                throw new \LogicException('Catégorie ou niveau introuvable.');
            }

            $course = new Course();
            $course->setName($data['name']);
            $course->setSmallDescription($faker->sentence());
            $course->setFullDescription($faker->paragraphs(3, true));
            $course->setDuration($data['duration']);
            $course->setPrice($data['price']);
            $course->setCreatedAt(
                \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-30 days', 'now')
                )
            );
            $course->setIsPublished(true);
            $course->setSlug(
                $this->slugger->slug($data['name'])->lower()->toString()
            );
            $course->setImage($data['image']);
            $course->setCategory($category);
            $course->setLevel($level);

            $manager->persist($course);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            CategoryFixtures::class,
            LevelFixtures::class,
        ];
    }
}