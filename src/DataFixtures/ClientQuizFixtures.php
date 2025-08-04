<?php

namespace App\DataFixtures;

use App\Entity\Client;
use App\Entity\ClientQuiz;
use App\Entity\Quiz;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Faker\Factory;

/**
 * Class ClientQuizFixtures
 *
 * This data seeder populates the database with sample ClientQuiz entities.
 * It depends on ClientFixtures and QuizFixtures to ensure that clients and
 * quizzes exist before creating assignments for them.
 */
class ClientQuizFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * Returns the fixture classes that this fixture depends on.
     *
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            ClientFixtures::class,
            QuizFixtures::class,
        ];
    }

    /**
     * Loads the fixture data into the database.
     *
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();

        // Fetch all clients and quizzes from the database.
        $clients = $manager->getRepository(Client::class)->findAll();
        $quizzes = $manager->getRepository(Quiz::class)->findAll();

        if (empty($clients) || empty($quizzes)) {
            // This is a safety check. If dependencies are loaded correctly, this won't be empty.
            return;
        }

        // Create 20 sample client quiz assignments.
        for ($i = 0; $i < 20; $i++) {
            $clientQuiz = new ClientQuiz();
            $client = $faker->randomElement($clients);
            $quiz = $faker->randomElement($quizzes);

            $clientQuiz->setClient($client);
            $clientQuiz->setQuiz($quiz);

            // Assign a random status to each client quiz to simulate different states.
            $status = $faker->randomElement([
                ClientQuiz::STATUS_ASSIGNED,
                ClientQuiz::STATUS_STARTED,
                ClientQuiz::STATUS_COMPLETED,
                ClientQuiz::STATUS_EXPIRED
            ]);
            $clientQuiz->setStatus($status);

            // Set different dates and scores based on the status.
            switch ($status) {
                case ClientQuiz::STATUS_ASSIGNED:
                    // Assigned quizzes have a future deadline.
                    $clientQuiz->setDeadline(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('+1 week', '+1 day')));
                    break;
                case ClientQuiz::STATUS_STARTED:
                    // Started quizzes have a past start date and a future deadline.
                    $clientQuiz->setStartedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('-3 days', '+0 days')));
                    $clientQuiz->setDeadline(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('+1 week', '+1 day')));
                    break;
                case ClientQuiz::STATUS_COMPLETED:
                    // Completed quizzes have a start and completion date, as well as a score and mock answers.
                    $clientQuiz->setStartedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('-5 days', '-4 days')));
                    $clientQuiz->setCompletedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('-3 days', '-2 days')));
                    $clientQuiz->setScore($faker->numberBetween(0, 100));
                    $clientQuiz->setAnswers([]); // Placeholder for mock answers
                    break;
                case ClientQuiz::STATUS_EXPIRED:
                    // Expired quizzes have a deadline in the past.
                    $clientQuiz->setDeadline(\DateTimeImmutable::createFromMutable($faker->dateTimeInInterval('-1 day', '-1 week')));
                    break;
            }

            $manager->persist($clientQuiz);
        }

        $manager->flush();
    }
}
