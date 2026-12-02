<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CourseRepository;
use App\Entity\Comment;
use App\Entity\User;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Course;
use App\Repository\CategoryRepository;
use App\Repository\LevelRepository;

final class PostController extends AbstractController
{

    #[Route('/post', name: 'app_post')]
    public function index(
        Request $request,
        CourseRepository $repository,
        CategoryRepository $categoryRepository,
        LevelRepository $levelRepository
    ): Response {
        // Récupérer toutes les formations publiées avec leurs relations.
        $publishedCourses = $repository->findPublishedWithRelations();

        // Construire les catégories depuis la base de données.
        $categories = [
            'all' => [
                'name' => 'Toutes les spécialités',
                'count' => count($publishedCourses),
            ],
        ];

        foreach ($categoryRepository->findBy([], ['name' => 'ASC']) as $category) {
            $key = 'category_' . $category->getId();

            $categories[$key] = [
                'name' => $category->getName(),
                'count' => 0,
            ];
        }

        // Calculer le nombre de formations publiées par catégorie.
        foreach ($publishedCourses as $course) {
            $key = 'category_' . $course->getCategory()->getId();

            if (isset($categories[$key])) {
                ++$categories[$key]['count'];
            }
        }

        // Récupération des filtres.
        $selectedCategory = (string) $request->query->get('category', 'all');
        $levels = $request->query->all('levels');
        $search = trim((string) $request->query->get('q', ''));
        $sort = (string) $request->query->get('sort', 'default');

        // Préparer les formations pour l'affichage.
        $courses = $this->getCourses($publishedCourses, $selectedCategory);

        // Filtrage des formations

        // Filtrage des formations
        $courses = array_filter($courses, static function (array $course) use ($levels, $search): bool {
            if ($levels !== [] && !in_array($course['level'], $levels, true)) {
                return false;
            }

            if (
                $search !== '' &&
                mb_stripos($course['name'], $search) === false &&
                mb_stripos($course['category'], $search) === false &&
                mb_stripos($course['level'], $search) === false
            ) {
                return false;
            }

            return true;
        });

        // Tri par prix
        if ($sort === 'price_asc') {
            usort($courses, static fn(array $a, array $b): int => $a['price'] <=> $b['price']);
        } elseif ($sort === 'price_desc') {
            usort($courses, static fn(array $a, array $b): int => $b['price'] <=> $a['price']);
        }

        return $this->render('post/index.html.twig', [
            'courses' => $courses,
            'categories' => $categories,
            'availableLevels' => $levelRepository->findBy([], ['name' => 'ASC']),
            'selectedCategory' => $selectedCategory,
            'selectedLevels' => $levels,
            'search' => $search,
            'sort' => $sort,
        ]);
    }


    #[Route('/post/{slug}', name: 'app_post_show')]
    public function show(
        CourseRepository $repository,
        string $slug,
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $course = $repository->findOneBy([
            'slug' => $slug,
            'isPublished' => true,
        ]);

        if (!$course) {
            throw $this->createNotFoundException('Formation introuvable.');
        }


        $commentForm = null;
        $hasComment = false;
        $userComment = null;
        $user = $this->getUser();

        if ($user instanceof User && $this->isGranted('ROLE_USER')) {
            $userComment = $commentRepository->findOneBy([
                'user' => $user,
                'course' => $course,
            ]);

            $hasComment = $userComment !== null;

            // Autoriser un nouvel avis ou la correction d'un avis masqué.
            if ($userComment === null || $userComment->isDisabled()) {
                $isCorrection = $userComment !== null;

                // Réutiliser le commentaire existant lorsqu'il est masqué.
                $comment = $userComment ?? new Comment();

                $commentForm = $this->createForm(CommentType::class, $comment);
                $commentForm->handleRequest($request);

                if ($commentForm->isSubmitted() && $commentForm->isValid()) {
                    if (!$isCorrection) {
                        $comment->setUser($user);
                        $comment->setCourse($course);
                        $comment->setCreatedAt(new \DateTimeImmutable());

                        $entityManager->persist($comment);
                    }

                    if ($isCorrection) {
                        $comment->setReformulatedAt(new \DateTimeImmutable());
                    }

                    $entityManager->flush();

                    $this->addFlash(
                        'success',
                        $isCorrection
                            ? 'Votre commentaire a été reformulé. Il restera masqué jusqu’à sa réactivation par un administrateur.'
                            : 'Votre commentaire a été publié.'
                    );

                    return $this->redirectToRoute('app_post_show', [
                        'slug' => $slug,
                    ]);
                }
            }
        }

        $comments = $commentRepository->findBy(
            [
                'course' => $course,
                'isDisabled' => false,
            ],
            ['createdAt' => 'DESC']
        );
        $totalRating = 0;

        foreach ($comments as $comment) {
            $totalRating += $comment->getRating();
        }

        $averageRating = count($comments) > 0
            ? round($totalRating / count($comments), 1)
            : null;
        return $this->render('post/show.html.twig', [
            'course' => $course,
            'commentForm' => $commentForm?->createView(),
            'hasComment' => $hasComment,
            'comments' => $comments,
            'averageRating' => $averageRating,
            'userComment' => $userComment,
        ]);
    }

    /**
     * @param Course[] $publishedCourses
     */
    private function getCourses(
        array $publishedCourses,
        string $selectedCategory = 'all'
    ): array {
        $results = [];

        foreach ($publishedCourses as $course) {
            $category = $course->getCategory();

            // Filtrer par l'identifiant de la catégorie.
            $categoryKey = 'category_' . $category->getId();

            if (
                $selectedCategory !== 'all'
                && $selectedCategory !== $categoryKey
            ) {
                continue;
            }

            $results[] = [
                'name' => $course->getName(),
                'slug' => $course->getSlug(),
                'category' => $category->getName(),
                'level' => $course->getLevel()->getName(),
                'duration' => $course->getDuration(),
                'price' => $course->getPrice(),
                'image' => $course->getImage(),
            ];
        }

        return $results;
    }
}
