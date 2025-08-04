<?php

namespace App\Service;

use App\Entity\Client;
use App\Entity\Quiz;
use App\Entity\ClientQuiz;
use App\Repository\ClientQuizRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling ClientQuiz-related business logic.
 */
class ClientQuizService
{
    private EntityManagerInterface $entityManager;
    private ClientQuizRepository $clientQuizRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        ClientQuizRepository $clientQuizRepository
    ) {
        $this->entityManager = $entityManager;
        $this->clientQuizRepository = $clientQuizRepository;
    }

    /**
     * Get all client quizzes.
     * 
     * @return ClientQuiz[] Array of client quizzes
     */
    public function getAllClientQuizzes(): array
    {
        return $this->clientQuizRepository->findAllOrderedByNewest();
    }

    /**
     * Get a client quiz by ID.
     * 
     * @param int $id The client quiz ID
     * @return ClientQuiz The client quiz
     * @throws NotFoundHttpException If the client quiz is not found
     */
    public function getClientQuizById(int $id): ClientQuiz
    {
        $clientQuiz = $this->clientQuizRepository->find($id);
        
        if (!$clientQuiz) {
            throw new NotFoundHttpException(sprintf('Client quiz with ID %d not found', $id));
        }
        
        return $clientQuiz;
    }

    /**
     * Create a new client quiz.
     * 
     * @param ClientQuiz $clientQuiz The client quiz to create
     * @return ClientQuiz The created client quiz
     */
    public function createClientQuiz(ClientQuiz $clientQuiz): ClientQuiz
    {
        // Set the original quiz version
        if ($clientQuiz->getQuiz() && !$clientQuiz->getOriginalQuizVersion()) {
            $clientQuiz->setOriginalQuizVersion($clientQuiz->getQuiz()->getVersion());
        }
        
        $this->clientQuizRepository->save($clientQuiz, true);
        
        return $clientQuiz;
    }

    /**
     * Update an existing client quiz.
     * 
     * @param ClientQuiz $clientQuiz The client quiz to update
     * @return ClientQuiz The updated client quiz
     */
    public function updateClientQuiz(ClientQuiz $clientQuiz): ClientQuiz
    {
        $this->clientQuizRepository->save($clientQuiz, true);
        
        return $clientQuiz;
    }

    /**
     * Delete a client quiz.
     * 
     * @param ClientQuiz $clientQuiz The client quiz to delete
     */
    public function deleteClientQuiz(ClientQuiz $clientQuiz): void
    {
        $this->clientQuizRepository->remove($clientQuiz, true);
    }

    /**
     * Assign a quiz to a client.
     * 
     * @param Client $client The client
     * @param Quiz $quiz The quiz
     * @param \DateTimeInterface|null $deadline Optional deadline
     * @return ClientQuiz The created client quiz
     */
    public function assignQuizToClient(Client $client, Quiz $quiz, ?\DateTimeInterface $deadline = null): ClientQuiz
    {
        $clientQuiz = new ClientQuiz();
        $clientQuiz->setClient($client);
        $clientQuiz->setQuiz($quiz);
        $clientQuiz->setStatus(ClientQuiz::STATUS_ASSIGNED);
        
        if ($deadline) {
            $clientQuiz->setDeadline(\DateTimeImmutable::createFromInterface($deadline));
        }
        
        return $this->createClientQuiz($clientQuiz);
    }

    /**
     * Get client quizzes by client.
     * 
     * @param Client $client The client
     * @return ClientQuiz[] Client quizzes for the specified client
     */
    public function getClientQuizzesByClient(Client $client): array
    {
        return $this->clientQuizRepository->findByClient($client);
    }

    /**
     * Get client quizzes by quiz.
     * 
     * @param Quiz $quiz The quiz
     * @return ClientQuiz[] Client quizzes for the specified quiz
     */
    public function getClientQuizzesByQuiz(Quiz $quiz): array
    {
        return $this->clientQuizRepository->findByQuiz($quiz);
    }

    /**
     * Get client quizzes by status.
     * 
     * @param string $status The status
     * @return ClientQuiz[] Client quizzes with the specified status
     */
    public function getClientQuizzesByStatus(string $status): array
    {
        return $this->clientQuizRepository->findByStatus($status);
    }

    /**
     * Get overdue client quizzes.
     * 
     * @return ClientQuiz[] Overdue client quizzes
     */
    public function getOverdueClientQuizzes(): array
    {
        return $this->clientQuizRepository->findOverdue();
    }

    /**
     * Get client quizzes with upcoming deadlines.
     * 
     * @param int $days Number of days to look ahead
     * @return ClientQuiz[] Client quizzes with upcoming deadlines
     */
    public function getClientQuizzesWithUpcomingDeadlines(int $days = 7): array
    {
        return $this->clientQuizRepository->findUpcomingDeadlines($days);
    }

    /**
     * Mark a client quiz as started.
     * 
     * @param ClientQuiz $clientQuiz The client quiz
     * @return ClientQuiz The updated client quiz
     */
    public function markClientQuizAsStarted(ClientQuiz $clientQuiz): ClientQuiz
    {
        $clientQuiz->setStatus(ClientQuiz::STATUS_STARTED);
        $clientQuiz->setStartedAt(new \DateTimeImmutable());
        
        return $this->updateClientQuiz($clientQuiz);
    }

    /**
     * Mark a client quiz as completed.
     * 
     * @param ClientQuiz $clientQuiz The client quiz
     * @param int|null $score The score achieved
     * @param array|null $answers The answers provided
     * @return ClientQuiz The updated client quiz
     */
    public function markClientQuizAsCompleted(ClientQuiz $clientQuiz, ?int $score = null, ?array $answers = null): ClientQuiz
    {
        $clientQuiz->setStatus(ClientQuiz::STATUS_COMPLETED);
        $clientQuiz->setCompletedAt(new \DateTimeImmutable());
        
        if ($score !== null) {
            $clientQuiz->setScore($score);
        }
        
        if ($answers !== null) {
            $clientQuiz->setAnswers($answers);
        }
        
        return $this->updateClientQuiz($clientQuiz);
    }

    /**
     * Mark a client quiz as expired.
     * 
     * @param ClientQuiz $clientQuiz The client quiz
     * @return ClientQuiz The updated client quiz
     */
    public function markClientQuizAsExpired(ClientQuiz $clientQuiz): ClientQuiz
    {
        $clientQuiz->setStatus(ClientQuiz::STATUS_EXPIRED);
        
        return $this->updateClientQuiz($clientQuiz);
    }

    /**
     * Check and update the status of overdue client quizzes.
     * 
     * @return int Number of client quizzes marked as expired
     */
    public function checkAndUpdateOverdueClientQuizzes(): int
    {
        $overdueClientQuizzes = $this->getOverdueClientQuizzes();
        $count = 0;
        
        foreach ($overdueClientQuizzes as $clientQuiz) {
            $this->markClientQuizAsExpired($clientQuiz);
            $count++;
        }
        
        return $count;
    }

    /**
     * Get completion statistics.
     * 
     * @return array Statistics about quiz completion
     */
    public function getCompletionStats(): array
    {
        return $this->clientQuizRepository->getCompletionStats();
    }

    /**
     * Find client quizzes by filters.
     * 
     * @param array $criteria Filtering criteria
     * @return ClientQuiz[] Filtered client quizzes
     */
    public function getClientQuizzesByFilters(array $criteria): array
    {
        return $this->clientQuizRepository->findByFilters($criteria);
    }
}