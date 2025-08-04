<?php
namespace App\Validator;

use App\Dto\QuizController\NewRequest;

/**
 * Validator for Quiz creation and update requests.
 */
class QuizValidator
{
    /**
     * Validate the Quiz request DTO.
     *
     * @param NewRequest $dto
     * @return string|null Error message if validation fails, null otherwise
     */
    public function validate(NewRequest $dto): ?string
    {
        // Title is required and must be at least 3 characters
        if (empty($dto->title)) {
            return 'Title is required.';
        }
        if (mb_strlen($dto->title) < 3) {
            return 'Title must be at least 3 characters.';
        }

        // Time limit must be positive or zero if provided
        if ($dto->timeLimit !== null && (!is_int($dto->timeLimit) || $dto->timeLimit < 0)) {
            return 'Time limit must be a positive number or zero.';
        }

        // Passing score must be between 0 and 100 if provided
        if ($dto->passingScore !== null) {
            if (!is_int($dto->passingScore) || $dto->passingScore < 0 || $dto->passingScore > 100) {
                return 'Passing score must be between 0 and 100.';
            }
        }

        // Optionally, description length check
        if ($dto->description !== null && mb_strlen($dto->description) > 1000) {
            return 'Description cannot be longer than 1000 characters.';
        }

        return null;
    }
}
