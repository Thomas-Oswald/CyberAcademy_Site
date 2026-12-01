<?php

namespace App\Controller\Admin;

use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/comments')]
#[IsGranted('ROLE_ADMIN')]
final class AdminCommentController extends AbstractController
{
    #[Route('', name: 'app_admin_comments', methods: ['GET'])]
    public function index(
        CommentRepository $commentRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        $comments = $paginator->paginate(
            $commentRepository->findForAdminPagination(),
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('admin/comments/index.html.twig', [
            'comments' => $comments,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'app_admin_comments_toggle_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $comment = $commentRepository->find($id);

        if (!$comment) {
            throw $this->createNotFoundException('Commentaire introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_comment_' . $comment->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $willBeDisabled = !$comment->isDisabled();

        $comment->setIsDisabled($willBeDisabled);

        if ($willBeDisabled) {
            $comment->setReformulatedAt(null);
        }

        $entityManager->flush();

        $this->addFlash(
            'success',
            $comment->isDisabled()
                ? 'Le commentaire a été masqué.'
                : 'Le commentaire a été réactivé.'
        );

        return $this->redirectToRoute('app_admin_comments');
    }
}
