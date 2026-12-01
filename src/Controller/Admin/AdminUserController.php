<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use App\Form\UserCreateType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    #[Route('/admin/users', name: 'app_admin_users', methods: ['GET'])]
    public function index(
        UserRepository $userRepository,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        $users = $paginator->paginate(
            $userRepository->findForAdminPagination(),
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('admin/users/index.html.twig', [
            'users' => $users,
        ]);
    }


    #[Route('/admin/users/new', name: 'app_admin_users_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $manager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();
        $form = $this->createForm(UserCreateType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $user->setRoles(['ROLE_USER']);
            $user->setIsDisabled(false);
            $user->setCreatedAt(new \DateTimeImmutable());
            $user->setUpdatedAt(new \DateTimeImmutable());
            $user->setImageName('default.webp');

            $manager->persist($user);
            $manager->flush();

            $this->addFlash('success', 'Le compte utilisateur a bien été créé.');

            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/users/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }


    #[Route('/admin/users/{id}/promote', name: 'app_admin_users_promote', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function promote(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'promote_user_' . $user->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $roles = $user->getRoles();

        if (
            in_array('ROLE_ADMIN', $roles, true) ||
            in_array('ROLE_SUPER_ADMIN', $roles, true)
        ) {
            $this->addFlash('warning', 'Cet utilisateur possède déjà des droits administrateur.');

            return $this->redirectToRoute('app_admin_users');
        }

        $roles[] = 'ROLE_ADMIN';

        $user->setRoles(array_unique($roles));
        $user->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash('success', 'L’utilisateur a été promu administrateur.');

        return $this->redirectToRoute('app_admin_users');
    }


    #[Route('/admin/users/{id}/demote', name: 'app_admin_users_demote', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function demote(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'demote_user_' . $user->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $roles = $user->getRoles();

        // Un Super Admin ne peut jamais être rétrogradé ici.
        if (in_array('ROLE_SUPER_ADMIN', $roles, true)) {
            throw $this->createAccessDeniedException('Ce compte est protégé.');
        }

        if (!in_array('ROLE_ADMIN', $roles, true)) {
            $this->addFlash('warning', 'Cet utilisateur n’est pas administrateur.');

            return $this->redirectToRoute('app_admin_users');
        }

        // Retirer uniquement ROLE_ADMIN, sans supprimer les autres rôles.
        $roles = array_values(array_diff($roles, ['ROLE_ADMIN']));

        $user->setRoles($roles);
        $user->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash('success', 'L’utilisateur a été rétrogradé en membre.');

        return $this->redirectToRoute('app_admin_users');
    }


    #[Route('/admin/users/{id}/toggle-status', name: 'app_admin_users_toggle_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_user_' . $user->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Interdire la modification du statut de son propre compte.
        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $currentUser->getId() === $user->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas modifier votre propre statut.');
        }

        $roles = $user->getRoles();

        // Un Super Admin ne peut jamais être désactivé depuis cette interface.
        if (in_array('ROLE_SUPER_ADMIN', $roles, true)) {
            throw $this->createAccessDeniedException('Ce compte est protégé.');
        }

        // Seul un Super Admin peut modifier le statut d'un administrateur.
        if (in_array('ROLE_ADMIN', $roles, true) && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            throw $this->createAccessDeniedException('Permissions insuffisantes.');
        }

        $user->setIsDisabled(!$user->isDisabled());
        $user->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $message = $user->isDisabled()
            ? 'Le compte utilisateur a été désactivé.'
            : 'Le compte utilisateur a été réactivé.';

        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_admin_users');
    }
}
