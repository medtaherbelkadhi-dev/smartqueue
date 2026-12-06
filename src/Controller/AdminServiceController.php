<?php

namespace App\Controller;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/services')]
#[IsGranted('ROLE_ADMIN')]
class AdminServiceController extends AbstractController
{
    #[Route('', name: 'app_admin_service_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'services' => $serviceRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $service = new Service();
        $form = $this->createForm(ServiceType::class, $service, ['image_required' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $file */
            $file = $form->get('imageFile')->getData();

            if ($file) {
                try {
                    $service->setImage($this->uploadImage($file, $slugger));
                } catch (FileException) {
                    $this->addFlash('danger', "Erreur lors de l'envoi de l'image.");

                    return $this->render('admin/service/form.html.twig', [
                        'form' => $form,
                        'titre' => 'Nouveau service',
                        'service' => $service,
                    ]);
                }
            }

            $entityManager->persist($service);
            $entityManager->flush();

            $this->addFlash('success', 'Le service a été créé.');

            return $this->redirectToRoute('app_admin_service_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form,
            'titre' => 'Nouveau service',
            'service' => $service,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_service_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Service $service, Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $file */
            $file = $form->get('imageFile')->getData();

            if ($file) {
                try {
                    $newName = $this->uploadImage($file, $slugger);
                    // L'ancienne image est supprimée seulement si le nouvel envoi a réussi
                    $this->removeImage($service->getImage());
                    $service->setImage($newName);
                } catch (FileException) {
                    $this->addFlash('danger', "Erreur lors de l'envoi de l'image.");

                    return $this->render('admin/service/form.html.twig', [
                        'form' => $form,
                        'titre' => 'Modifier le service',
                        'service' => $service,
                    ]);
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le service a été modifié.');

            return $this->redirectToRoute('app_admin_service_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le service',
            'service' => $service,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_service_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Service $service, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Protection CSRF
        if (!$this->isCsrfTokenValid('delete' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');

            return $this->redirectToRoute('app_admin_service_index');
        }

        // On ne supprime pas un service qui possède déjà des tickets
        if (count($service->getTickets()) > 0) {
            $this->addFlash('danger', 'Ce service possède des tickets : il ne peut pas être supprimé.');

            return $this->redirectToRoute('app_admin_service_index');
        }

        $this->removeImage($service->getImage());
        $entityManager->remove($service);
        $entityManager->flush();

        $this->addFlash('success', 'Le service a été supprimé.');

        return $this->redirectToRoute('app_admin_service_index');
    }

    /**
     * Enregistre l'image avec un nom généré (jamais le nom d'origine tel quel).
     */
    private function uploadImage(UploadedFile $file, SluggerInterface $slugger): string
    {
        $directory = $this->getUploadDirectory();

        if (!is_dir($directory)) {
            mkdir($directory, 0o775, true);
        }

        $baseName = $slugger->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))->lower();
        $newName = $baseName . '-' . uniqid() . '.' . $file->guessExtension();

        $file->move($directory, $newName);

        return $newName;
    }

    private function removeImage(?string $imageName): void
    {
        if ($imageName === null || $imageName === '') {
            return;
        }

        // basename() empêche toute sortie du dossier d'upload
        $path = $this->getUploadDirectory() . '/' . basename($imageName);

        if (is_file($path)) {
            unlink($path);
        }
    }

    private function getUploadDirectory(): string
    {
        return $this->getParameter('kernel.project_dir') . '/public/uploads/services';
    }
}