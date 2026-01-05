<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\TournamentsController;
use App\Service\Entity\TournamentService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\CreateTournamentRequest;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Entity;
use Cake\ORM\Table;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionClass;

class TournamentsControllerUnitTest extends UnitTestCase
{
    private TournamentsController $controller;
    private TournamentService|MockObject $tournamentService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tournamentService = $this->createMock(TournamentService::class);

        $this->request = new ServerRequest([
            'url' => '/api/tournaments',
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $this->controller = new TournamentsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testCreateTournamentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $requestData = ['max_participants' => 16];
        $validatedData = ['max_participants' => 16];

        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new TournamentsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
        $this->setIdentityAttribute($this->controller, $user);

        $expectedTournament = (object) [
            'id' => 1,
            'league_id' => 1,
            'max_participants' => 16,
            'status' => 'pending',
        ];

        $validator = $this->createMock(CreateTournamentRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->tournamentService
            ->expects($this->once())
            ->method('createTournament')
            ->with(1, ...$validatedData)
            ->willReturn($expectedTournament);

        // Act
        $result = $this->controller->create(1, $this->tournamentService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('tournament', $body['data']);
    }

    public function testCreateTournamentRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        $validator = $this->createMock(CreateTournamentRequest::class);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->create(1, $this->tournamentService, $validator);
    }

    public function testCreateTournamentWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $requestData = ['max_participants' => 'invalid'];
        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new TournamentsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
        $this->setIdentityAttribute($this->controller, $user);

        $validator = $this->createMock(CreateTournamentRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new \App\Exception\ValidationException(['max_participants' => ['Max participants must be an integer']]));

        $this->tournamentService
            ->expects($this->never())
            ->method('createTournament');

        // Act
        $result = $this->controller->create(1, $this->tournamentService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testCreateTournamentWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $requestData = ['max_participants' => 16];
        $validatedData = ['max_participants' => 16];
        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new TournamentsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
        $this->setIdentityAttribute($this->controller, $user);

        $validator = $this->createMock(CreateTournamentRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->tournamentService
            ->expects($this->once())
            ->method('createTournament')
            ->with(1, ...$validatedData)
            ->willThrowException(new \RuntimeException('League not found'));

        // Act
        $result = $this->controller->create(1, $this->tournamentService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertStringContainsString('League not found', $body['error']['message']);
    }

    public function testCreateTournamentReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $requestData = ['max_participants' => 16];
        $validatedData = ['max_participants' => 16];
        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new TournamentsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
        $this->setIdentityAttribute($this->controller, $user);

        $validator = $this->createMock(CreateTournamentRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->tournamentService
            ->expects($this->once())
            ->method('createTournament')
            ->with(1, ...$validatedData)
            ->willThrowException(new \Exception('Not enough participants'));

        // Act
        $result = $this->controller->create(1, $this->tournamentService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('Not enough participants', $body['error']['message']);
    }

    public function testViewTournamentSuccess(): void
    {
        // Arrange
        $mockTournament = new Entity(['id' => 1, 'status' => 'pending']);

        $tournamentsTable = $this->createMock(Table::class);
        $tournamentsTable
            ->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($mockTournament);

        $this->injectMockedTable($this->controller, 'Tournaments', $tournamentsTable);

        // Act
        $result = $this->controller->view(1);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('tournament', $body['data']);
    }

    public function testViewTournamentReturnsErrorOnNotFound(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);
        $tournamentsTable
            ->expects($this->once())
            ->method('get')
            ->with(999, $this->anything())
            ->willThrowException(new \Exception('Tournament not found'));

        $this->injectMockedTable($this->controller, 'Tournaments', $tournamentsTable);

        // Act
        $result = $this->controller->view(999);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(404, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('code', $body['error']);
    }

    public function testGenerateBracketSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $expectedBracket = [
            (object) ['id' => 1, 'bracket_type' => 'winners', 'round_number' => 1],
        ];

        $this->tournamentService
            ->expects($this->once())
            ->method('generateBracket')
            ->with(1)
            ->willReturn($expectedBracket);

        // Act
        $result = $this->controller->generateBracket(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('bracket', $body['data']);
    }

    public function testGenerateBracketRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->generateBracket(1, $this->tournamentService);
    }

    public function testGenerateBracketReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $this->setIdentityAttribute($this->controller, $user);

        $this->tournamentService
            ->expects($this->once())
            ->method('generateBracket')
            ->with(1)
            ->willThrowException(new \Exception('Bracket already generated'));

        // Act
        $result = $this->controller->generateBracket(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('code', $body['error']);
    }

    public function testStartTournamentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $expectedTournament = (object) ['id' => 1, 'status' => 'in_progress'];

        $this->tournamentService
            ->expects($this->once())
            ->method('startTournament')
            ->with(1)
            ->willReturn($expectedTournament);

        // Act
        $result = $this->controller->start(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('tournament', $body['data']);
    }

    public function testStartTournamentRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->start(1, $this->tournamentService);
    }

    public function testStartTournamentReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $this->tournamentService
            ->expects($this->once())
            ->method('startTournament')
            ->with(1)
            ->willThrowException(new \Exception('Tournament already started'));

        // Act
        $result = $this->controller->start(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('Tournament already started', $body['error']['message']);
    }

    public function testCompleteTournamentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $expectedTournament = (object) ['id' => 1, 'status' => 'completed'];

        $this->tournamentService
            ->expects($this->once())
            ->method('completeTournament')
            ->with(1)
            ->willReturn($expectedTournament);

        // Act
        $result = $this->controller->complete(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('tournament', $body['data']);
    }

    public function testCompleteTournamentRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->complete(1, $this->tournamentService);
    }

    public function testCompleteTournamentReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $this->tournamentService
            ->expects($this->once())
            ->method('completeTournament')
            ->with(1)
            ->willThrowException(new \Exception('Tournament not finished'));

        // Act
        $result = $this->controller->complete(1, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('Tournament not finished', $body['error']['message']);
    }

    public function testMarkAbsentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $expectedParticipant = (object) [
            'id' => 1,
            'tournament_id' => 1,
            'user_id' => 2,
            'is_absent' => true,
        ];

        $this->tournamentService
            ->expects($this->once())
            ->method('markParticipantAbsent')
            ->with(1, 2, 1)
            ->willReturn($expectedParticipant);

        // Act
        $result = $this->controller->markAbsent(1, 2, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('participant', $body['data']);
    }

    public function testMarkAbsentRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->markAbsent(1, 2, $this->tournamentService);
    }

    public function testMarkAbsentReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $this->tournamentService
            ->expects($this->once())
            ->method('markParticipantAbsent')
            ->with(1, 2, 1)
            ->willThrowException(new \Exception('Participant not found'));

        // Act
        $result = $this->controller->markAbsent(1, 2, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('Participant not found', $body['error']['message']);
    }

    public function testUnmarkAbsentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $expectedParticipant = (object) [
            'id' => 1,
            'tournament_id' => 1,
            'user_id' => 2,
            'is_absent' => false,
        ];

        $this->tournamentService
            ->expects($this->once())
            ->method('unmarkParticipantAbsent')
            ->with(1, 2)
            ->willReturn($expectedParticipant);

        // Act
        $result = $this->controller->unmarkAbsent(1, 2, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('participant', $body['data']);
    }

    public function testUnmarkAbsentRequiresLeagueRunner(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->setIdentityAttribute($this->controller, $user);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $this->controller->unmarkAbsent(1, 2, $this->tournamentService);
    }

    public function testUnmarkAbsentReturnsErrorOnException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->setIdentityAttribute($this->controller, $user);

        $this->tournamentService
            ->expects($this->once())
            ->method('unmarkParticipantAbsent')
            ->with(1, 2)
            ->willThrowException(new \Exception('Participant not found'));

        // Act
        $result = $this->controller->unmarkAbsent(1, 2, $this->tournamentService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('Participant not found', $body['error']['message']);
    }

    /**
     * Helper to set identity attribute on controller
     */
    private function setIdentityAttribute(object $controller, object $user): void
    {
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('request');
        $property->setAccessible(true);

        $request = $property->getValue($controller);
        $request = $request->withAttribute('identity', $user);

        $property->setValue($controller, $request);
    }

    /**
     * Helper to inject mocked table into controller
     */
    private function injectMockedTable(object $controller, string $tableName, object $mockTable): void
    {
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('_tableLocator');
        $property->setAccessible(true);

        $locator = $this->createMock(\Cake\ORM\Locator\LocatorInterface::class);
        $locator->expects($this->any())
            ->method('get')
            ->with($tableName)
            ->willReturn($mockTable);

        $property->setValue($controller, $locator);
    }
}
