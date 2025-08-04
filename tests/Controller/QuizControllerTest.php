<?php

namespace App\Tests\Controller;

use App\Tests\AbstractKernelTestCase;

final class QuizControllerTest extends AbstractKernelTestCase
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

    public function testCreateQuiz()
    {
        $data = [
            "title" => "Sample Quiz",
            "description" => "A test quiz",
            "timeLimit" => 30,
            "passingScore" => 70
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("Sample Quiz", $response['title']);
        $this->assertEquals(30, $response['timeLimit']);
        $this->assertEquals(70, $response['passingScore']);
        $this->assertEquals('1.0.0', $response['version']);
    }

    public function testCreateQuizInvalid()
    {
        $data = [
            "description" => "Missing title"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('Title', $response['error']);
    }

    public function testGetQuizList()
    {
        $client = static::createClient();
        $client->request('GET', '/api/quizzes');
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
    }

    public function testShowQuiz()
    {
        // Create a quiz first
        $data = [
            "title" => "Show Quiz",
            "description" => "Show quiz description"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Show the quiz
        $client->request('GET', "/api/quizzes/$id");
        $this->assertResponseIsSuccessful();
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("Show Quiz", $quiz['title']);
        $this->assertEquals("Show quiz description", $quiz['description']);
    }

    public function testShowQuizNotFound()
    {
        $client = static::createClient();
        $client->request('GET', '/api/quizzes/999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testEditQuiz()
    {
        // Create a quiz
        $data = [
            "title" => "Quiz to Edit",
            "description" => "Edit me"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Edit the quiz
        $updateData = [
            "title" => "Quiz Edited",
            "description" => "Edited description",
            "timeLimit" => 45
        ];
        $client = $this->clientJsonRequest('PUT', "/api/quizzes/$id", $updateData, $client);
        $this->assertResponseIsSuccessful();
        $updated = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals("Quiz Edited", $updated['title']);
        $this->assertEquals("Edited description", $updated['description']);
        $this->assertEquals(45, $updated['timeLimit']);
    }

    public function testEditQuizInvalid()
    {
        // Create a quiz
        $data = [
            "title" => "Quiz to Edit Invalid"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Try to edit with invalid data
        $updateData = [
            "description" => "No title"
        ];
        $client = $this->clientJsonRequest('PUT', "/api/quizzes/$id", $updateData, $client);
        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('title', $response['error']);
    }

    public function testDeleteQuiz()
    {
        // Create a quiz
        $data = [
            "title" => "Quiz to Delete"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $response = json_decode($client->getResponse()->getContent(), true);
        $id = $response['id'] ?? null;
        $this->assertNotNull($id);

        // Delete the quiz
        $client->request('DELETE', "/api/quizzes/$id");
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);

        // Confirm it's gone
        $client->request('GET', "/api/quizzes/$id");
        $this->assertResponseStatusCodeSame(404);
    }

    public function testQuizVersioningOnQuestionAdd()
    {
        // Create a quiz
        $quizData = [
            "title" => "Versioned Quiz"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $quizData);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $quizId = $quiz['id'] ?? null;
        $this->assertNotNull($quizId);

        // Create a question
        $questionData = [
            "text" => "Versioned Question",
            "type" => "single_choice",
            "options" => ["A", "B"],
            "correctAnswer" => ["A"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $questionData, $client);
        $question = json_decode($client->getResponse()->getContent(), true);
        $questionId = $question['id'] ?? null;
        $this->assertNotNull($questionId);

        // Add question to quiz (should create new version)
        $client->request('POST', "/api/quizzes/$quizId/questions/add/$questionId");
        $this->assertResponseIsSuccessful();
        $result = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('newQuizId', $result);
        $newQuizId = $result['newQuizId'];
        $this->assertNotEquals($quizId, $newQuizId);

        // Check version incremented
        $client->request('GET', "/api/quizzes/$newQuizId");
        $quizNew = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals(1, $quizNew['questionCount']);
        $this->assertNotEquals($quiz['version'], $quizNew['version']);
    }

    public function testQuizVersioningOnQuestionRemove()
    {
        // Create a quiz
        $quizData = [
            "title" => "Quiz Remove Q"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $quizData);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $quizId = $quiz['id'] ?? null;
        $this->assertNotNull($quizId);

        // Create a question
        $questionData = [
            "text" => "To Remove",
            "type" => "single_choice",
            "options" => ["A", "B"],
            "correctAnswer" => ["A"]
        ];
        $client = $this->clientJsonRequest('POST', '/api/questions', $questionData, $client);
        $question = json_decode($client->getResponse()->getContent(), true);
        $questionId = $question['id'] ?? null;
        $this->assertNotNull($questionId);

        // Add question to quiz
        $client->request('POST', "/api/quizzes/$quizId/questions/add/$questionId");
        $result = json_decode($client->getResponse()->getContent(), true);
        $newQuizId = $result['newQuizId'];

        // Remove question (should create new version)
        $client->request('POST', "/api/quizzes/$newQuizId/questions/remove/$questionId");
        $this->assertResponseIsSuccessful();
        $result = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('newQuizId', $result);
        $removedQuizId = $result['newQuizId'];
        $this->assertNotEquals($newQuizId, $removedQuizId);

        // Check question count is 0
        $client->request('GET', "/api/quizzes/$removedQuizId");
        $quizRemoved = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals(0, $quizRemoved['questionCount']);
    }

    public function testQuizPublishUnpublish()
    {
        // Create a quiz
        $data = [
            "title" => "Quiz Publish"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $id = $quiz['id'] ?? null;
        $this->assertNotNull($id);

        // Publish
        $client->request('POST', "/api/quizzes/$id/publish");
        $this->assertResponseIsSuccessful();
        $client->request('GET', "/api/quizzes/$id");
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($quiz['isPublished']);

        // Unpublish
        $client->request('POST', "/api/quizzes/$id/unpublish");
        $this->assertResponseIsSuccessful();
        $client->request('GET', "/api/quizzes/$id");
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($quiz['isPublished']);
    }

    public function testQuizHistory()
    {
        // Create a quiz
        $data = [
            "title" => "Quiz History"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $data);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $id = $quiz['id'] ?? null;
        $this->assertNotNull($id);

        // Create a new version
        $versionData = [
            "version_type" => "minor",
            "change_description" => "Minor update"
        ];
        $client = $this->clientJsonRequest('POST', "/api/quizzes/$id/version/new", $versionData, $client);
        $this->assertResponseStatusCodeSame(201);

        // Get history
        $client->request('GET', "/api/quizzes/history/$id");
        $this->assertResponseIsSuccessful();
        $history = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('versions', $history);
        $this->assertGreaterThanOrEqual(2, count($history['versions']));
    }

    public function testAssignQuizToClient()
    {
        // Create a quiz
        $quizData = [
            "title" => "Quiz Assign"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $quizData);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $quizId = $quiz['id'] ?? null;
        $this->assertNotNull($quizId);

        // Create a client
        $clientData = [
            "name" => "Test Client",
            "email" => "testclient" . uniqid() . "@example.com"
        ];
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($clientData)
        );
        $clientResp = json_decode($client->getResponse()->getContent(), true);
        $clientId = $clientResp['id'] ?? null;
        $this->assertNotNull($clientId);

        // Assign quiz to client
        $client->request('POST', "/api/quizzes/assign/$quizId/client/$clientId");
        $this->assertResponseStatusCodeSame(201);
        $assignResp = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($assignResp['success']);
        $this->assertEquals($quizId, $assignResp['clientQuiz']['quiz']['id']);
        $this->assertEquals($clientId, $assignResp['clientQuiz']['client']['id']);
        $this->assertEquals('1.0.0', $assignResp['clientQuiz']['clientQuizVersion']);
    }

    public function testAssignQuizToClientWithVersion()
    {
        // Create a quiz
        $quizData = [
            "title" => "Quiz Assign Version"
        ];
        $client = $this->clientJsonRequest('POST', '/api/quizzes', $quizData);
        $quiz = json_decode($client->getResponse()->getContent(), true);
        $quizId = $quiz['id'] ?? null;
        $this->assertNotNull($quizId);

        // Create a new version
        $versionData = [
            "version_type" => "minor",
            "change_description" => "Minor update for assign"
        ];
        $client = $this->clientJsonRequest('POST', "/api/quizzes/$quizId/version/new", $versionData, $client);
        $newQuiz = json_decode($client->getResponse()->getContent(), true);
        $newVersion = $newQuiz['version'] ?? null;
        $this->assertNotNull($newVersion);

        // Create a client
        $clientData = [
            "name" => "Test Client 2",
            "email" => "testclient2" . uniqid('', true) . "@example.com"
        ];
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($clientData)
        );
        $clientResp = json_decode($client->getResponse()->getContent(), true);
        $clientId = $clientResp['id'] ?? null;
        $this->assertNotNull($clientId);

        // Assign quiz to client with version
        $client->request('POST', "/api/quizzes/assign/$quizId/client/$clientId/$newVersion");
        $this->assertResponseStatusCodeSame(201);
        $assignResp = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($assignResp['success']);
        $this->assertEquals($newVersion, $assignResp['clientQuiz']['quiz']['version']);
    }

    public function testAssignQuizToClientNotFound()
    {
        $client = static::createClient();
        $client->request('POST', '/api/quizzes/assign/999999/client/999999');
        $this->assertResponseStatusCodeSame(404);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('not found', $response['error']);
    }
}

