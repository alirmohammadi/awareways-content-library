<?php

namespace App\Tests\Controller;

use App\Tests\AbstractKernelTestCase;

final class QuestionControllerTest extends AbstractKernelTestCase
{
    private function clientJsonRequest($method, $uri, $data = null, $client = null)
    {
        if (!$client) {
            $client = static::createClient();
        }
        $client->request(
            $method,
            $uri,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $data ? json_encode($data) : null
        );
        return $client;
    }

    public function testCreateSingleChoiceQuestion()
    {
        $data = [
            "text" => "What is the capital of France?",
            "type" => "single_choice",
            "options" => ["Paris", "London", "Berlin"],
            "correctAnswer" => ["Paris"],
            "explanation" => "Paris is the capital of France.",
            "difficulty" => 2
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("single_choice", $response['type']);
        $this->assertEquals(["Paris"], $response['correctAnswer']);
    }

    public function testCreateMultipleChoiceQuestion()
    {
        $data = [
            "text" => "Which of the following are programming languages?",
            "type" => "multiple_choice",
            "options" => ["Python", "HTML", "JavaScript", "CSS"],
            "correctAnswer" => ["Python", "JavaScript"],
            "explanation" => "Python and JavaScript are programming languages.",
            "difficulty" => 3
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("multiple_choice", $response['type']);
        $this->assertEquals(["Python", "JavaScript"], $response['correctAnswer']);
    }

    public function testCreateTrueFalseQuestion()
    {
        $data = [
            "text" => "The sky is blue.",
            "type" => "true_false",
            "options" => [],
            "correctAnswer" => ["True"],
            "explanation" => "On a clear day, the sky appears blue.",
            "difficulty" => 1
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("true_false", $response['type']);
        $this->assertEquals(["True"], $response['correctAnswer']);

        $this->assertEquals(["True", "False"], $response['options']);
    }

    public function testCreateDragDropQuestion()
    {
        $data = [
            "text" => "Match the leader to their country.",
            "type" => "drag_drop",
            "options" => [
                "topics" => ["France", "United Kingdom", "Germany"],
                "terms" => ["Napoleon Bonaparte", "Winston Churchill", "Otto von Bismarck"]
            ],
            "correctAnswer" => [
                "Napoleon Bonaparte" => "France",
                "Winston Churchill" => "United Kingdom",
                "Otto von Bismarck" => "Germany"
            ],
            "explanation" => "Each leader is matched to their country.",
            "difficulty" => 4
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("drag_drop", $response['type']);
        $this->assertArrayHasKey("topics", $response['options']);
        $this->assertArrayHasKey("terms", $response['options']);
        $this->assertArrayHasKey("Napoleon Bonaparte", $response['correctAnswer']);
    }

    public function testCreateSingleChoiceInvalid()
    {
        // Only one option
        $data = [
            "text" => "Invalid single choice",
            "type" => "single_choice",
            "options" => ["Paris"],
            "correctAnswer" => ["Paris"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('at least 2 options', $response['error']);
    }

    public function testCreateMultipleChoiceInvalid()
    {
        // Correct answer not in options
        $data = [
            "text" => "Invalid multiple choice",
            "type" => "multiple_choice",
            "options" => ["Python", "HTML"],
            "correctAnswer" => ["JavaScript"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('must be among the options', $response['error']);
    }

    public function testCreateTrueFalseInvalid()
    {
        // Wrong correct answer
        $data = [
            "text" => "Invalid true/false",
            "type" => "true_false",
            "options" => [],
            "correctAnswer" => ["Maybe"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('Correct answer for True/False', $response['error']);
    }

    public function testCreateDragDropInvalid()
    {
        // Missing topics
        $data = [
            "text" => "Invalid drag drop",
            "type" => "drag_drop",
            "options" => [
                "terms" => ["Napoleon Bonaparte"]
            ],
            "correctAnswer" => []
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('must have "topics" and "terms"', $response['error']);
    }

    public function testGetQuestionsList()
    {
        $client = static::createClient();
        $client->request('GET', '/api/questions');
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
    }

    public function testUpdateQuestion()
    {
        $client = static::createClient();

        // First, create a question
        $data = [
            "text" => "To be updated",
            "type" => "single_choice",
            "options" => ["A", "B"],
            "correctAnswer" => ["A"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data, $client);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Now, update it
        $updateData = [
            "text" => "Updated text",
            "options" => ["A", "B", "C"],
            "correctAnswer" => ["B"]
        ];
        $client = $this->clientJsonRequest('PUT', "/api/questions/$id", $updateData, $client);
        $this->assertResponseIsSuccessful();
        $updated = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("Updated text", $updated['text']);
        $this->assertEquals(["B"], $updated['correctAnswer']);
    }

    public function testDeleteQuestion()
    {
        $client = static::createClient();

        // First, create a question
        $data = [
            "text" => "To be deleted",
            "type" => "single_choice",
            "options" => ["A", "B"],
            "correctAnswer" => ["A"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $data, $client);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Now, delete it
        $client->request('DELETE', "/api/questions/$id");
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);

        // Confirm it's gone
        $client->request('GET', "/api/questions/$id");
        $this->assertResponseStatusCodeSame(404);
    }
}
