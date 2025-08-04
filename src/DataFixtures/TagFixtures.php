<?php

namespace App\DataFixtures;

use App\Entity\Tag;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Class TagFixtures
 *
 * This data seeder populates the database with a set of sample Tag entities.
 */
class TagFixtures extends Fixture
{
    /**
     * Loads the fixture data into the database.
     *
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $tags = [
            'Programming', 'History', 'Science', 'Art', 'Geography',
            'Technology', 'Math', 'Literature', 'Music', 'Sports'
        ];

        foreach ($tags as $tagName) {
            $tag = new Tag();
            $tag->setName($tagName);
            $manager->persist($tag);
            // We set a reference so other fixtures can easily access this tag.
            $this->addReference('tag_' . $tagName, $tag);
        }

        $manager->flush();
    }
}
