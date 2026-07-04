<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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
        $order->setStatus(Order::STATUS_CONFIRMED);
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' confirmée.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/preparer', name: 'admin_order_prepare', methods: ['POST'])]
    public function prepare(Order $order, EntityManagerInterface $em): Response
    {
        $order->setStatus(Order::STATUS_PREPARING);
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' en préparation.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/expedier', name: 'admin_order_ship', methods: ['POST'])]
    public function ship(Order $order, Request $request, EntityManagerInterface $em): Response
    {
        $order->setStatus(Order::STATUS_SHIPPED);
        $order->setCarrier($request->request->get('carrier'));
        $order->setTrackingNumber($request->request->get('trackingNumber'));
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' expédiée.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/livrer', name: 'admin_order_deliver', methods: ['POST'])]
    public function deliver(Order $order, EntityManagerInterface $em): Response
    {
        $order->setStatus(Order::STATUS_DELIVERED);

        // Si paiement à la livraison, on considère le paiement effectué à ce moment
        if ($order->getPaymentMethod() === 'COD') {
            $order->setPaymentStatus(Order::PAYMENT_PAID);
        }

        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' marquée comme livrée.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/annuler', name: 'admin_order_cancel', methods: ['POST'])]
    public function cancel(Order $order, EntityManagerInterface $em): Response
    {
        // Restaurer le stock des produits annulés
        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            $product->setStock($product->getStock() + $item->getQuantity());
        }

        $order->setStatus(Order::STATUS_CANCELLED);
        $em->flush();

        $this->addFlash('success', 'Commande #' . $order->getId() . ' annulée, stock restauré.');
        return $this->redirectToRoute('admin_orders');
    }

    #[Route('/{id}/marquer-paye', name: 'admin_order_mark_paid', methods: ['POST'])]
    public function markPaid(Order $order, EntityManagerInterface $em): Response
    {
        $order->setPaymentStatus(Order::PAYMENT_PAID);
        $em->flush();

        $this->addFlash('success', 'Paiement de la commande #' . $order->getId() . ' confirmé.');
        return $this->redirectToRoute('admin_orders');
    }
}