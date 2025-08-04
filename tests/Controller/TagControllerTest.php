<?php

namespace App\Tests\Controller;

use App\Entity\Tag;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TagControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $tagRepository;
    private string $path = '/api/tags';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->tagRepository = $this->manager->getRepository(Tag::class);

        foreach ($this->tagRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    private function clientJsonRequest($method, $uri, $data = null)
    {
        $this->client->request(
            $method,
            $uri,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $data ? json_encode($data) : null
        );
        return $this->client;
    }

    public function testIndex(): void
    {
        $this->client->request('GET', $this->path);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
    }

    public function testNew(): void
    {
        $data = [
            'name' => 'Test Tag',
        ];
        $this->clientJsonRequest('POST', $this->path, $data);
        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $tag = $this->tagRepository->findOneBy(['name' => 'Test Tag']);
        $this->assertNotNull($tag);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($tag->getId(), $response['id']);
        $this->assertSame($tag->getName(), $response['name']);
    }

    public function testNewInvalid(): void
    {
        $data = [
            'name' => '',
        ];
        $this->clientJsonRequest('POST', $this->path, $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $response);
    }

    public function testShow(): void
    {
        $tag = new Tag();
        $tag->setName('Test Tag');
        $this->manager->persist($tag);
        $this->manager->flush();

        $this->client->request('GET', $this->path . '/' . $tag->getId());
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($tag->getId(), $response['id']);
        $this->assertSame($tag->getName(), $response['name']);
        $this->assertIsArray($response['questions']);
    }

    public function testEdit(): void
    {
        $tag = new Tag();
        $tag->setName('Original Tag');
        $this->manager->persist($tag);
        $this->manager->flush();

        $data = [
            'name' => 'Updated Tag',
        ];
        $this->clientJsonRequest('PUT', $this->path . '/' . $tag->getId(), $data);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $this->manager->refresh($tag);
        $this->assertSame('Updated Tag', $tag->getName());

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($tag->getId(), $response['id']);
        $this->assertSame($tag->getName(), $response['name']);
    }

    public function testEditInvalid(): void
    {
        $tag = new Tag();
        $tag->setName('Original Tag');
        $this->manager->persist($tag);
        $this->manager->flush();

        $data = [
            'name' => '',
        ];
        $this->clientJsonRequest('PUT', $this->path . '/' . $tag->getId(), $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $response);
    }

    public function testDelete(): void
    {
        $tag = new Tag();
        $tag->setName('Tag to Delete');
        $this->manager->persist($tag);
        $this->manager->flush();

        $tagId = $tag->getId(); // Store id before removal

        $this->client->request('DELETE', $this->path . '/' . $tagId);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $this->assertNull($this->tagRepository->find($tagId));

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }
}
