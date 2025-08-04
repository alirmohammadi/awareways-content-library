<?php

namespace App\Controller;

use App\Entity\Client;
use App\Repository\ClientRepository;
use App\Repository\ClientQuizRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Dto\ClientController\NewRequest;
use App\Dto\ClientController\NewResponse;
use App\Validator\ClientValidator;

/**
 * API Controller for managing clients.
 */
#[Route('/api/clients')]
class ClientController extends AbstractController
{
    #[Route('', name: 'api_client_index', methods: ['GET'])]
    public function index(ClientRepository $clientRepository): JsonResponse
    {
        $clients = $clientRepository->findAll();
        $result = [];
        foreach ($clients as $client) {
            $result[] = [
                'id' => $client->getId(),
                'name' => $client->getName(),
                'email' => $client->getEmail(),
                'company' => $client->getCompany(),
                'phone' => $client->getPhone(),
                'notes' => $client->getNotes(),
                'createdAt' => $client->getCreatedAt()?->format('Y-m-d H:i:s'),
            ];
        }
        return $this->json($result);
    }

    #[Route('', name: 'api_client_new', methods: ['POST'])]
    public function new(Request $request, EntityManagerInterface $em, ClientValidator $validator): JsonResponse
    {
        $req = NewRequest::fromArray(json_decode($request->getContent(), true));
        $errors = $req->validate($validator);
        if ($errors) {
            return $this->json(['error' => $errors], 400);
        }

        $client = $req->toEntity();
        $em->persist($client);
        $em->flush();

        $resp = NewResponse::fromEntity($client);
        return $this->json($resp, 201);
    }

    #[Route('/{id}', name: 'api_client_show', methods: ['GET'])]
    public function show(int $id, ClientRepository $clientRepository): JsonResponse
    {
        $client = $clientRepository->find($id);
        if (!$client) {
            return $this->json(['error' => 'Client not found'], 404);
        }
        return $this->json([
            'id' => $client->getId(),
            'name' => $client->getName(),
            'email' => $client->getEmail(),
            'company' => $client->getCompany(),
            'phone' => $client->getPhone(),
            'notes' => $client->getNotes(),
            'createdAt' => $client->getCreatedAt()?->format('Y-m-d H:i:s'),
        ]);
    }

    #[Route('/{id}', name: 'api_client_edit', methods: ['PUT', 'PATCH'])]
    public function edit(int $id, Request $request, ClientRepository $clientRepository, EntityManagerInterface $em): JsonResponse
    {
        $client = $clientRepository->find($id);
        if (!$client) {
            return $this->json(['error' => 'Client not found'], 404);
        }
        $data = json_decode($request->getContent(), true);
        if (!$data || empty($data['name']) || empty($data['email'])) {
            return $this->json(['error' => 'Invalid or missing name or email'], 400);
        }
        $client->setName($data['name']);
        $client->setEmail($data['email']);
        $client->setCompany($data['company'] ?? null);
        $client->setPhone($data['phone'] ?? null);
        $client->setNotes($data['notes'] ?? null);
        $em->flush();
        return $this->json([
            'id' => $client->getId(),
            'name' => $client->getName(),
            'email' => $client->getEmail(),
            'company' => $client->getCompany(),
            'phone' => $client->getPhone(),
            'notes' => $client->getNotes(),
            'createdAt' => $client->getCreatedAt()?->format('Y-m-d H:i:s'),
        ]);
    }

    #[Route('/{id}', name: 'api_client_delete', methods: ['DELETE'])]
    public function delete(int $id, ClientRepository $clientRepository, EntityManagerInterface $em): JsonResponse
    {
        $client = $clientRepository->find($id);
        if (!$client) {
            return $this->json(['error' => 'Client not found'], 404);
        }
        $em->remove($client);
        $em->flush();
        return $this->json(['success' => true]);
    }

    #[Route('/{id}/quizzes', name: 'api_client_quizzes', methods: ['GET'])]
    public function quizzes(int $id, ClientRepository $clientRepository, ClientQuizRepository $clientQuizRepository): JsonResponse
    {
        $client = $clientRepository->find($id);
        if (!$client) {
            return $this->json(['error' => 'Client not found'], 404);
        }
        $clientQuizzes = $clientQuizRepository->findBy(['client' => $client]);
        $result = [];
        foreach ($clientQuizzes as $clientQuiz) {
            $quiz = $clientQuiz->getQuiz();
            if (!$quiz) {
                continue; // Skip if quiz is not found
            }
            $result[] = [
                'clientQuizId' => $clientQuiz->getId(),
                'quizId' => $quiz->getId(),
                'quizTitle' => $quiz->getTitle(),
                'quizVersion' => $quiz->getVersion(),
                'clientQuizVersion' => $clientQuiz->getVersion(),
                'originalQuizVersion' => $clientQuiz->getOriginalQuizVersion(),
                'assignedAt' => $clientQuiz->getAssignedAt()?->format('Y-m-d H:i:s'),
                'status' => $clientQuiz->getStatus(),
                'score' => $clientQuiz->getScore(),
            ];
        }
        return $this->json($result);
    }
}