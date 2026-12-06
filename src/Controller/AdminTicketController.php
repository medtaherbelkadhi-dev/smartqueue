<?php

namespace App\Controller;

use App\Entity\Ticket;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/tickets')]
#[IsGranted('ROLE_ADMIN')]
class AdminTicketController extends AbstractController
{
    // Seuls ces statuts sont acceptés : toute autre valeur est refusée
    private const STATUTS = ['En attente', 'En cours', 'Terminé'];

    #[Route('', name: 'app_admin_ticket_index', methods: ['GET'])]
    public function index(Request $request, TicketRepository $ticketRepository): Response
    {
        $statut = $request->query->getString('statut');

        if (!in_array($statut, self::STATUTS, true)) {
            $statut = '';
        }

        $criteria = $statut !== '' ? ['status' => $statut] : [];

        return $this->render('admin/ticket/index.html.twig', [
            'tickets' => $ticketRepository->findBy($criteria, ['id' => 'DESC']),
            'statuts' => self::STATUTS,
            'statutActif' => $statut,
        ]);
    }

    #[Route('/{id}/status', name: 'app_admin_ticket_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatus(Ticket $ticket, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('status' . $ticket->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_admin_ticket_index');
        }

        $nouveauStatut = $request->getPayload()->getString('status');

        if (!in_array($nouveauStatut, self::STATUTS, true)) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToRoute('app_admin_ticket_index');
        }

        $ticket->setStatus($nouveauStatut);
        $entityManager->flush();

        $this->addFlash('success', 'Le statut du ticket ' . $ticket->getNumero() . ' a été mis à jour.');

        return $this->redirectToRoute('app_admin_ticket_index');
    }

    #[Route('/{id}/delete', name: 'app_admin_ticket_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Ticket $ticket, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $ticket->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_admin_ticket_index');
        }

        $numero = $ticket->getNumero();
        $entityManager->remove($ticket);
        $entityManager->flush();

        $this->addFlash('success', 'Le ticket ' . $numero . ' a été supprimé.');

        return $this->redirectToRoute('app_admin_ticket_index');
    }
}