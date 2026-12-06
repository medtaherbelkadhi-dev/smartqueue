<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notifications', methods: ['GET'])]
    public function index(NotificationRepository $repository): Response
    {
        $user = $this->getUser();

        return $this->render('notification/index.html.twig', [
            'notifications' => $repository->findBy(['user' => $user], ['dateCreation' => 'DESC']),
            'unreadCount' => $repository->count(['user' => $user, 'isRead' => false]),
            'readCount' => $repository->count(['user' => $user, 'isRead' => true]),
        ]);
    }

    #[Route('/notifications/{id}/read', name: 'app_notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markAsRead(Notification $notification, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Un utilisateur ne peut modifier que ses propres notifications
        if ($notification->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('read' . $notification->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_notifications');
        }

        $notification->setIsRead(true);
        $entityManager->flush();

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/notifications/read-all', name: 'app_notification_read_all', methods: ['POST'])]
    public function markAllAsRead(Request $request, NotificationRepository $repository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('read_all', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_notifications');
        }

        foreach ($repository->findBy(['user' => $this->getUser(), 'isRead' => false]) as $notification) {
            $notification->setIsRead(true);
        }

        $entityManager->flush();

        $this->addFlash('success', 'Toutes les notifications ont été marquées comme lues.');

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/notifications/{id}/delete', name: 'app_notification_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Notification $notification, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Un utilisateur ne peut supprimer que ses propres notifications
        if ($notification->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('delete' . $notification->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_notifications');
        }

        $entityManager->remove($notification);
        $entityManager->flush();

        $this->addFlash('success', 'La notification a été supprimée.');

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/notifications/delete-read', name: 'app_notification_delete_read', methods: ['POST'])]
    public function deleteRead(Request $request, NotificationRepository $repository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_read', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_notifications');
        }

        $lues = $repository->findBy(['user' => $this->getUser(), 'isRead' => true]);

        foreach ($lues as $notification) {
            $entityManager->remove($notification);
        }

        $entityManager->flush();

        $this->addFlash('success', count($lues) . ' notification(s) lue(s) supprimée(s).');

        return $this->redirectToRoute('app_notifications');
    }
}