<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // ---- Utilisateur admin ----
        $admin = new User();
        $admin->setEmail('admin@shopaddiction.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        // ---- Utilisateur client ----
        $client = new User();
        $client->setEmail('client@shopaddiction.com');
        $client->setRoles(['ROLE_USER']);
        $client->setPassword($this->passwordHasher->hashPassword($client, 'client123'));
        $manager->persist($client);

        // ---- Catégories ----
        $categoriesData = [
            'Électronique' => 'phone',
            'Bijoux' => 'gem',
            'Homme' => 'user',
        ];

        $categories = [];
        foreach ($categoriesData as $name => $icon) {
            $category = new Category();
            $category->setName($name);
            $category->setIcon($icon);
            $manager->persist($category);
            $categories[$name] = $category;
        }

        // ---- Produits ----
        $productsData = [
            [
                'name' => 'Fjallraven - Foldsack No. 1 Backpack, Fits 15 Laptops',
                'description' => 'Your perfect pack for everyday use and walks in the forest. Stash your laptop (up to 15 inches) in the padded sleeve.',
                'price' => 109.95,
                'stock' => 0,
                'category' => 'Homme',
                'image' => 'backpack.jpg',
            ],
            [
                'name' => 'Mens Casual Premium Slim Fit T-Shirts',
                'description' => 'Slim-fitting style, contrast raglan long sleeve, three-button henley placket.',
                'price' => 22.30,
                'stock' => 0,
                'category' => 'Homme',
                'image' => 'tshirt.jpg',
            ],
            [
                'name' => 'Mens Cotton Jacket',
                'description' => 'Great outfit for spring/autumn/winter, suitable for many occasions.',
                'price' => 55.99,
                'stock' => 15,
                'category' => 'Homme',
                'image' => 'jacket.jpg',
            ],
        ];

        foreach ($productsData as $data) {
            $product = new Product();
            $product->setName($data['name']);
            $product->setDescription($data['description']);
            $product->setPrice($data['price']);
            $product->setStock($data['stock']);
            $product->setImage($data['image']);
            $product->setCategory($categories[$data['category']]);
            $manager->persist($product);
        }

        $manager->flush();
    }
}