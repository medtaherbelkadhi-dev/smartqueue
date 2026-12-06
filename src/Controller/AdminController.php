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

        return $this->render('admin/index.html.twig', [
            'totalUsers'    => $userRepository->count([]),
            'totalServices' => $serviceRepository->count([]),
            'totalTickets'  => $ticketRepository->count([]),
            'enAttente'     => $ticketRepository->count(['status' => 'En attente']),
            'enCours'       => $ticketRepository->count(['status' => 'En cours']),
            'termines'      => $ticketRepository->count(['status' => 'Terminé']),
            'derniersTickets' => $ticketRepository->findBy([], ['id' => 'DESC'], 8),
        ]);
    }
}