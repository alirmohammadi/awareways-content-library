<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CategoryControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $categoryRepository;
    private string $path = '/api/categories';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->categoryRepository = $this->manager->getRepository(Category::class);

        foreach ($this->categoryRepository->findAll() as $object) {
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
            'name' => 'Test Category',
        ];
        $this->clientJsonRequest('POST', $this->path, $data);
        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $category = $this->categoryRepository->findOneBy(['name' => 'Test Category']);
        $this->assertNotNull($category);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($category->getId(), $response['id']);
        $this->assertSame($category->getName(), $response['name']);
    }

    public function testNewInvalid(): void
    {
        $data = [
            'name' => '',
        ];
        $this->clientJsonRequest('POST', $this->path, $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue(is_array($response), 'Response is not an array');
        $this->assertArrayHasKey('error', (array)$response);
    }

    public function testShow(): void
    {
        $category = new Category();
        $category->setName('Test Category');
        $this->manager->persist($category);
        $this->manager->flush();

        $this->client->request('GET', $this->path . '/' . $category->getId());
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($category->getId(), $response['id']);
        $this->assertSame($category->getName(), $response['name']);
        $this->assertIsArray($response['questions']);
    }

    public function testShowNotFound(): void
    {
        $this->client->request('GET', $this->path . '/999999');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testEdit(): void
    {
        $category = new Category();
        $category->setName('Original Category');
        $this->manager->persist($category);
        $this->manager->flush();

        $data = [
            'name' => 'Updated Category',
        ];
        $this->clientJsonRequest('PUT', $this->path . '/' . $category->getId(), $data);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $this->manager->refresh($category);
        $this->assertSame('Updated Category', $category->getName());

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($category->getId(), $response['id']);
        $this->assertSame($category->getName(), $response['name']);
    }

    public function testEditInvalid(): void
    {
        $category = new Category();
        $category->setName('Original Category');
        $this->manager->persist($category);
        $this->manager->flush();

        $data = [
            'name' => '',
        ];
        $this->clientJsonRequest('PUT', $this->path . '/' . $category->getId(), $data);
        $this->assertResponseStatusCodeSame(400);
        $responseContent = $this->client->getResponse()->getContent();
        $response = json_decode($responseContent, true);

        // Debug: If response is not array, print it for easier troubleshooting
        if (!is_array($response)) {
            $this->fail('Response is not an array. Raw response: ' . $responseContent);
        }
        $this->assertArrayHasKey('error', $response);
    }

    public function testEditNotFound(): void
    {
        $data = [
            'name' => 'Does Not Exist',
        ];
        $this->clientJsonRequest('PUT', $this->path . '/999999', $data);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testDelete(): void
    {
        $category = new Category();
        $category->setName('Category to Delete');
        $this->manager->persist($category);
        $this->manager->flush();

        $categoryId = $category->getId();

        $this->client->request('DELETE', $this->path . '/' . $categoryId);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $this->assertNull($this->categoryRepository->find($categoryId));

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }

    public function testDeleteNotFound(): void
    {
        $this->client->request('DELETE', $this->path . '/999999');
        $this->assertResponseStatusCodeSame(404);
    }
}