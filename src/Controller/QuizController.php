<?php

namespace App\Controller;

use App\Entity\Quiz;
use App\Service\QuizService;
use App\Service\QuestionService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Entity\Client;
use App\Entity\ClientQuiz;
use App\Repository\ClientQuizRepository;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Dto\QuizController\NewRequest;
use App\Dto\QuizController\NewResponse;
use App\Validator\QuizValidator;

/**
 * API Controller for managing quizzes.
 * 
 * Handles CRUD operations, versioning, publishing, and assignment of quizzes.
 */
#[Route('/api/quizzes')]
class QuizController extends AbstractController
{
    private QuizService $quizService;
    private QuestionService $questionService;

    /**
     * Constructor for dependency injection.
     *
     * @param QuizService $quizService
     * @param QuestionService $questionService
     */
    public function __construct(QuizService $quizService, QuestionService $questionService)
    {
        $this->quizService = $quizService;
        $this->questionService = $questionService;
    }

    /**
     * Get a list of quizzes, optionally filtered by search term.
     *
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('', name: 'api_quiz_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $searchTerm = $request->query->get('search');
        if ($searchTerm) {
            // Return quizzes matching search term
            $quizzes = $this->quizService->searchQuizzes($searchTerm);
            return $this->json($quizzes, 200, [], ['groups' => ['quiz:read']]);
        }

        // Return all quizzes with question count and questions
        $quizRows = $this->quizService->getQuizzesWithQuestionCount();
        $result = [];
        foreach ($quizRows as $row) {
            // Defensive extraction of quiz and question count from query result
            $quiz = is_array($row) && isset($row[0]) ? $row[0] : $row;
            $questionCount = is_array($row) && isset($row['questionCount']) ? (int)$row['questionCount'] : 0;
            $questions = [];
            foreach ($quiz->getQuestions() as $question) {
                $questions[] = [
                    'id' => $question->getId(),
                    'text' => $question->getText(),
                    'type' => $question->getType(),
                    'options' => $question->getOptions(),
                    'correctAnswer' => $question->getCorrectAnswer(),
                    'explanation' => $question->getExplanation(),
                    'difficulty' => $question->getDifficulty(),
                    'position' => $question->getPosition(),
                ];
            }
            $result[] = [
                'id' => $quiz->getId(),
                'title' => $quiz->getTitle(),
                'description' => $quiz->getDescription(),
                'version' => $quiz->getVersion(),
                'isPublished' => $quiz->isPublished(),
                'questionCount' => $questionCount,
                'questions' => $questions,
            ];
        }
        return $this->json($result);
    }

    /**
     * Create a new quiz.
     *
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('', name: 'api_quiz_new', methods: ['POST'])]
    public function new(Request $request, QuizValidator $validator): JsonResponse
    {
        $req = NewRequest::fromArray(json_decode($request->getContent(), true));
        $errors = $req->validate($validator);
        if ($errors) {
            return $this->json(['error' => $errors], 400);
        }

        $quiz = $this->quizService->createQuiz($req->toEntity());
        $resp = NewResponse::fromEntity($quiz);

        return $this->json($resp, 201);
    }

    /**
     * Get details of a single quiz, including questions.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'api_quiz_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $questions = [];
        foreach ($quiz->getQuestions() as $question) {
            $questions[] = [
                'id' => $question->getId(),
                'text' => $question->getText(),
                'type' => $question->getType(),
                'options' => $question->getOptions(),
                'correctAnswer' => $question->getCorrectAnswer(),
                'explanation' => $question->getExplanation(),
                'difficulty' => $question->getDifficulty(),
                'position' => $question->getPosition(),
            ];
        }
        return $this->json([
            'id' => $quiz->getId(),
            'title' => $quiz->getTitle(),
            'description' => $quiz->getDescription(),
            'version' => $quiz->getVersion(),
            'isPublished' => $quiz->isPublished(),
            'questionCount' => $quiz->getQuestionCount(),
            'questions' => $questions,
        ]);
    }

    /**
     * Edit an existing quiz.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'api_quiz_edit', methods: ['PUT', 'PATCH'])]
    public function edit(Request $request, int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $data = json_decode($request->getContent(), true);
        if (!$data || empty($data['title'])) {
            return $this->json(['error' => 'Invalid or missing title'], 400);
        }
        $quiz->setTitle($data['title']);
        $quiz->setDescription($data['description'] ?? null);
        $quiz->setTimeLimit($data['timeLimit'] ?? null);
        $quiz->setPassingScore($data['passingScore'] ?? null);
        $this->quizService->updateQuiz($quiz);
        return $this->json($quiz, 200, [], ['groups' => ['quiz:read']]);
    }

    /**
     * Delete a quiz.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}', name: 'api_quiz_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $this->quizService->deleteQuiz($quiz);
        return $this->json(['success' => true]);
    }

    /**
     * Get questions available to add to a quiz.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}/questions', name: 'api_quiz_questions', methods: ['GET'])]
    public function manageQuestions(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $availableQuestions = $this->quizService->getQuestionsNotInQuiz($id);
        return $this->json([
            'quiz' => $quiz,
            'available_questions' => $availableQuestions,
        ], 200, [], ['groups' => ['quiz:read', 'question:read']]);
    }

    /**
     * Add a question to a quiz (creates a new quiz version).
     *
     * @param int $quizId
     * @param int $questionId
     * @return JsonResponse
     */
    #[Route('/{quizId}/questions/add/{questionId}', name: 'api_quiz_add_question', methods: ['POST'])]
    public function addQuestion(int $quizId, int $questionId): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($quizId);
        $question = $this->questionService->getQuestionById($questionId);
        if (!$quiz || !$question) {
            return $this->json(['error' => 'Quiz or question not found'], 404);
        }
        $newQuiz = $this->quizService->addQuestionToQuiz($quiz, $question);
        return $this->json(['success' => true, 'newQuizId' => $newQuiz->getId()]);
    }

    /**
     * Remove a question from a quiz (creates a new quiz version).
     *
     * @param int $quizId
     * @param int $questionId
     * @return JsonResponse
     */
    #[Route('/{quizId}/questions/remove/{questionId}', name: 'api_quiz_remove_question', methods: ['POST'])]
    public function removeQuestion(int $quizId, int $questionId): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($quizId);
        $question = $this->questionService->getQuestionById($questionId);
        if (!$quiz || !$question) {
            return $this->json(['error' => 'Quiz or question not found'], 404);
        }
        $newQuiz = $this->quizService->removeQuestionFromQuiz($quiz, $question);
        return $this->json(['success' => true, 'newQuizId' => $newQuiz->getId()]);
    }

    /**
     * Reorder questions in a quiz (creates a new quiz version).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}/questions/reorder', name: 'api_quiz_reorder_questions', methods: ['POST'])]
    public function reorderQuestions(Request $request, int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $questionOrder = json_decode($request->getContent(), true);
        $newQuiz = $this->quizService->reorderQuizQuestions($quiz, $questionOrder);
        return $this->json(['success' => true, 'newQuizId' => $newQuiz->getId()]);
    }

    /**
     * Publish a quiz.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}/publish', name: 'api_quiz_publish', methods: ['POST'])]
    public function publish(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $this->quizService->publishQuiz($quiz);
        return $this->json(['success' => true]);
    }

    /**
     * Unpublish a quiz.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}/unpublish', name: 'api_quiz_unpublish', methods: ['POST'])]
    public function unpublish(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $this->quizService->unpublishQuiz($quiz);
        return $this->json(['success' => true]);
    }

    /**
     * Create a new version of a quiz.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/{id}/version/new', name: 'api_quiz_new_version', methods: ['POST'])]
    public function newVersion(Request $request, int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $data = json_decode($request->getContent(), true);
        $type = $data['version_type'] ?? 'patch';
        $description = $data['change_description'] ?? '';
        $newQuiz = $this->quizService->createNewQuizVersion($quiz, $type, $description);
        return $this->json($newQuiz, 201, [], ['groups' => ['quiz:read']]);
    }

    /**
     * Get the version history of a quiz.
     *
     * @param int $id
     * @return JsonResponse
     */
    #[Route('/history/{id}', name: 'api_quiz_history', methods: ['GET'])]
    public function history(int $id): JsonResponse
    {
        $quiz = $this->quizService->getQuizById($id);
        if (!$quiz) {
            return $this->json(['error' => 'Quiz not found'], 404);
        }
        $versions = $this->quizService->getAllQuizVersions($quiz);
        return $this->json([
            'quiz' => $quiz,
            'versions' => $versions,
        ], 200, [], ['groups' => ['quiz:read']]);
    }

    /**
     * Assign a quiz (with a specific version) to a client.
     *
     * @param int $quizId
     * @param int $clientId
     * @param string|null $quizVersion
     * @param EntityManagerInterface $em
     * @param ClientRepository $clientRepository
     * @param ClientQuizRepository $clientQuizRepository
     * @return JsonResponse
     */
    #[Route('/assign/{quizId}/client/{clientId}/{quizVersion?}', name: 'api_quiz_assign_to_client', methods: ['POST'])]
    public function assignToClient(
        int $quizId,
        int $clientId,
        ?string $quizVersion,
        EntityManagerInterface $em,
        ClientRepository $clientRepository,
        ClientQuizRepository $clientQuizRepository
    ): JsonResponse {
        $result = $this->quizService->assignQuizToClient(
            $quizId,
            $clientId,
            $quizVersion,
            $clientRepository,
            $clientQuizRepository
        );

        if (isset($result['error'])) {
            return $this->json(['error' => $result['error']], $result['status']);
        }

        return $this->json($result, $result['status']);
    }
}