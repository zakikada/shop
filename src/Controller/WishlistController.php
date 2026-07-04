<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class WishlistController extends AbstractController
{
    #[Route('/favoris', name: 'app_wishlist')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('wishlist/index.html.twig', [
            'products' => $user->getWishlist(),
        ]);
    }

    #[Route('/favoris/toggle/{id}', name: 'app_wishlist_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(Product $product, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->hasInWishlist($product)) {
            $user->removeFromWishlist($product);
        } else {
            $user->addToWishlist($product);
        }

        $em->flush();

        return $this->redirectToRoute('app_home');
    }
}