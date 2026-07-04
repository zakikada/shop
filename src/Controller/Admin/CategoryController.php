<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractController
{
    #[Route('', name: 'admin_categories')]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/categories/index.html.twig', [
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name'));
            $icon = trim((string) $request->request->get('icon'));

            if ($name) {
                $category = new Category();
                $category->setName($name);
                $category->setIcon($icon ?: 'tag');

                $em->persist($category);
                $em->flush();

                $this->addFlash('success', 'Catégorie "' . $name . '" créée.');
                return $this->redirectToRoute('admin_categories');
            }

            $this->addFlash('error', 'Le nom de la catégorie est obligatoire.');
        }

        return $this->render('admin/categories/form.html.twig', ['editMode' => false]);
    }

    #[Route('/{id}/modifier', name: 'admin_category_edit', methods: ['GET', 'POST'])]
    public function edit(Category $category, Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name'));
            $icon = trim((string) $request->request->get('icon'));

            if ($name) {
                $category->setName($name);
                $category->setIcon($icon ?: 'tag');
                $em->flush();

                $this->addFlash('success', 'Catégorie modifiée.');
                return $this->redirectToRoute('admin_categories');
            }

            $this->addFlash('error', 'Le nom de la catégorie est obligatoire.');
        }

        return $this->render('admin/categories/form.html.twig', [
            'editMode' => true,
            'category' => $category,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_category_delete', methods: ['POST'])]
    public function delete(Category $category, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $category->getId(), $request->request->get('_token'))) {
            if (count($category->getProducts()) > 0) {
                $this->addFlash('error', 'Impossible de supprimer : des produits utilisent encore cette catégorie.');
            } else {
                $em->remove($category);
                $em->flush();
                $this->addFlash('success', 'Catégorie supprimée.');
            }
        }

        return $this->redirectToRoute('admin_categories');
    }
}