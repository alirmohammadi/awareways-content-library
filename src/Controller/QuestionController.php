<?php

namespace App\Controller;

use App\Entity\Question;
use App\Service\QuestionService;
use App\Service\CategoryService;
use App\Service\TagService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Dto\QuestionController\NewRequest;
use App\Dto\QuestionController\NewResponse;
use App\Validator\QuestionValidator;

/**
 * API Controller for managing questions.
 */
#[Route('/api/questions')]
class QuestionController extends AbstractController
{
    private QuestionService $questionService;
    private CategoryService $categoryService;

    public function __construct(
        QuestionService $questionService,
        CategoryService $categoryService,
        TagService $tagService
    ) {
        $this->questionService = $questionService;
        $this->categoryService = $categoryService;
    }

    /**
     * List all questions or filter.
     */
    #[Route('', name: 'api_question_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $criteria = [];
        $criteria['search'] = $request->query->get('search');
        $criteria['category'] = $request->query->get('category');
        $criteria['type'] = $request->query->get('type');
        $criteria['difficulty'] = $request->query->get('difficulty');
        $criteria['tag'] = $request->query->get('tag');
        $criteria = array_filter($criteria, fn($v) => $v !== null && $v !== '');

        $questions = empty($criteria)
            ? $this->questionService->getAllQuestions()
            : $this->questionService->getQuestionsByFilters($criteria);

        // Optionally use a serializer group for API output
        return $this->json($questions, 200, [], ['groups' => ['question:read']]);
    }

    /**
     * Create a new question.
     */
    #[Route('', name: 'api_question_new', methods: ['POST'])]
    public function new(Request $request, QuestionValidator $validator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $req = NewRequest::fromArray($data);

        // Always store options as ["True", "False"] for true_false type
        if ($req->type === 'true_false') {
            $req->options = ["True", "False"];
        }

        // Use the same validation logic as in edit method
        $validationError = $this->validateQuestionType($req->type, $req->options, $req->correctAnswer);
        if ($validationError) {
            return $this->json(['error' => $validationError], 400);
        }

        $question = $req->toEntity($this->categoryService, $this->questionService);
        // Ensure DB stores options as ["True", "False"] for true_false type
        if ($question->getType() === 'true_false') {
            $question->setOptions(["True", "False"]);
        }
        $this->questionService->createQuestion($question);

        $resp = NewResponse::fromEntity($question);
        return $this->json($resp, 201);
    }

    /**
     * Get a question by ID.
     */
    #[Route('/{id}', name: 'api_question_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $question = $this->questionService->getQuestionById($id);
        if (!$question) {
            return $this->json(['error' => 'Question not found'], 404);
        }
        return $this->json($question, 200, [], ['groups' => ['question:read']]);
    }

    /**
     * Update a question.
     */
    #[Route('/{id}', name: 'api_question_edit', methods: ['PUT', 'PATCH'])]
    public function edit(Request $request, int $id): JsonResponse
    {
        $question = $this->questionService->getQuestionById($id);
        if (!$question) {
            return $this->json(['error' => 'Question not found'], 404);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }

        $type = $data['type'] ?? $question->getType();
        $options = $data['options'] ?? $question->getOptions();
        $correctAnswer = $data['correctAnswer'] ?? $question->getCorrectAnswer();
        // Force options for true_false
        if ($type === 'true_false') {
            $options = ["True", "False"];
        }
        $validationError = $this->validateQuestionType($type, $options, $correctAnswer);
        if ($validationError) {
            return $this->json(['error' => $validationError], 400);
        }

        if (isset($data['text'])) $question->setText($data['text']);
        if (isset($data['type'])) $question->setType($data['type']);
        $question->setOptions($options);
        if (isset($data['correctAnswer'])) $question->setCorrectAnswer($data['correctAnswer']);
        if (array_key_exists('explanation', $data)) $question->setExplanation($data['explanation']);
        if (isset($data['difficulty'])) $question->setDifficulty($data['difficulty']);
        if (!empty($data['category'])) {
            $category = $this->categoryService->getCategoryById($data['category']);
            $question->setCategory($category);
        }
        if (isset($data['tags'])) {
            $this->questionService->processQuestionTags($question, $data['tags']);
        }

        $this->questionService->updateQuestion($question);

        return $this->json($question, 200, [], ['groups' => ['question:read']]);
    }

    /**
     * Delete a question.
     */
    #[Route('/{id}', name: 'api_question_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $question = $this->questionService->getQuestionById($id);
        if (!$question) {
            return $this->json(['error' => 'Question not found'], 404);
        }

        $this->questionService->deleteQuestion($question);

        return $this->json(['success' => true]);
    }

    /**
     * Manage tags for a question.
     */
    #[Route('/{id}/tags', name: 'api_question_tags', methods: ['PUT', 'PATCH'])]
    public function manageTags(Request $request, int $id): JsonResponse
    {
        $question = $this->questionService->getQuestionById($id);
        if (!$question) {
            return $this->json(['error' => 'Question not found'], 404);
        }

        $data = json_decode($request->getContent(), true);
        $tagsString = $data['tags'] ?? '';
        $this->questionService->processQuestionTags($question, $tagsString);

        return $this->json($question, 200, [], ['groups' => ['question:read']]);
    }

    /**
     * Set the category for a question.
     */
    #[Route('/{id}/category/{categoryId}', name: 'api_question_set_category', methods: ['PUT', 'PATCH'])]
    public function setCategory(int $id, int $categoryId): JsonResponse
    {
        $question = $this->questionService->getQuestionById($id);
        $category = $this->categoryService->getCategoryById($categoryId);
        if (!$question || !$category) {
            return $this->json(['error' => 'Question or category not found'], 404);
        }

        $this->questionService->setQuestionCategory($question, $category);

        return $this->json($question, 200, [], ['groups' => ['question:read']]);
    }

    /**
     * Get question statistics by type.
     */
    #[Route('/stats/types', name: 'api_question_stats_types', methods: ['GET'])]
    public function getTypeStats(): JsonResponse
    {
        $stats = $this->questionService->getQuestionTypeStats();
        return $this->json($stats);
    }

    /**
     * Validate question type, options, and correct answer logic.
     */
    private function validateQuestionType($type, $options, $correctAnswer): ?string
    {
        if ($type === 'single_choice') {
            if (!is_array($options) || count($options) < 2) {
                return 'Single choice questions must have at least 2 options.';
            }
            if (!is_array($correctAnswer) || count($correctAnswer) !== 1) {
                return 'Single choice questions must have exactly one correct answer.';
            }
            if (!in_array($correctAnswer[0], $options, true)) {
                return 'Correct answer must be one of the options.';
            }
        } elseif ($type === 'multiple_choice') {
            if (!is_array($options) || count($options) < 2) {
                return 'Multiple choice questions must have at least 2 options.';
            }
            if (!is_array($correctAnswer) || count($correctAnswer) < 1) {
                return 'Multiple choice questions must have at least one correct answer.';
            }
            foreach ($correctAnswer as $ans) {
                if (!in_array($ans, $options, true)) {
                    return 'All correct answers must be among the options.';
                }
            }
        } elseif ($type === 'true_false') {
            // Always store options as ["True", "False"] in DB
            if ($options !== [] && $options !== ["True", "False"] && $options !== ["False", "True"]) {
                return 'True/False questions options must be empty or ["True", "False"].';
            }
            // Accept ["True"], ["False"], [], 0, 1, "0", "1"
            $validArray = (
                is_array($correctAnswer) &&
                (
                    count($correctAnswer) === 0 ||
                    (count($correctAnswer) === 1 && ($correctAnswer[0] === "True" || $correctAnswer[0] === "False"))
                )
            );
            $validScalar = (
                $correctAnswer === 0 ||
                $correctAnswer === 1 ||
                $correctAnswer === "0" ||
                $correctAnswer === "1"
            );
            if (!$validArray && !$validScalar) {
                return 'Correct answer for True/False must be [], ["True"], ["False"], 0 (false) or 1 (true).';
            }
        } elseif ($type === 'drag_drop') {
            if (
                !is_array($options) ||
                !isset($options['topics'], $options['terms']) ||
                !is_array($options['topics']) ||
                !is_array($options['terms']) ||
                count($options['topics']) < 1 ||
                count($options['terms']) < 1
            ) {
                return 'Drag & Drop options must have "topics" and "terms" arrays with at least one item each.';
            }
            if (!is_array($correctAnswer) || count($correctAnswer) !== count($options['terms'])) {
                return 'Correct answer for Drag & Drop must map each term to a topic.';
            }
            foreach ($correctAnswer as $term => $topic) {
                if (!in_array($term, $options['terms'], true) || !in_array($topic, $options['topics'], true)) {
                    return 'Each correct answer must map a term to a topic.';
                }
            }
        }
        return null;
    }
}