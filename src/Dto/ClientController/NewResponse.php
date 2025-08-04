<?php
namespace App\Dto\ClientController;

use App\Entity\Client;

/**
 * DTO for response after creating a client.
 */
class NewResponse
{
    /** @var int Client ID */
    public int $id;

    /** @var string Client name */
    public string $name;

    /** @var string Client email */
    public string $email;

    /** @var string|null Company name */
    public ?string $company;

    /** @var string|null Phone number */
    public ?string $phone;

    /** @var string|null Notes */
    public ?string $notes;

    /** @var string|null Creation date (Y-m-d H:i:s) */
    public ?string $createdAt;

    public static function fromEntity(Client $client): self
    {
        $dto = new self();
        $dto->id = $client->getId();
        $dto->name = $client->getName();
        $dto->email = $client->getEmail();
        $dto->company = $client->getCompany();
        $dto->phone = $client->getPhone();
        $dto->notes = $client->getNotes();
        $dto->createdAt = $client->getCreatedAt()?->format('Y-m-d H:i:s');
        return $dto;
    }
}
