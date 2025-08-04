<?php

namespace App\Service;

use App\Entity\Tag;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling Tag-related business logic.
 */
class TagService
{
    private EntityManagerInterface $entityManager;
    private TagRepository $tagRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        TagRepository $tagRepository
    ) {
        $this->entityManager = $entityManager;
        $this->tagRepository = $tagRepository;
    }

    /**
     * Get all tags.
     * 
     * @return Tag[] Array of tags
     */
    public function getAllTags(): array
    {
        // Returns all tags ordered by name for consistent UI display
        return $this->tagRepository->findAllOrderedByName();
    }

    /**
     * Get a tag by ID.
     * 
     * @param int $id The tag ID
     * @return Tag The tag
     * @throws NotFoundHttpException If the tag is not found
     */
    public function getTagById(int $id): Tag
    {
        $tag = $this->tagRepository->find($id);
        if (!$tag) {
            throw new NotFoundHttpException(sprintf('Tag with ID %d not found', $id));
        }
        return $tag;
    }

    /**
     * Create a new tag.
     * 
     * @param Tag $tag The tag to create
     * @return Tag The created tag
     */
    public function createTag(Tag $tag): Tag
    {
        $this->tagRepository->save($tag, true);
        
        return $tag;
    }

    /**
     * Update an existing tag.
     * 
     * @param Tag $tag The tag to update
     * @return Tag The updated tag
     */
    public function updateTag(Tag $tag): Tag
    {
        $this->tagRepository->save($tag, true);
        
        return $tag;
    }

    /**
     * Delete a tag.
     * 
     * @param Tag $tag The tag to delete
     */
    public function deleteTag(Tag $tag): void
    {
        $this->tagRepository->remove($tag, true);
    }

    /**
     * Get tags with their question count.
     * 
     * @return array Array of tags with question count
     */
    public function getTagsWithQuestionCount(): array
    {
        return $this->tagRepository->findWithQuestionCount();
    }

    /**
     * Find a tag by name.
     * 
     * @param string $name The tag name
     * @return Tag|null The tag or null if not found
     */
    public function findTagByName(string $name): ?Tag
    {
        return $this->tagRepository->findOneBy(['name' => $name]);
    }

    /**
     * Find or create a tag by name.
     * 
     * @param string $name The tag name
     * @return Tag The found or created tag
     */
    public function findOrCreateTagByName(string $name): Tag
    {
        return $this->tagRepository->findOrCreateByName($name);
    }

    /**
     * Find tags by a partial name match.
     * 
     * @param string $term The search term
     * @return Tag[] Matching tags
     */
    public function searchTags(string $term): array
    {
        return $this->tagRepository->findBySearchTerm($term);
    }

    /**
     * Create multiple tags from an array of names.
     * 
     * @param array $names Array of tag names
     * @return Tag[] Array of created tags
     */
    public function createTagsFromNames(array $names): array
    {
        $tags = [];
        
        foreach ($names as $name) {
            $name = trim($name);
            
            if (!empty($name)) {
                $tags[] = $this->findOrCreateTagByName($name);
            }
        }
        
        return $tags;
    }

    /**
     * Parse a comma-separated string of tag names.
     * 
     * @param string $tagsString Comma-separated tag names
     * @return array Array of tag names
     */
    public function parseTagsString(string $tagsString): array
    {
        $tagNames = explode(',', $tagsString);
        $tagNames = array_map('trim', $tagNames);
        $tagNames = array_filter($tagNames, function($name) {
            return !empty($name);
        });
        
        return array_values($tagNames);
    }

    /**
     * Create tags from a comma-separated string.
     * 
     * @param string $tagsString Comma-separated tag names
     * @return Tag[] Array of created tags
     */
    public function createTagsFromString(string $tagsString): array
    {
        $tagNames = $this->parseTagsString($tagsString);
        
        return $this->createTagsFromNames($tagNames);
    }
}