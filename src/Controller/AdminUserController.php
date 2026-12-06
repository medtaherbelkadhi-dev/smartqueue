<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/utilisateurs')]
#[IsGranted('ROLE_ADMIN')]
class AdminUserController extends AbstractController
{
    // Rôles autorisés : toute autre valeur est refusée
    private const ROLES = [
        'client' => [],
        'agent'  => ['ROLE_AGENT'],
        'admin'  => ['ROLE_ADMIN'],
    ];

    #[Route('', name: 'app_admin_user_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $userRepository, TicketRepository $ticketRepository): Response
    {
        $recherche = trim($request->query->getString('q'));

        // Requête préparée : la saisie n'est jamais collée dans le SQL (protection injection SQL)
        $qb = $userRepository->createQueryBuilder('u')->orderBy('u.email', 'ASC');

        if ($recherche !== '') {
            $qb->andWhere('u.email LIKE :q')->setParameter('q', '%' . $recherche . '%');
        }

        $users = $qb->getQuery()->getResult();

        $nbTickets = [];
        foreach ($users as $user) {
            $nbTickets[$user->getId()] = $ticketRepository->count(['client' => $user]);
        }

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
            'nbTickets' => $nbTickets,
            'recherche' => $recherche,
        ]);
    }

    #[Route('/{id}/role', name: 'app_admin_user_role', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeRole(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('role' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_admin_user_index');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('danger', 'Vous ne pouvez pas modifier votre propre rôle.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        $role = $request->getPayload()->getString('role');

        if (!array_key_exists($role, self::ROLES)) {
            $this->addFlash('danger', 'Rôle invalide.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        $user->setRoles(self::ROLES[$role]);
        $entityManager->flush();

        $this->addFlash('success', 'Le rôle de ' . $user->getUserIdentifier() . ' a été mis à jour. Il prendra effet à sa prochaine connexion.');

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/{id}/delete', name: 'app_admin_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        TicketRepository $ticketRepository,
        NotificationRepository $notificationRepository
    ): Response {
        if (!$this->isCsrfTokenValid('delete' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_admin_user_index');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        if ($ticketRepository->count(['client' => $user]) > 0) {
            $this->addFlash('danger', 'Cet utilisateur possède des tickets : il ne peut pas être supprimé.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        // Ses notifications sont supprimées avec lui
        foreach ($notificationRepository->findBy(['user' => $user]) as $notification) {
            $entityManager->remove($notification);
        }

        $email = $user->getUserIdentifier();
        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('success', 'Le compte ' . $email . ' a été supprimé.');

        return $this->redirectToRoute('app_admin_user_index');
    }
}