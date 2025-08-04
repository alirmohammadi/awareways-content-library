<?php

namespace App\Controller;

use App\Entity\Tag;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use App\Dto\TagController\NewRequest;
use App\Dto\TagController\NewResponse;
use App\Validator\TagValidator;

#[Route('/api/tags')]
class TagController extends AbstractController
{
    #[Route('', name: 'api_tag_index', methods: ['GET'])]
    public function index(TagRepository $tagRepository): JsonResponse
    {
        $tags = $tagRepository->findAll();
        $result = [];
        foreach ($tags as $tag) {
            $result[] = [
                'id' => $tag->getId(),
                'name' => $tag->getName(),
                'question_count' => $tag->getQuestions()->count(),
            ];
        }
        return $this->json($result);
    }

    #[Route('', name: 'api_tag_new', methods: ['POST'])]
    public function new(Request $request, TagValidator $validator, EntityManagerInterface $entityManager): JsonResponse
    {
        $req = NewRequest::fromArray(json_decode($request->getContent(), true));
        $errors = $req->validate($validator);
        if ($errors) {
            return $this->json(['error' => $errors], 400);
        }

        $tag = $req->toEntity();
        $entityManager->persist($tag);
        $entityManager->flush();

        $resp = NewResponse::fromEntity($tag);
        return $this->json($resp, 201);
    }

    #[Route('/{id}', name: 'api_tag_show', methods: ['GET'])]
    public function show(Tag $tag): JsonResponse
    {
        // Prepare questions as array (id, text)
        $questions = [];
        foreach ($tag->getQuestions() as $question) {
            $questions[] = [
                'id' => $question->getId(),
                'text' => $question->getText(),
            ];
        }

        return $this->json([
            'id' => $tag->getId(),
            'name' => $tag->getName(),
            'questions' => $questions,
        ]);
    }

    #[Route('/{id}', name: 'api_tag_edit', methods: ['PUT', 'PATCH'])]
    public function edit(Request $request, Tag $tag, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data || empty($data['name'])) {
            return $this->json(['error' => 'Invalid or missing name'], 400);
        }
        $tag->setName($data['name']);
        $entityManager->flush();
        return $this->json($tag, 200, [], ['groups' => ['tag:read']]);
    }

    #[Route('/{id}', name: 'api_tag_delete', methods: ['DELETE'])]
    public function delete(Tag $tag, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($tag);
        $entityManager->flush();
        return $this->json(['success' => true]);
    }
}
