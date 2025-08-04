<?php

namespace App\Service;

use App\Entity\Client;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling Client-related business logic.
 */
class ClientService
{
    private EntityManagerInterface $entityManager;
    private ClientRepository $clientRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        ClientRepository $clientRepository
    ) {
        $this->entityManager = $entityManager;
        $this->clientRepository = $clientRepository;
    }

    /**
     * Get all clients.
     * 
     * @return Client[] Array of clients
     */
    public function getAllClients(): array
    {
        // Returns all clients ordered by name for consistent UI display
        return $this->clientRepository->findAllOrderedByName();
    }

    /**
     * Get a client by ID.
     * 
     * @param int $id The client ID
     * @return Client The client
     * @throws NotFoundHttpException If the client is not found
     */
    public function getClientById(int $id): Client
    {
        $client = $this->clientRepository->find($id);
        if (!$client) {
            throw new NotFoundHttpException(sprintf('Client with ID %d not found', $id));
        }
        return $client;
    }

    /**
     * Create a new client.
     * 
     * @param Client $client The client to create
     * @return Client The created client
     */
    public function createClient(Client $client): Client
    {
        $this->clientRepository->save($client, true);
        
        return $client;
    }

    /**
     * Update an existing client.
     * 
     * @param Client $client The client to update
     * @return Client The updated client
     */
    public function updateClient(Client $client): Client
    {
        $this->clientRepository->save($client, true);
        
        return $client;
    }

    /**
     * Delete a client.
     * 
     * @param Client $client The client to delete
     */
    public function deleteClient(Client $client): void
    {
        $this->clientRepository->remove($client, true);
    }

    /**
     * Find a client by email.
     * 
     * @param string $email The client email
     * @return Client|null The client or null if not found
     */
    public function findClientByEmail(string $email): ?Client
    {
        return $this->clientRepository->findOneBy(['email' => $email]);
    }

    /**
     * Search clients by term.
     * 
     * @param string $term The search term
     * @return Client[] Matching clients
     */
    public function searchClients(string $term): array
    {
        return $this->clientRepository->searchByTerm($term);
    }

    /**
     * Get clients with their quiz count.
     * 
     * @return array Array of clients with quiz count
     */
    public function getClientsWithQuizCount(): array
    {
        return $this->clientRepository->findWithQuizCount();
    }

    /**
     * Find clients with no assigned quizzes.
     * 
     * @return Client[] Clients with no quizzes
     */
    public function getClientsWithNoQuizzes(): array
    {
        return $this->clientRepository->findWithNoQuizzes();
    }

    /**
     * Find clients with upcoming deadlines.
     * 
     * @param int $days Number of days to look ahead
     * @return array Clients with upcoming deadlines
     */
    public function getClientsWithUpcomingDeadlines(int $days = 7): array
    {
        // This requires joining with ClientQuiz and filtering by deadline
        // We'll implement this in the ClientQuizService instead
        return [];
    }

    /**
     * Find clients by filters.
     * 
     * @param array $criteria Filtering criteria
     * @return Client[] Filtered clients
     */
    public function getClientsByFilters(array $criteria): array
    {
        return $this->clientRepository->findByFilters($criteria);
    }

    /**
     * Check if a client email is already in use.
     * 
     * @param string $email The email to check
     * @param int|null $excludeClientId Client ID to exclude from the check (for updates)
     * @return bool True if the email is already in use
     */
    public function isEmailInUse(string $email, ?int $excludeClientId = null): bool
    {
        $client = $this->findClientByEmail($email);
        
        if (!$client) {
            return false;
        }
        
        if ($excludeClientId !== null && $client->getId() === $excludeClientId) {
            return false;
        }
        
        return true;
    }
}