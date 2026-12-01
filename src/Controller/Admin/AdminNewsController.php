<?php

namespace App\Controller\Admin;

use App\Repository\NewsRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\News;
use App\Form\NewsType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/news')]
#[IsGranted('ROLE_ADMIN')]
final class AdminNewsController extends AbstractController
{
    #[Route('', name: 'app_admin_news', methods: ['GET'])]
    public function index(
        NewsRepository $newsRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        $news = $paginator->paginate(
            $newsRepository->findForPagination(),
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('admin/news/index.html.twig', [
            'news' => $news,
        ]);
    }

    #[Route('/new', name: 'app_admin_news_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        NewsRepository $newsRepository,
        SluggerInterface $slugger
    ): Response {
        $news = new News();

        $form = $this->createForm(NewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $baseSlug = (string) $slugger->slug($news->getName())->lower();
            $baseSlug = rtrim(substr($baseSlug, 0, 170), '-');

            if ($baseSlug === '') {
                $baseSlug = 'actualite';
            }

            $slug = $baseSlug;
            $counter = 2;

            while ($newsRepository->findOneBy(['slug' => $slug])) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $news->setSlug($slug);
            $news->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($news);
            $entityManager->flush();

            $this->addFlash('success', 'L’actualité a bien été créée.');

            return $this->redirectToRoute('app_admin_news');
        }

        return $this->render('admin/news/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_news_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        NewsRepository $newsRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $news = $newsRepository->find($id);

        if (!$news) {
            throw $this->createNotFoundException('Actualité introuvable.');
        }

        $form = $this->createForm(NewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'L’actualité a été modifiée.');

            return $this->redirectToRoute('app_admin_news');
        }

        return $this->render('admin/news/new.html.twig', [
            'form' => $form->createView(),
            'mode' => 'edit',
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_news_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        NewsRepository $newsRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $news = $newsRepository->find($id);

        if (!$news) {
            throw $this->createNotFoundException('Actualité introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_news_' . $news->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $entityManager->remove($news);
        $entityManager->flush();

        $this->addFlash('success', 'L’actualité a été supprimée.');

        return $this->redirectToRoute('app_admin_news');
    }
}
