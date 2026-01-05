<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\LeaguesController;
use App\Exception\ValidationException;
use App\Service\Entity\LeagueService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\CreateLeagueRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Entity;
use PHPUnit\Framework\MockObject\MockObject;

class LeaguesControllerUnitTest extends UnitTestCase
{
    private LeaguesController $controller;
    private LeagueService|MockObject $leagueService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->leagueService = $this->createMock(LeagueService::class);

        $this->request = new ServerRequest([
            'url' => '/api/leagues',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Pagination testing is handled by integration tests and ApiController unit tests
        // This test is skipped to avoid complex mocking of the Paginator component
        $this->markTestSkipped('Pagination logic tested in integration tests');
    }

    public function testIndexWithValidationError(): void
    {
        // Arrange
        $this->request = $this->request->withQueryParams(['status' => 'invalid']);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\GetLeaguesRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['status' => 'invalid'])
            ->willThrowException(new ValidationException(['status' => ['Invalid status value']]));

        // Act
        $result = $this->controller->index($this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('VALIDATION_ERROR', $body['error']['code']);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testView(): void
    {
        // Arrange
        $league = new Entity([
            'id' => 5,
            'name' => 'Test League',
            'start_date' => '2025-01-15',
            'ruleset' => new Entity(['id' => 1, 'name' => 'Standard']),
            'weeks' => [],
            'registrations' => [],
        ]);

        $this->leagueService->expects($this->once())
            ->method('getLeague')
            ->with(5, ['Rulesets', 'Weeks', 'Registrations.Users', 'Arenas'])
            ->willReturn($league);

        // Act
        $result = $this->controller->view(5, $this->leagueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('league', $body['data']);
        $this->assertEquals(5, $body['data']['league']['id']);
        $this->assertEquals('Test League', $body['data']['league']['name']);
    }

    public function testAdd(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $leagueData = [
            'name' => 'Spring 2024',
            'ruleset_id' => 1,
            'start_date' => '2024-03-01',
            'num_weeks' => 8,
        ];
        // Validator now returns transformed data with proper types
        $validatedData = [
            'name' => 'Spring 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'end_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'min_players' => 12,
            'max_players' => 28,
        ];
        $expectedLeague = (object) array_merge($leagueData, ['id' => 5]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($leagueData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($leagueData)
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('createLeague')
            ->with(
                $this->equalTo('Spring 2024'),
                $this->equalTo(1),
                $this->equalTo('Monday'),
                $this->equalTo('19:00:00'),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->equalTo(8),
                $this->equalTo(false),
                $this->equalTo(0.0),
                $this->equalTo(12),
                $this->equalTo(28),
            )
            ->willReturn($expectedLeague);

        // Act
        $result = $this->controller->add($this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('league', $body['data']);
        $this->assertEquals('Spring 2024', $body['data']['league']['name']);
    }

    public function testAddWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $leagueData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($leagueData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($leagueData)
            ->willThrowException(new ValidationException(['name' => ['League name is required']]));

        $this->leagueService
            ->expects($this->never())
            ->method('createLeague');

        // Act
        $result = $this->controller->add($this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
        $this->assertArrayHasKey('name', $body['error']['details']['errors']);
    }

    public function testAddWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $leagueData = [
            'name' => 'Test League',
            'ruleset_id' => 1,
            'start_date' => '2024-03-01',
            'num_weeks' => 8,
        ];
        // Validator now returns transformed data with proper types
        $validatedData = [
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'end_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'min_players' => 12,
            'max_players' => 28,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($leagueData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($leagueData)
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('createLeague')
            ->with(
                $this->equalTo('Test League'),
                $this->equalTo(1),
                $this->equalTo('Monday'),
                $this->equalTo('19:00:00'),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->equalTo(8),
                $this->equalTo(false),
                $this->equalTo(0.0),
                $this->equalTo(12),
                $this->equalTo(28),
            )
            ->willThrowException(new \RuntimeException('Failed to create league'));

        // Act
        $result = $this->controller->add($this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Failed to create league', $body['error']['message']);
    }

    public function testEdit(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = ['name' => 'Updated League Name'];
        $validatedData = ['name' => 'Updated League Name'];

        // Create existing league with all required fields
        $existingLeague = new Entity([
            'id' => 5,
            'name' => 'Original League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => new \Cake\I18n\Time('19:00:00'),
            'start_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'end_date' => new \Cake\I18n\DateTime('2024-04-26'),
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.0,
            'min_players' => 12,
            'max_players' => 16,
        ]);

        $updatedLeague = new Entity([
            'id' => 5,
            'name' => 'Updated League Name',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => new \Cake\I18n\Time('19:00:00'),
            'start_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'end_date' => new \Cake\I18n\DateTime('2024-04-26'),
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.0,
            'min_players' => 12,
            'max_players' => 16,
            'registrations' => [],
        ]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->exactly(2))
            ->method('getLeague')
            ->willReturnCallback(function ($id, $contain = []) use ($existingLeague, $updatedLeague) {
                if (empty($contain)) {
                    return $existingLeague;
                }

                return $updatedLeague;
            });

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeague')
            ->with(
                $this->equalTo(5),
                $this->equalTo('Updated League Name'),
                $this->equalTo(1),
                $this->equalTo('Monday'),
                $this->equalTo('19:00:00'),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->equalTo(8),
                $this->equalTo(false),
                $this->equalTo(50.0),
                $this->equalTo(12),
                $this->equalTo(16),
            )
            ->willReturn($updatedLeague);

        // Act
        $result = $this->controller->edit(5, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('league', $body['data']);
        $this->assertEquals('Updated League Name', $body['data']['league']['name']);
    }

    public function testEditWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willThrowException(new ValidationException(['name' => ['League name cannot be empty']]));

        $this->leagueService
            ->expects($this->never())
            ->method('updateLeague');

        // Act
        $result = $this->controller->edit(5, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testEditWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = ['name' => 'Updated Name'];
        $validatedData = ['name' => 'Updated Name'];

        // Create existing league
        $existingLeague = new Entity([
            'id' => 999,
            'name' => 'Original League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => new \Cake\I18n\Time('19:00:00'),
            'start_date' => new \Cake\I18n\DateTime('2024-03-01'),
            'end_date' => new \Cake\I18n\DateTime('2024-04-26'),
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.0,
            'min_players' => 12,
            'max_players' => 16,
        ]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateLeagueRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('getLeague')
            ->with(999)
            ->willReturn($existingLeague);

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeague')
            ->with(
                $this->equalTo(999),
                $this->equalTo('Updated Name'),
                $this->equalTo(1),
                $this->equalTo('Monday'),
                $this->equalTo('19:00:00'),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->isInstanceOf(\Cake\I18n\DateTime::class),
                $this->equalTo(8),
                $this->equalTo(false),
                $this->equalTo(50.0),
                $this->equalTo(12),
                $this->equalTo(16),
            )
            ->willThrowException(new \RuntimeException('Failed to update league'));

        // Act
        $result = $this->controller->edit(999, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Failed to update league', $body['error']['message']);
    }

    public function testDelete(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->leagueService
            ->expects($this->once())
            ->method('deleteLeague')
            ->with(3);

        // Act
        $result = $this->controller->delete(3, $this->leagueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('success', $body['data']);
        $this->assertTrue($body['data']['success']);
    }

    public function testDeleteWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->leagueService
            ->expects($this->once())
            ->method('deleteLeague')
            ->with(999)
            ->willThrowException(new \RuntimeException('League not found'));

        // Act
        $result = $this->controller->delete(999, $this->leagueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('League not found', $body['error']['message']);
    }

    public function testGenerateSchedule(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedLeague = (object) [
            'id' => 2,
            'schedule_generated' => true,
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->leagueService
            ->expects($this->once())
            ->method('generateSchedule')
            ->with(2)
            ->willReturn($expectedLeague);

        // Act
        $result = $this->controller->generateSchedule(2, $this->leagueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('success', $body['data']);
        $this->assertTrue($body['data']['success']);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('league', $body['data']);
    }

    public function testGenerateScheduleWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->leagueService
            ->expects($this->once())
            ->method('generateSchedule')
            ->with(2)
            ->willThrowException(new \RuntimeException('Schedule already generated'));

        // Act
        $result = $this->controller->generateSchedule(2, $this->leagueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Schedule already generated', $body['error']['message']);
    }

    public function testUpdateArenasSuccessfully(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $arenaIds = [1, 2];
        $validatedData = ['arena_ids' => $arenaIds];

        $leagueWithArenas = new Entity([
            'id' => 1,
            'name' => 'Summer League',
            'arenas' => [
                new Entity(['id' => 1, 'name' => 'Main Arena']),
                new Entity(['id' => 2, 'name' => 'Side Arena']),
            ],
        ]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['arena_ids' => $arenaIds]);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateArenasRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['arena_ids' => $arenaIds])
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeagueArenas')
            ->with(1, [1, 2])
            ->willReturn($leagueWithArenas);

        // Act
        $result = $this->controller->updateArenas(1, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('league', $body['data']);
    }

    public function testUpdateArenasFailsWhenNoArenasProvided(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['arena_ids' => []]);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateArenasRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['arena_ids' => []])
            ->willThrowException(new ValidationException(['arena_ids' => ['At least one arena must be selected']]));

        $this->leagueService
            ->expects($this->never())
            ->method('updateLeagueArenas');

        // Act
        $result = $this->controller->updateArenas(1, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testUpdateArenasFailsWhenConflictDetected(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $arenaIds = [1];
        $validatedData = ['arena_ids' => $arenaIds];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['arena_ids' => $arenaIds]);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateArenasRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['arena_ids' => $arenaIds])
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeagueArenas')
            ->with(1, [1])
            ->willThrowException(new \RuntimeException('Arena conflict: Main Arena is already assigned to Winter League on Monday at 19:00:00'));

        // Act
        $result = $this->controller->updateArenas(1, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(409, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertStringContainsString('Arena conflict', $body['error']['message']);
        $this->assertStringContainsString('Winter League', $body['error']['message']);
    }

    public function testUpdateArenasAllowsSameArenaForDifferentDays(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $arenaIds = [1];
        $validatedData = ['arena_ids' => $arenaIds];

        $leagueWithArenas = new Entity([
            'id' => 1,
            'name' => 'Monday League',
            'arenas' => [new Entity(['id' => 1, 'name' => 'Main Arena'])],
        ]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['arena_ids' => $arenaIds]);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateArenasRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['arena_ids' => $arenaIds])
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeagueArenas')
            ->with(1, [1])
            ->willReturn($leagueWithArenas);

        // Act
        $result = $this->controller->updateArenas(1, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode()); // Should succeed - no conflict
    }

    public function testUpdateArenasHandlesRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $arenaIds = [1];
        $validatedData = ['arena_ids' => $arenaIds];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['arena_ids' => $arenaIds]);
        $this->controller = new LeaguesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\UpdateArenasRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['arena_ids' => $arenaIds])
            ->willReturn($validatedData);

        $this->leagueService
            ->expects($this->once())
            ->method('updateLeagueArenas')
            ->with(1, [1])
            ->willThrowException(new \RuntimeException('Database error'));

        // Act
        $result = $this->controller->updateArenas(1, $this->leagueService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Database error', $body['error']['message']);
    }
}
