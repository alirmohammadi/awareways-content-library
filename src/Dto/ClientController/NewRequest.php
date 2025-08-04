<?php
namespace App\Dto\ClientController;

use App\Entity\Client;
use App\Validator\ClientValidator;

/**
 * DTO for creating a new client.
 */
class NewRequest
{
    /** @var string Client name */
    public string $name;

    /** @var string Client email */
    public string $email;

    /** @var string|null Company name */
    public ?string $company = null;

    /** @var string|null Phone number */
    public ?string $phone = null;

    /** @var string|null Notes */
    public ?string $notes = null;

    /**
     * Create a new instance from an array of data.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->name = $data['name'] ?? '';
        $dto->email = $data['email'] ?? '';
        $dto->company = $data['company'] ?? null;
        $dto->phone = $data['phone'] ?? null;
        $dto->notes = $data['notes'] ?? null;
        return $dto;
    }

    /**
     * Validate the DTO using the given validator.
     */
    public function validate(ClientValidator $validator): ?string
    {
        return $validator->validate($this);
    }

    /**
     * Convert the DTO to an entity.
     */
    public function toEntity(): Client
    {
        $client = new Client();
        $client->setName($this->name);
        $client->setEmail($this->email);
        $client->setCompany($this->company);
        $client->setPhone($this->phone);
        $client->setNotes($this->notes);
        return $client;
    }
}
