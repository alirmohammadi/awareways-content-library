<?php

namespace App\DataFixtures;

use App\Entity\Quiz;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

/**
 * Class QuizFixtures
 *
 * This data seeder populates the database with sample Quiz entities.
 */
class QuizFixtures extends Fixture
{
    /**
     * Loads the fixture data into the database.
     *
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();

        // Create 5 sample quizzes
        for ($i = 0; $i < 5; $i++) {
            $quiz = new Quiz();
            $quiz->setTitle($faker->unique()->sentence(3));
            $quiz->setDescription($faker->paragraph(2));
            $quiz->setVersion('1.0.0');
            $quiz->setIsPublished($faker->boolean(80));
            $quiz->setTimeLimit($faker->numberBetween(15, 60));
            $quiz->setPassingScore($faker->numberBetween(50, 80));

            $manager->persist($quiz);
            $this->addReference('quiz_' . $i, $quiz);
        }

        $manager->flush();
    }
}
