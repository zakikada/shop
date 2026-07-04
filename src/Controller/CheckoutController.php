<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CheckoutController extends AbstractController
{
    #[Route('/commander', name: 'app_checkout', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function form(RequestStack $requestStack, ProductRepository $productRepository): Response
    {
        $session = $requestStack->getSession();
        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('error', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart');
        }

        $items = [];
        $subtotal = 0;
        foreach ($cart as $productId => $quantity) {
            $product = $productRepository->find($productId);
            if (!$product) {
                continue;
            }
            $lineTotal = $product->getPrice() * $quantity;
            $subtotal += $lineTotal;
            $items[] = ['product' => $product, 'quantity' => $quantity, 'lineTotal' => $lineTotal];
        }

        $shippingCost = 19.99;

        return $this->render('checkout/index.html.twig', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingCost' => $shippingCost,
            'total' => $subtotal + $shippingCost,
        ]);
    }

    #[Route('/commander', name: 'app_checkout_submit', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function submit(
        Request $request,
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

        $fullName = trim((string) $request->request->get('fullName'));
        $phone = trim((string) $request->request->get('phone'));
        $address = trim((string) $request->request->get('address'));
        $city = trim((string) $request->request->get('city'));
        $paymentMethod = $request->request->get('paymentMethod', 'COD');

        if (!$fullName || !$phone || !$address || !$city) {
            $this->addFlash('error', 'Merci de remplir toutes les informations de livraison.');
            return $this->redirectToRoute('app_checkout');
        }

        $shippingCost = 19.99;
        $subtotal = 0;

        $order = new Order();
        $order->setUser($this->getUser());
        $order->setStatus(Order::STATUS_PENDING);
        $order->setPaymentStatus(Order::PAYMENT_UNPAID);
        $order->setCreatedAt(new \DateTimeImmutable());
        $order->setFullName($fullName);
        $order->setPhone($phone);
        $order->setAddress($address);
        $order->setCity($city);
        $order->setPaymentMethod($paymentMethod);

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