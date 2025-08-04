<?php

namespace App\Service;

use App\Entity\Quiz;
use App\Entity\Question;
use App\Entity\ClientQuiz;
use App\Entity\Client;
use App\Repository\QuizRepository;
use App\Repository\QuestionRepository;
use App\Repository\ClientQuizRepository;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling Quiz-related business logic.
 */
class QuizService
{
    private EntityManagerInterface $entityManager;
    private QuizRepository $quizRepository;
    private QuestionRepository $questionRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QuizRepository $quizRepository,
        QuestionRepository $questionRepository
    ) {
        $this->entityManager = $entityManager;
        $this->quizRepository = $quizRepository;
        $this->questionRepository = $questionRepository;
    }

    /**
     * Get all quizzes.
     * 
     * @return Quiz[] Array of quizzes
     */
    public function getAllQuizzes(): array
    {
        return $this->quizRepository->findAllOrderedByTitle();
    }

    /**
     * Get a quiz by ID.
     * 
     * @param int $id The quiz ID
     * @return Quiz The quiz
     * @throws NotFoundHttpException If the quiz is not found
     */
    public function getQuizById(int $id): Quiz
    {
        $quiz = $this->quizRepository->find($id);
        
        if (!$quiz) {
            throw new NotFoundHttpException(sprintf('Quiz with ID %d not found', $id));
        }
        
        return $quiz;
    }

    /**
     * Create a new quiz.
     * 
     * @param Quiz $quiz The quiz to create
     * @return Quiz The created quiz
     */
    public function createQuiz(Quiz $quiz): Quiz
    {
        $this->quizRepository->save($quiz, true);
        
        return $quiz;
    }

    /**
     * Update an existing quiz.
     * 
     * @param Quiz $quiz The quiz to update
     * @return Quiz The updated quiz
     */
    public function updateQuiz(Quiz $quiz): Quiz
    {
        $this->quizRepository->save($quiz, true);
        
        return $quiz;
    }

    /**
     * Delete a quiz.
     * 
     * @param Quiz $quiz The quiz to delete
     */
    public function deleteQuiz(Quiz $quiz): void
    {
        $this->quizRepository->remove($quiz, true);
    }

    /**
     * Add a question to a quiz (creates a new version).
     *
     * @param Quiz $quiz The quiz
     * @param Question $question The question to add
     * @param int|null $position The position of the question (optional)
     * @param string|null $changeDescription Optional description for the change log
     * @return Quiz The new quiz version
     */
    public function addQuestionToQuiz(Quiz $quiz, Question $question, ?int $position = null, ?string $changeDescription = null): Quiz
    {
        // Create a new version
        $desc = $changeDescription ?? "Added question: " . ($question->getText() ?? 'ID ' . $question->getId());
        $newQuiz = $quiz->createNewVersion('patch', $desc);

        // Add the question to the new version
        $newQuiz->addQuestion($question);
        if ($position !== null) {
            $question->setPosition($position);
        }

        $this->quizRepository->save($newQuiz, true);

        return $newQuiz;
    }

    /**
     * Remove a question from a quiz (creates a new version).
     *
     * @param Quiz $quiz The quiz
     * @param Question $question The question to remove
     * @param string|null $changeDescription Optional description for the change log
     * @return Quiz The new quiz version
     */
    public function removeQuestionFromQuiz(Quiz $quiz, Question $question, ?string $changeDescription = null): Quiz
    {
        // Create a new version
        $desc = $changeDescription ?? "Removed question: " . ($question->getText() ?? 'ID ' . $question->getId());
        $newQuiz = $quiz->createNewVersion('patch', $desc);

        // Remove the question from the new version
        $newQuiz->removeQuestion($question);

        $this->quizRepository->save($newQuiz, true);

        return $newQuiz;
    }

    /**
     * Reorder questions in a quiz (creates a new version).
     *
     * @param Quiz $quiz The quiz
     * @param array $questionOrder Array of question IDs in the desired order
     * @param string|null $changeDescription Optional description for the change log
     * @return Quiz The new quiz version
     */
    public function reorderQuizQuestions(Quiz $quiz, array $questionOrder, ?string $changeDescription = null): Quiz
    {
        // Create a new version
        $desc = $changeDescription ?? "Reordered questions";
        $newQuiz = $quiz->createNewVersion('patch', $desc);

        $questions = $newQuiz->getQuestions();
        $questionMap = [];
        foreach ($questions as $question) {
            $questionMap[$question->getId()] = $question;
        }

        foreach ($questionOrder as $position => $questionId) {
            if (isset($questionMap[$questionId])) {
                $questionMap[$questionId]->setPosition($position);
                $this->entityManager->persist($questionMap[$questionId]);
            }
        }

        $this->entityManager->flush();

        $this->quizRepository->save($newQuiz, true);

        return $newQuiz;
    }

    /**
     * Create a new version of a quiz.
     * 
     * @param Quiz $quiz The quiz to version
     * @param string $type The type of version increment: 'major', 'minor', or 'patch'
     * @param string $changeDescription Description of the changes
     * @return Quiz The new quiz version
     */
    public function createNewQuizVersion(Quiz $quiz, string $type = 'patch', string $changeDescription = ''): Quiz
    {
        $newQuiz = $quiz->createNewVersion($type, $changeDescription);
        $this->quizRepository->save($newQuiz, true);
        
        return $newQuiz;
    }

    /**
     * Get all versions of a quiz.
     * 
     * @param Quiz $quiz The quiz
     * @return Quiz[] All versions of the quiz
     */
    public function getAllQuizVersions(Quiz $quiz): array
    {
        return $this->quizRepository->findAllVersions($quiz);
    }

    /**
     * Publish a quiz.
     * 
     * @param Quiz $quiz The quiz to publish
     * @return Quiz The published quiz
     */
    public function publishQuiz(Quiz $quiz): Quiz
    {
        $quiz->setIsPublished(true);
        $this->quizRepository->save($quiz, true);
        
        return $quiz;
    }

    /**
     * Unpublish a quiz.
     * 
     * @param Quiz $quiz The quiz to unpublish
     * @return Quiz The unpublished quiz
     */
    public function unpublishQuiz(Quiz $quiz): Quiz
    {
        $quiz->setIsPublished(false);
        $this->quizRepository->save($quiz, true);
        
        return $quiz;
    }

    /**
     * Get published quizzes.
     * 
     * @return Quiz[] Array of published quizzes
     */
    public function getPublishedQuizzes(): array
    {
        return $this->quizRepository->findPublished();
    }

    /**
     * Get quizzes with their question count.
     * 
     * @return array Array of quizzes with question count
     */
    public function getQuizzesWithQuestionCount(): array
    {
        return $this->quizRepository->findWithQuestionCount();
    }

    /**
     * Get quizzes with their client assignment count.
     * 
     * @return array Array of quizzes with client count
     */
    public function getQuizzesWithClientCount(): array
    {
        return $this->quizRepository->findWithClientCount();
    }

    /**
     * Search quizzes by term.
     * 
     * @param string $term The search term
     * @return Quiz[] Matching quizzes
     */
    public function searchQuizzes(string $term): array
    {
        return $this->quizRepository->searchByTerm($term);
    }

    /**
     * Get questions that are not in a specific quiz.
     * 
     * @param int $quizId The quiz ID
     * @return Question[] Questions not in the specified quiz
     */
    public function getQuestionsNotInQuiz(int $quizId): array
    {
        return $this->questionRepository->findQuestionsNotInQuiz($quizId);
    }

    /**
     * Assign a quiz (with a specific version) to a client.
     * Handles versioning for ClientQuiz.
     *
     * @param int $quizId
     * @param int $clientId
     * @param string|null $quizVersion
     * @param ClientRepository $clientRepository
     * @param ClientQuizRepository $clientQuizRepository
     * @return array
     */
    public function assignQuizToClient(
        int $quizId,
        int $clientId,
        ?string $quizVersion,
        ClientRepository $clientRepository,
        ClientQuizRepository $clientQuizRepository
    ): array {
        $quiz = $this->quizRepository->find($quizId);
        $client = $clientRepository->find($clientId);

        if (!$quiz || !$client) {
            return ['error' => 'Quiz or Client not found', 'status' => 404];
        }

        // Find the quiz version to assign
        if ($quizVersion) {
            $quizToAssign = $this->quizRepository->findByParentAndVersion($quiz->getId(), $quizVersion);
            if (!$quizToAssign) {
                return ['error' => 'Quiz version not found', 'status' => 404];
            }
        } else {
            $quizToAssign = $quiz;
        }

        // Find the latest ClientQuiz for this client and quiz
        $existingClientQuizzes = $clientQuizRepository->findBy([
            'client' => $client,
            'quiz' => $quizToAssign,
        ], ['version' => 'DESC']);

        if (count($existingClientQuizzes) === 0) {
            $clientQuizVersion = '1.0.0';
        } else {
            $latest = $existingClientQuizzes[0];
            $parts = explode('.', $latest->getVersion());
            $parts[2] = (int)$parts[2] + 1;
            $clientQuizVersion = implode('.', $parts);
        }

        $clientQuiz = new ClientQuiz();
        $clientQuiz->setClient($client);
        $clientQuiz->setQuiz($quizToAssign);
        $clientQuiz->setVersion($clientQuizVersion);
        $clientQuiz->setOriginalQuizVersion($quizToAssign->getVersion());
        $clientQuiz->setAssignedAt(new \DateTimeImmutable());

        $this->entityManager->persist($clientQuiz);
        $this->entityManager->flush();

        return [
            'success' => true,
            'clientQuiz' => [
                'id' => $clientQuiz->getId(),
                'client' => [
                    'id' => $client->getId(),
                    'name' => $client->getName(),
                    'email' => $client->getEmail(),
                ],
                'quiz' => [
                    'id' => $quizToAssign->getId(),
                    'title' => $quizToAssign->getTitle(),
                    'version' => $quizToAssign->getVersion(),
                ],
                'clientQuizVersion' => $clientQuiz->getVersion(),
                'originalQuizVersion' => $clientQuiz->getOriginalQuizVersion(),
                'assignedAt' => $clientQuiz->getAssignedAt()->format('Y-m-d H:i:s'),
            ],
            'status' => 201
        ];
    }
}
