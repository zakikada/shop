<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OrderController extends AbstractController
{
    #[Route('/commandes', name: 'app_orders')]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, OrderRepository $orderRepository): Response
    {
        $status = $request->query->get('status');

        $criteria = ['user' => $this->getUser()];
        if ($status && in_array($status, ['PENDING', 'CONFIRMED', 'CANCELLED'], true)) {
            $criteria['status'] = $status;
        }

        $orders = $orderRepository->findBy($criteria, ['createdAt' => 'DESC']);

        return $this->render('order/index.html.twig', [
            'orders' => $orders,
            'currentStatus' => $status,
        ]);
    }

    #[Route('/commandes/{id}', name: 'app_order_show')]
    #[IsGranted('ROLE_USER')]
    public function show(Order $order): Response
    {
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('order/show.html.twig', [
            'order' => $order,
        ]);
    }
}