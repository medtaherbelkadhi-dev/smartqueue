<?php

namespace App\Controller;

use App\Repository\TicketRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(TicketRepository $ticketRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $tickets = $ticketRepository->findBy(
            ['client' => $this->getUser()],
            ['dateCreation' => 'DESC']
        );

        $ticketsWithPosition = [];

        foreach ($tickets as $ticket) {
            $ticketsAhead = 0;

            if ($ticket->getStatus() === 'En attente') {
                $waitingTickets = $ticketRepository->findBy(
                    [
                        'service' => $ticket->getService(),
                        'status' => 'En attente',
                    ],
                    [
                        'dateCreation' => 'ASC',
                    ]
                );

                foreach ($waitingTickets as $waitingTicket) {
                    if ($waitingTicket->getDateCreation() < $ticket->getDateCreation()) {
                        $ticketsAhead++;
                    }
                }
            }

            $ticketsWithPosition[] = [
                'ticket' => $ticket,
                'ticketsAhead' => $ticketsAhead,
            ];
        }

        return $this->render('dashboard/index.html.twig', [
            'tickets' => $ticketsWithPosition,
        ]);
    }
}