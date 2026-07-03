<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('', name: 'admin_orders')]
    public function index(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/orders/index.html.twig', [
            'orders' => $orderRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/confirmer', name: 'admin_order_confirm', methods: ['POST'])]
    public function confirm(Order $order, EntityManagerInterface $em): Response
    {
        $order->setStatus('CONFIRMED');
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' confirmée.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/annuler', name: 'admin_order_cancel', methods: ['POST'])]
    public function cancel(Order $order, EntityManagerInterface $em): Response
    {
        $order->setStatus('CANCELLED');
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' annulée.');
        return $this->redirectToRoute('admin_orders');
    }
}