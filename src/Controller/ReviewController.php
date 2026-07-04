<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReviewController extends AbstractController
{
    #[Route('/produit/{id}/avis', name: 'app_review_add', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function add(
        Product $product,
        Request $request,
        EntityManagerInterface $em,
        OrderRepository $orderRepository,
        ReviewRepository $reviewRepository
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // Vérifie que le client a bien commandé ce produit (au moins une commande CONFIRMED, PREPARING, SHIPPED ou DELIVERED)
        $hasPurchased = false;
        $orders = $orderRepository->findBy(['user' => $user]);
        foreach ($orders as $order) {
            if (in_array($order->getStatus(), ['CONFIRMED', 'PREPARING', 'SHIPPED', 'DELIVERED'], true)) {
                foreach ($order->getItems() as $item) {
                    if ($item->getProduct() === $product) {
                        $hasPurchased = true;
                        break 2;
                    }
                }
            }
        }

        if (!$hasPurchased) {
            $this->addFlash('error', 'Vous devez avoir acheté ce produit pour laisser un avis.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        // Vérifie qu'il n'a pas déjà laissé un avis sur ce produit
        $existing = $reviewRepository->findOneBy(['product' => $product, 'user' => $user]);
        if ($existing) {
            $this->addFlash('error', 'Vous avez déjà laissé un avis sur ce produit.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $rating = (int) $request->request->get('rating', 0);
        $comment = trim((string) $request->request->get('comment', ''));

        if ($rating < 1 || $rating > 5) {
            $this->addFlash('error', 'Merci de choisir une note entre 1 et 5.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $review = new Review();
        $review->setProduct($product);
        $review->setUser($user);
        $review->setRating($rating);
        $review->setComment($comment ?: null);
        $review->setCreatedAt(new \DateTimeImmutable());

        $em->persist($review);
        $em->flush();

        $this->addFlash('success', 'Merci pour votre avis !');

        return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
    }
}