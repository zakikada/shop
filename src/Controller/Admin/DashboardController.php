<?php

namespace App\Controller\Admin;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(ProductRepository $productRepository, OrderRepository $orderRepository): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'productCount' => count($productRepository->findAll()),
            'orderCount' => count($orderRepository->findAll()),
        ]);
    }
}