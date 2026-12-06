<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\Service;
use App\Entity\Ticket;
use App\Entity\User;
use App\Repository\ServiceRepository;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_AGENT')]
class AgentController extends AbstractController
{
    #[Route('/agent', name: 'app_agent', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository, TicketRepository $ticketRepository): Response
    {
        return $this->render('agent/index.html.twig', [
            'services' => $serviceRepository->findBy([], ['nom' => 'ASC']),
            'selectedService' => null,
            'currentTicket' => null,
            'tickets' => [],
            'traitesAujourdhui' => $this->countTraitesAujourdhui($ticketRepository),
        ]);
    }

    #[Route('/agent/service/{id}', name: 'app_agent_service', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function service(
        Service $service,
        ServiceRepository $serviceRepository,
        TicketRepository $ticketRepository
    ): Response {
        $currentTicket = $ticketRepository->findOneBy([
            'service' => $service,
            'status' => 'En cours',
        ]);

        $tickets = $ticketRepository->findBy(
            ['service' => $service, 'status' => 'En attente'],
            ['dateCreation' => 'ASC']
        );

        return $this->render('agent/index.html.twig', [
            'services' => $serviceRepository->findBy([], ['nom' => 'ASC']),
            'selectedService' => $service,
            'currentTicket' => $currentTicket,
            'tickets' => $tickets,
            'traitesAujourdhui' => $this->countTraitesAujourdhui($ticketRepository),
        ]);
    }

    #[Route('/agent/call/{id}', name: 'app_agent_call', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function call(
        Ticket $ticket,
        Request $request,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $service = $ticket->getService();

        // Protection CSRF
        if (!$this->isCsrfTokenValid('call' . $ticket->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
        }

        // Seul un ticket "En attente" peut être appelé
        if ($ticket->getStatus() !== 'En attente') {
            $this->addFlash('warning', 'Ce ticket ne peut plus être appelé.');

            return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
        }

        // Un seul ticket en cours à la fois par service
        $currentTicket = $ticketRepository->findOneBy([
            'service' => $service,
            'status' => 'En cours',
        ]);

        if ($currentTicket !== null) {
            $this->addFlash('warning', 'Terminez d\'abord le ticket en cours ' . $currentTicket->getNumero() . '.');

            return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
        }

        $ticket->setStatus('En cours');
        $ticket->setAgent($this->getAgent());
        $ticket->setDateAppel(new \DateTimeImmutable());

        $this->notifyClient(
            $entityManager,
            $ticket,
            'Votre ticket ' . $ticket->getNumero() . ' est appelé. Présentez-vous au guichet du service '
                . $service->getNom() . '.',
            'Ticket appelé'
        );

        $entityManager->flush();

        $this->addFlash('success', 'Le ticket ' . $ticket->getNumero() . ' a été appelé.');

        return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
    }

    #[Route('/agent/finish/{id}', name: 'app_agent_finish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function finish(
        Ticket $ticket,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $service = $ticket->getService();

        // Protection CSRF
        if (!$this->isCsrfTokenValid('finish' . $ticket->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
        }

        // Seul un ticket "En cours" peut être terminé
        if ($ticket->getStatus() !== 'En cours') {
            $this->addFlash('warning', 'Ce ticket n\'est pas en cours de traitement.');

            return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
        }

        $ticket->setStatus('Terminé');
        $ticket->setDateFin(new \DateTimeImmutable());

        // Si le ticket a été appelé avant cette mise à jour, l'agent qui le termine est enregistré
        if ($ticket->getAgent() === null) {
            $ticket->setAgent($this->getAgent());
        }

        $this->notifyClient(
            $entityManager,
            $ticket,
            'Votre ticket ' . $ticket->getNumero() . ' est terminé. Merci d\'avoir utilisé SmartQueue.',
            'Ticket terminé'
        );

        $entityManager->flush();

        $this->addFlash('success', 'Le ticket ' . $ticket->getNumero() . ' a été terminé.');

        return $this->redirectToRoute('app_agent_service', ['id' => $service->getId()]);
    }

    private function getAgent(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }

    private function countTraitesAujourdhui(TicketRepository $ticketRepository): int
    {
        $agent = $this->getAgent();

        if ($agent === null) {
            return 0;
        }

        return $ticketRepository->countTraitesDepuis($agent, new \DateTimeImmutable('today'));
    }

    /**
     * Crée une notification pour le client propriétaire du ticket.
     */
    private function notifyClient(EntityManagerInterface $entityManager, Ticket $ticket, string $message, string $type): void
    {
        $client = $ticket->getClient();

        if ($client === null) {
            return;
        }

        $notification = new Notification();
        $notification->setMessage($message);
        $notification->setType($type);
        $notification->setIsRead(false);
        $notification->setDateCreation(new \DateTimeImmutable());
        $notification->setUser($client);

        $entityManager->persist($notification);
    }
}