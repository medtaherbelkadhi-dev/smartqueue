<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\Service;
use App\Entity\Ticket;
use App\Repository\CategorieRepository;
use App\Repository\ServiceRepository;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ServiceController extends AbstractController
{
    #[Route('/services', name: 'app_services', methods: ['GET'])]
    public function index(
        Request $request,
        ServiceRepository $serviceRepository,
        CategorieRepository $categorieRepository
    ): Response {
        $motCle = trim($request->query->getString('q'));

        // Une catégorie vide ou invalide = pas de filtre
        $categorie = $request->query->getString('categorie');
        $categorieId = ctype_digit($categorie) ? (int) $categorie : null;

        return $this->render('service/index.html.twig', [
            'services' => $serviceRepository->search($motCle, $categorieId),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'motCle' => $motCle,
            'categorieActive' => $categorieId,
        ]);
    }

    #[Route('/ticket/create/{id}', name: 'app_ticket_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function createTicket(
        Service $service,
        Request $request,
        EntityManagerInterface $entityManager,
        TicketRepository $ticketRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        // Protection CSRF
        if (!$this->isCsrfTokenValid('ticket' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_services');
        }

        // Un seul ticket actif par client et par service
        $ticketsActifs = $ticketRepository->count([
            'client' => $this->getUser(),
            'service' => $service,
            'status' => ['En attente', 'En cours'],
        ]);

        if ($ticketsActifs > 0) {
            $this->addFlash('warning', 'Vous avez déjà un ticket actif pour ce service.');

            return $this->redirectToRoute('app_services');
        }

        $ticket = new Ticket();
        $ticket->setNumero('TEMP');
        $ticket->setStatus('En attente');
        $ticket->setDateCreation(new \DateTime());
        $ticket->setService($service);
        $ticket->setClient($this->getUser());

        $entityManager->persist($ticket);
        $entityManager->flush();

        $ticket->setNumero(
            'A' . str_pad((string) $ticket->getId(), 3, '0', STR_PAD_LEFT)
        );

        $entityManager->flush();

        $notification = new Notification();
        $notification->setMessage(
            'Votre ticket ' . $ticket->getNumero()
            . ' a été créé avec succès pour le service '
            . $service->getNom() . '.'
        );
        $notification->setType('Ticket créé');
        $notification->setIsRead(false);
        $notification->setDateCreation(new \DateTimeImmutable());
        $notification->setUser($this->getUser());

        $entityManager->persist($notification);
        $entityManager->flush();

        return $this->redirectToRoute('app_ticket_show', [
            'id' => $ticket->getId(),
        ]);
    }
}