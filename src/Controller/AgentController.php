<?php

namespace App\Controller;

use App\Entity\Service;
use App\Entity\Ticket;
use App\Repository\ServiceRepository;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AgentController extends AbstractController
{
    #[Route('/agent', name: 'app_agent')]
    public function index(ServiceRepository $serviceRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_AGENT');

        return $this->render('agent/index.html.twig', [
            'services' => $serviceRepository->findAll(),
            'selectedService' => null,
            'currentTicket' => null,
            'tickets' => [],
        ]);
    }

    #[Route('/agent/service/{id}', name: 'app_agent_service')]
    public function service(
        Service $service,
        ServiceRepository $serviceRepository,
        TicketRepository $ticketRepository
    ): Response {
       $this->denyAccessUnlessGranted('ROLE_AGENT');

        $currentTicket = $ticketRepository->findOneBy([
            'service' => $service,
            'status' => 'En cours',
        ]);

        $tickets = $ticketRepository->findBy(
            [
                'service' => $service,
                'status' => 'En attente',
            ],
            [
                'dateCreation' => 'ASC',
            ]
        );

        return $this->render('agent/index.html.twig', [
            'services' => $serviceRepository->findAll(),
            'selectedService' => $service,
            'currentTicket' => $currentTicket,
            'tickets' => $tickets,
        ]);
    }

    #[Route('/agent/call/{id}', name: 'app_agent_call')]
    public function call(
        Ticket $ticket,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_AGENT');

        $currentTicket = $ticketRepository->findOneBy([
            'service' => $ticket->getService(),
            'status' => 'En cours',
        ]);

        if ($currentTicket !== null) {
            return $this->redirectToRoute('app_agent_service', [
                'id' => $ticket->getService()->getId(),
            ]);
        }

        $ticket->setStatus('En cours');

        $entityManager->flush();

        return $this->redirectToRoute('app_agent_service', [
            'id' => $ticket->getService()->getId(),
        ]);
    }

    #[Route('/agent/finish/{id}', name: 'app_agent_finish')]
    public function finish(
        Ticket $ticket,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_AGENT');

        $ticket->setStatus('Terminé');

        $entityManager->flush();

        return $this->redirectToRoute('app_agent_service', [
            'id' => $ticket->getService()->getId(),
        ]);
    }
}