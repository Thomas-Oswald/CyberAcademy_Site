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


final class PostController extends AbstractController
{
    #[Route('/post', name: 'app_post')]
    public function index(Request $request, CourseRepository $repository): Response
    {
        $category = (string) $request->query->get('category', 'all');
        $courses = $this->getCourses($repository, $category);

        // Catégories
        $categories = [
            'all' => ['name' => 'Toutes les spécialités', 'count' => 6],
            'hacking' => ['name' => 'Hacking', 'count' => 2],
            'implants' => ['name' => 'Implants cybernétiques', 'count' => 1],
            'infiltration' => ['name' => 'Infiltration', 'count' => 1],
            'survie' => ['name' => 'Survie urbaine', 'count' => 1],
            'ia' => ['name' => 'Intelligence artificielle', 'count' => 1],
        ];

        // Récupération des filtres
        $category = (string) $request->query->get('category', 'all');
        $levels = $request->query->all('levels');
        $search = trim((string) $request->query->get('q', ''));
        $sort = (string) $request->query->get('sort', 'default');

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
            'selectedCategory' => $category,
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



    private function getCourses(CourseRepository $repository, string $selectedCategory = 'all'): array
    {
        // Correspondance avec les filtres existants
        $categorySlugs = [
            'Hacking' => 'hacking',
            'Implants cybernétiques' => 'implants',
            'Infiltration' => 'infiltration',
            'Survie urbaine' => 'survie',
            'Intelligence artificielle' => 'ia',
        ];

        // Récupérer les formations publiées depuis la bdd
        $categoryName = array_search($selectedCategory, $categorySlugs, true);

        if ($selectedCategory === 'all') {
            $courses = $repository->findBy(
                ['isPublished' => true],
                ['createdAt' => 'DESC']
            );
        } elseif ($categoryName !== false) {
            $courses = $repository->findByCategory($categoryName);
        } else {
            $courses = [];
        }

        $results = [];

        foreach ($courses as $course) {
            $category = $course->getCategory()->getName();

            $results[] = [
                'name' => $course->getName(),
                'slug' => $course->getSlug(),
                'category' => $category,
                'categorySlug' => $categorySlugs[$category] ?? '',
                'level' => $course->getLevel()->getName(),
                'duration' => $course->getDuration(),
                'price' => $course->getPrice(),
                'image' => $course->getImage(),
            ];
        }

        return $results;
    }
}
