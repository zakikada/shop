<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CheckoutController extends AbstractController
{
    #[Route('/commander', name: 'app_checkout')]
    #[IsGranted('ROLE_USER')]
    public function checkout(
        RequestStack $requestStack,
        ProductRepository $productRepository,
        EntityManagerInterface $em
    ): Response {
        $session = $requestStack->getSession();
        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('error', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart');
        }

        $shippingCost = 19.99;
        $subtotal = 0;

        $order = new Order();
        $order->setUser($this->getUser());
        $order->setStatus('PENDING');
        $order->setCreatedAt(new \DateTimeImmutable());

        foreach ($cart as $productId => $quantity) {
            $product = $productRepository->find($productId);
            if (!$product || $product->getStock() < $quantity) {
                continue;
            }

            $subtotal += $product->getPrice() * $quantity;

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setQuantity($quantity);
            $orderItem->setUnitPrice($product->getPrice());
            $orderItem->setOrder($order);

            $product->setStock($product->getStock() - $quantity);

            $em->persist($orderItem);
        }

        $order->setSubtotal($subtotal);
        $order->setShippingCost($shippingCost);
        $order->setTotal($subtotal + $shippingCost);

        $em->persist($order);
        $em->flush();

        $session->remove('cart');

        $this->addFlash('success', 'Votre commande #' . $order->getId() . ' a été enregistrée !');

        return $this->redirectToRoute('app_orders');
    }
}