<?php

namespace App\Controller;

use App\Repository\ServiceRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(
        UserRepository $userRepository,
        ServiceRepository $serviceRepository,
        TicketRepository $ticketRepository
    ): Response {
        // Double protection, en plus de access_control dans security.yaml
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Temps moyens calculés sur les tickets appelés puis terminés
        $attentes = [];
        $traitements = [];

        foreach ($ticketRepository->findTraites() as $ticket) {
            $attentes[] = $ticket->getDateAppel()->getTimestamp() - $ticket->getDateCreation()->getTimestamp();
            $traitements[] = $ticket->getDateFin()->getTimestamp() - $ticket->getDateAppel()->getTimestamp();
        }

        return $this->render('admin/index.html.twig', [
            'totalUsers'    => $userRepository->count([]),
            'totalServices' => $serviceRepository->count([]),
            'totalTickets'  => $ticketRepository->count([]),
            'enAttente'     => $ticketRepository->count(['status' => 'En attente']),
            'enCours'       => $ticketRepository->count(['status' => 'En cours']),
            'termines'      => $ticketRepository->count(['status' => 'Terminé']),
            'moyenneAttente'    => $attentes ? round(array_sum($attentes) / count($attentes) / 60, 1) : null,
            'moyenneTraitement' => $traitements ? round(array_sum($traitements) / count($traitements) / 60, 1) : null,
            'derniersTickets' => $ticketRepository->findBy([], ['id' => 'DESC'], 8),
        ]);
    }
}