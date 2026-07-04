<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\ReviewRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    #[Route('/produit/{id}', name: 'app_product_show')]
    public function show(
        Product $product,
        ProductRepository $productRepository,
        ReviewRepository $reviewRepository,
        OrderRepository $orderRepository
    ): Response {
        $similarProducts = $productRepository->createQueryBuilder('p')
            ->where('p.category = :category')
            ->andWhere('p.id != :currentId')
            ->setParameter('category', $product->getCategory())
            ->setParameter('currentId', $product->getId())
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();

        $reviews = $reviewRepository->findBy(['product' => $product], ['createdAt' => 'DESC']);

        $averageRating = 0;
        if (count($reviews) > 0) {
            $sum = 0;
            foreach ($reviews as $review) {
                $sum += $review->getRating();
            }
            $averageRating = round($sum / count($reviews), 1);
        }

        $canReview = false;
        $alreadyReviewed = false;

        /** @var User|null $user */
        $user = $this->getUser();

        if ($user) {
            $alreadyReviewed = $reviewRepository->findOneBy(['product' => $product, 'user' => $user]) !== null;

            if (!$alreadyReviewed) {
                $orders = $orderRepository->findBy(['user' => $user]);
                foreach ($orders as $order) {
                    if (in_array($order->getStatus(), ['CONFIRMED', 'PREPARING', 'SHIPPED', 'DELIVERED'], true)) {
                        foreach ($order->getItems() as $item) {
                            if ($item->getProduct() === $product) {
                                $canReview = true;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'similarProducts' => $similarProducts,
            'reviews' => $reviews,
            'averageRating' => $averageRating,
            'canReview' => $canReview,
            'alreadyReviewed' => $alreadyReviewed,
        ]);
    }
}