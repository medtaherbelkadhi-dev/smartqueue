<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class AdminCategorieController extends AbstractController
{
    #[Route('', name: 'app_admin_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été créée.');

            return $this->redirectToRoute('app_admin_categorie_index');
        }

        return $this->render('admin/categorie/form.html.twig', [
            'form' => $form,
            'titre' => 'Nouvelle catégorie',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_categorie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Categorie $categorie, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été modifiée.');

            return $this->redirectToRoute('app_admin_categorie_index');
        }

        return $this->render('admin/categorie/form.html.twig', [
            'form' => $form,
            'titre' => 'Modifier la catégorie',
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Categorie $categorie, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Protection CSRF : le jeton est vérifié avant toute suppression
        if ($this->isCsrfTokenValid('delete' . $categorie->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été supprimée.');
        } else {
            $this->addFlash('danger', 'Action non autorisée (jeton de sécurité invalide).');
        }

        return $this->redirectToRoute('app_admin_categorie_index');
    }
}