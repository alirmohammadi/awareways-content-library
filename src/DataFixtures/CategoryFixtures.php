<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Class CategoryFixtures
 *
 * This data seeder populates the database with sample Category entities.
 */
class CategoryFixtures extends Fixture
{
    /**
     * Loads the fixture data into the database.
     *
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        // Sample data for categories.
        $categoriesData = [
            [
                'name' => 'General Knowledge',
                'description' => 'A wide range of topics covering history, science, and more.'
            ],
            [
                'name' => 'Science & Nature',
                'description' => 'Questions related to biology, physics, chemistry, and the natural world.'
            ],
            [
                'name' => 'History',
                'description' => 'Learn about historical events, figures, and timelines from around the world.'
            ],
            [
                'name' => 'Art & Literature',
                'description' => 'Explore topics on classic and modern art, books, and authors.'
            ],
            [
                'name' => 'Entertainment',
                'description' => 'Questions about movies, music, video games, and pop culture.'
            ],
        ];

        // Loop through the sample data and create a new Category object for each entry.
        foreach ($categoriesData as $data) {
            $category = new Category();
            $category->setName($data['name']);
            $category->setDescription($data['description']);

            // Persist the object to be saved to the database.
            $manager->persist($category);
        }

        // Flush all persisted objects to the database.
        $manager->flush();
    }
}
