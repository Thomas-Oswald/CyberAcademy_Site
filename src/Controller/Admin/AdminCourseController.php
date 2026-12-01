<?php

namespace App\Controller\Admin;

use App\Repository\CourseRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Course;
use App\Form\CourseType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use App\Repository\CommentRepository;

#[IsGranted('ROLE_ADMIN')]
final class AdminCourseController extends AbstractController
{
    #[Route('/admin/courses', name: 'app_admin_courses')]
    public function index(
        CourseRepository $courseRepository,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        $query = $courseRepository->findForAdminPagination();

        $courses = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('admin/courses/index.html.twig', [
            'courses' => $courses,
        ]);
    }

    #[Route('/admin/courses/new', name: 'app_admin_courses_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $manager,
        SluggerInterface $slugger,
        CourseRepository $courseRepository
    ): Response {
        $course = new Course();
        $course->setIsPublished(false);

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $baseSlug = (string) $slugger->slug($course->getName())->lower();
            $slug = $baseSlug;
            $number = 2;

            while ($courseRepository->findOneBy(['slug' => $slug]) !== null) {
                $slug = $baseSlug . '-' . $number;
                $number++;
            }

            $course->setSlug($slug);
            $course->setCreatedAt(new \DateTimeImmutable());

            $manager->persist($course);
            $manager->flush();

            $this->addFlash('success', 'La formation a bien été ajoutée.');

            return $this->redirectToRoute('app_admin_courses');
        }

        return $this->render('admin/courses/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }


    #[Route('/admin/courses/{id}/edit', name: 'app_admin_courses_edit', methods: ['GET', 'POST'])]
    public function edit(
        Course $course,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setUpdatedAt(new \DateTimeImmutable());

            $manager->flush();

            $this->addFlash('success', 'La formation a bien été modifiée.');

            return $this->redirectToRoute('app_admin_courses');
        }

        return $this->render('admin/courses/new.html.twig', [
            'form' => $form->createView(),
            'mode' => 'edit',
        ]);
    }


    #[Route('/admin/courses/{id}/toggle-publication', name: 'app_admin_courses_toggle', methods: ['POST'])]
    public function togglePublication(
        Course $course,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        if (!$this->isCsrfTokenValid('toggle-publication-' . $course->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $course->setIsPublished(!$course->isPublished());
        $course->setUpdatedAt(new \DateTimeImmutable());

        $manager->flush();

        $this->addFlash(
            'success',
            $course->isPublished() ? 'La formation a été publiée.' : 'La formation a été masquée.'
        );

        return $this->redirectToRoute('app_admin_courses');
    }


    #[Route('/admin/courses/{id}/delete', name: 'app_admin_courses_delete', methods: ['POST'])]
    public function delete(
        Course $course,
        Request $request,
        EntityManagerInterface $manager,
        CommentRepository $commentRepository
    ): Response {
        if (!$this->isCsrfTokenValid('delete-course-' . $course->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $commentCount = $commentRepository->count([
            'course' => $course,
        ]);

        if ($commentCount > 0) {
            $this->addFlash(
                'warning',
                'Cette formation possède des commentaires et ne peut pas être supprimée. Vous pouvez toutefois la masquer pour la retirer du catalogue public.'
            );

            return $this->redirectToRoute('app_admin_courses');
        }

        $manager->remove($course);
        $manager->flush();

        $this->addFlash('success', 'La formation a bien été supprimée.');

        return $this->redirectToRoute('app_admin_courses');
    }
}
