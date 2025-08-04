<?php

namespace App\DataFixtures;

use App\Entity\Question;
use App\Entity\Category;
use App\Entity\Tag;
use App\Entity\Quiz;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Faker\Factory;

/**
 * Class QuestionFixtures
 *
 * This data seeder populates the database with sample Question entities.
 * It depends on CategoryFixtures, TagFixtures, and QuizFixtures to ensure
 * all related data is available before creating questions.
 */
class QuestionFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * Returns the fixture classes that this fixture depends on.
     *
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            CategoryFixtures::class,
            TagFixtures::class,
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

        // Fetch all categories, tags, and quizzes from the database.
        $categoryRepository = $manager->getRepository(Category::class);
        $tagRepository = $manager->getRepository(Tag::class);
        $quizzes = $manager->getRepository(Quiz::class)->findAll();

        // Check if dependencies are loaded correctly.
        if (empty($quizzes) || empty($tagRepository->findAll())) {
            return;
        }

        // --- Create a few specific questions with various types ---
        $questionsData = [
            // Multiple Choice Question
            [
                'text' => 'Which of the following are programming languages?',
                'type' => Question::TYPE_MULTIPLE_CHOICE,
                'options' => ['Python', 'HTML', 'Java', 'CSS'],
                'correctAnswer' => [0, 2], // Python and Java
                'difficulty' => 2,
                'category_name' => 'Science & Nature', // Using name from your new fixture
                'tag_name' => 'Programming'
            ],
            // Single Choice Question
            [
                'text' => 'What is the capital of France?',
                'type' => Question::TYPE_SINGLE_CHOICE,
                'options' => ['Berlin', 'Madrid', 'Paris', 'Rome'],
                'correctAnswer' => [2], // Paris
                'difficulty' => 1,
                'category_name' => 'General Knowledge', // Using name from your new fixture
                'tag_name' => 'Geography'
            ],
            // True/False Question
            [
                'text' => 'The Earth is flat.',
                'type' => Question::TYPE_TRUE_FALSE,
                'options' => ['True', 'False'],
                'correctAnswer' => [1], // False
                'difficulty' => 1,
                'category_name' => 'Science & Nature', // Using name from your new fixture
                'tag_name' => 'Science'
            ],
            // Drag & Drop Question
            [
                'text' => 'Match the historical figure to their country.',
                'type' => Question::TYPE_DRAG_DROP,
                'options' => [
                    'topics' => ['France', 'United Kingdom', 'Germany'],
                    'terms' => [
                        ['term' => 'Napoleon Bonaparte', 'topic' => 'France'],
                        ['term' => 'Winston Churchill', 'topic' => 'United Kingdom'],
                        ['term' => 'Otto von Bismarck', 'topic' => 'Germany']
                    ]
                ],
                'correctAnswer' => [
                    'Napoleon Bonaparte' => 'France',
                    'Winston Churchill' => 'United Kingdom',
                    'Otto von Bismarck' => 'Germany'
                ],
                'difficulty' => 3,
                'category_name' => 'History', // Using name from your new fixture
                'tag_name' => 'History'
            ],
        ];

        foreach ($questionsData as $data) {
            $question = new Question();
            $question->setText($data['text']);
            $question->setType($data['type']);
            $question->setOptions($data['options']);
            $question->setCorrectAnswer($data['correctAnswer']);
            $question->setDifficulty($data['difficulty']);

            // Find the category by name from the repository.
            $category = $categoryRepository->findOneBy(['name' => $data['category_name']]);
            // Assuming your tag fixture creates references. If not, this would need a similar findOneBy approach.
            $tag = $this->getReference('tag_' . $data['tag_name'],Tag::class);

            if ($category && $tag) {
                $question->setCategory($category);
                $question->addTag($tag);

                // Assign the question to a random quiz.
                $quiz = $faker->randomElement($quizzes);
                $quiz->addQuestion($question);

                $manager->persist($question);
            }
        }

        $manager->flush();
    }
}
