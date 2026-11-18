<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\Service;
use App\Entity\Ticket;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ServiceController extends AbstractController
{
    #[Route('/services', name: 'app_services')]
    public function index(ServiceRepository $serviceRepository): Response
    {
        $services = $serviceRepository->findAll();

        return $this->render('service/index.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/ticket/create/{id}', name: 'app_ticket_create', methods: ['GET'])]
   
public function createTicket(
    Service $service,
    EntityManagerInterface $entityManager
): Response {
    $this->denyAccessUnlessGranted('ROLE_USER');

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