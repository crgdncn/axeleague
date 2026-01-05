<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\MatchesController;
use App\Service\Entity\MatchService;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\ScoringService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\ForfeitMatchRequest;
use App\Validator\Request\LockMatchRequest;
use App\Validator\Request\MoveMatchRequest;
use App\Validator\Request\RecordThrowRequest;
use App\Validator\Request\ResetMatchRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Entity;
use PHPUnit\Framework\MockObject\MockObject;

class MatchesControllerUnitTest extends UnitTestCase
{
    private MatchesController $controller;
    private MatchService|MockObject $matchService;
    private ScoringService|MockObject $scoringService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matchService = $this->createMock(MatchService::class);
        $this->scoringService = $this->createMock(ScoringService::class);

        $this->request = new ServerRequest([
            'url' => '/api/matches',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new MatchesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Pagination testing is handled by integration tests and ApiController unit tests
        // This test is skipped to avoid complex mocking of the Paginator component
        $this->markTestSkipped('Pagination logic tested in integration tests');
    }

    public function testIndexWithoutFilters(): void
    {
        // Pagination testing is handled by integration tests and ApiController unit tests
        // This test is skipped to avoid complex mocking of the Paginator component
        $this->markTestSkipped('Pagination logic tested in integration tests');
    }

    public function testView(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];

        $player1 = new Entity(['id' => 1, 'name' => 'Player One']);
        $player2 = new Entity(['id' => 2, 'name' => 'Player Two']);

        $expectedMatch = new Entity([
            'id' => 10,
            'player1_id' => 1,
            'player2_id' => 2,
            'league_id' => 5,
            'status' => 'scheduled',
        ]);
        $expectedMatch->player1 = $player1;
        $expectedMatch->player2 = $player2;

        $this->request = $this->request->withAttribute('identity', $user);

        // Mock the Matches table
        $matchesTable = $this->getMockForModel('Matches', ['get']);
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(10, $this->anything())
            ->willReturn($expectedMatch);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->controller = new MatchesController($this->request);

        // Mock PlayerAxeNameService
        $axeNameService = $this->createMock(PlayerAxeNameService::class);
        $axeNameService->expects($this->exactly(2))
            ->method('getDisplayName')
            ->willReturnCallback(function ($playerId, $leagueId) {
                return "Display Name {$playerId}";
            });

        // Act
        $result = $this->controller->view(10, $axeNameService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertEquals(10, $body['data']['match']['id']);
        $this->assertEquals('Display Name 1', $body['data']['match']['player1']['display_name']);
        $this->assertEquals('Display Name 2', $body['data']['match']['player2']['display_name']);
    }

    public function testViewWithOnlyPlayer1(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];

        $player1 = new Entity(['id' => 1, 'name' => 'Player One']);

        $expectedMatch = new Entity([
            'id' => 10,
            'player1_id' => 1,
            'player2_id' => null,
            'league_id' => 5,
            'status' => 'scheduled',
        ]);
        $expectedMatch->player1 = $player1;
        $expectedMatch->player2 = null;

        $this->request = $this->request->withAttribute('identity', $user);

        // Mock the Matches table
        $matchesTable = $this->getMockForModel('Matches', ['get']);
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(10, $this->anything())
            ->willReturn($expectedMatch);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->controller = new MatchesController($this->request);

        // Mock PlayerAxeNameService - should only be called once for player1
        $axeNameService = $this->createMock(PlayerAxeNameService::class);
        $axeNameService->expects($this->once())
            ->method('getDisplayName')
            ->with(1, 5)
            ->willReturn('Display Name 1');

        // Act
        $result = $this->controller->view(10, $axeNameService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Display Name 1', $body['data']['match']['player1']['display_name']);
        $this->assertNull($body['data']['match']['player2']);
    }

    public function testViewWithOnlyPlayer2(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];

        $player2 = new Entity(['id' => 2, 'name' => 'Player Two']);

        $expectedMatch = new Entity([
            'id' => 10,
            'player1_id' => null,
            'player2_id' => 2,
            'league_id' => 5,
            'status' => 'scheduled',
        ]);
        $expectedMatch->player1 = null;
        $expectedMatch->player2 = $player2;

        $this->request = $this->request->withAttribute('identity', $user);

        // Mock the Matches table
        $matchesTable = $this->getMockForModel('Matches', ['get']);
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(10, $this->anything())
            ->willReturn($expectedMatch);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->controller = new MatchesController($this->request);

        // Mock PlayerAxeNameService - should only be called once for player2
        $axeNameService = $this->createMock(PlayerAxeNameService::class);
        $axeNameService->expects($this->once())
            ->method('getDisplayName')
            ->with(2, 5)
            ->willReturn('Display Name 2');

        // Act
        $result = $this->controller->view(10, $axeNameService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertNull($body['data']['match']['player1']);
        $this->assertEquals('Display Name 2', $body['data']['match']['player2']['display_name']);
    }

    public function testViewWithNoPlayers(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];

        $expectedMatch = new Entity([
            'id' => 10,
            'player1_id' => null,
            'player2_id' => null,
            'league_id' => 5,
            'status' => 'scheduled',
        ]);
        $expectedMatch->player1 = null;
        $expectedMatch->player2 = null;

        $this->request = $this->request->withAttribute('identity', $user);

        // Mock the Matches table
        $matchesTable = $this->getMockForModel('Matches', ['get']);
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(10, $this->anything())
            ->willReturn($expectedMatch);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->controller = new MatchesController($this->request);

        // Mock PlayerAxeNameService - should never be called
        $axeNameService = $this->createMock(PlayerAxeNameService::class);
        $axeNameService->expects($this->never())
            ->method('getDisplayName');

        // Act
        $result = $this->controller->view(10, $axeNameService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertNull($body['data']['match']['player1']);
        $this->assertNull($body['data']['match']['player2']);
    }

    public function testMove(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = [
            'match_id' => 10,
            'week_id' => 3,
        ];
        $validatedData = [
            'match_id' => 10,
            'week_id' => 3,
        ];
        $expectedMatch = (object) ['id' => 10, 'week_id' => 3];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(MoveMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('moveMatch')
            ->with(10, 3)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->move($this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertEquals(10, $body['data']['match']['id']);
    }

    public function testMoveWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = ['match_id' => 'invalid'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(MoveMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new \App\Exception\ValidationException(['match_id' => ['Match ID must be an integer']]));

        $this->matchService
            ->expects($this->never())
            ->method('moveMatch');

        // Act
        $result = $this->controller->move($this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testMoveWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = [
            'match_id' => 10,
            'week_id' => 999,
        ];
        $validatedData = [
            'match_id' => 10,
            'week_id' => 999,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(MoveMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('moveMatch')
            ->with(10, 999)
            ->willThrowException(new \RuntimeException('Week not found'));

        // Act
        $result = $this->controller->move($this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Week not found', $body['error']['message']);
    }

    public function testForfeit(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = ['forfeit_player_id' => 1];
        $validatedData = ['forfeit_player_id' => 1];
        $expectedMatch = (object) ['id' => 5, 'winner_id' => 2];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ForfeitMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('forfeitMatch')
            ->with(5, 1)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->forfeit(5, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
    }

    public function testForfeitWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = ['forfeit_player_id' => 'invalid'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ForfeitMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new \App\Exception\ValidationException(['forfeit_player_id' => ['Forfeit player ID must be an integer']]));

        $this->matchService
            ->expects($this->never())
            ->method('forfeitMatch');

        // Act
        $result = $this->controller->forfeit(5, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testForfeitWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $requestData = ['forfeit_player_id' => 999];
        $validatedData = ['forfeit_player_id' => 999];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ForfeitMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('forfeitMatch')
            ->with(5, 999)
            ->willThrowException(new \RuntimeException('Invalid player'));

        // Act
        $result = $this->controller->forfeit(5, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Invalid player', $body['error']['message']);
    }

    public function testRecordThrow(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = [
            'player_id' => 2,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];
        $validatedData = [
            'player_id' => 2,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];
        $expectedThrow = (object) [
            'id' => 1,
            'player_id' => 2,
            'target_zone' => 'bullseye',
            'points' => 6,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(RecordThrowRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->scoringService
            ->expects($this->once())
            ->method('recordThrow')
            ->with(10, 2, 'bullseye', false, 1)
            ->willReturn($expectedThrow);

        // Act
        $result = $this->controller->recordThrow(10, $this->scoringService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('throw', $body['data']);
    }

    public function testRecordThrowWithDefaults(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = [
            'player_id' => 2,
            'target_zone' => 'outer',
        ];
        $validatedData = [
            'player_id' => 2,
            'target_zone' => 'outer',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];
        $expectedThrow = (object) ['id' => 1];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(RecordThrowRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->scoringService
            ->expects($this->once())
            ->method('recordThrow')
            ->with(10, 2, 'outer', false, 1)
            ->willReturn($expectedThrow);

        // Act
        $result = $this->controller->recordThrow(10, $this->scoringService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
    }

    public function testRecordThrowWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = ['player_id' => 'invalid'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(RecordThrowRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new \App\Exception\ValidationException(['player_id' => ['Player ID must be an integer']]));

        $this->scoringService
            ->expects($this->never())
            ->method('recordThrow');

        // Act
        $result = $this->controller->recordThrow(10, $this->scoringService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testRecordThrowWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = [
            'player_id' => 2,
            'target_zone' => 'invalid_zone',
        ];
        $validatedData = [
            'player_id' => 2,
            'target_zone' => 'invalid_zone',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(RecordThrowRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->scoringService
            ->expects($this->once())
            ->method('recordThrow')
            ->with(10, 2, 'invalid_zone', false, 1)
            ->willThrowException(new \RuntimeException('Invalid target zone'));

        // Act
        $result = $this->controller->recordThrow(10, $this->scoringService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Invalid target zone', $body['error']['message']);
    }

    public function testLock(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = ['lane_id' => 3];
        $validatedData = ['lane_id' => 3];

        // Create match with rounds to simulate reload
        $match = new Entity([
            'id' => 8,
            'lane_id' => 3,
            'locked' => true,
            'status' => 'in_progress',
            'locked_by_lane_id' => 3,
            'rounds' => [
                new Entity([
                    'id' => 1,
                    'match_id' => 8,
                    'round_number' => 1,
                    'player1_score' => 0,
                    'player2_score' => 0,
                    'is_complete' => false,
                    'throws' => [],
                ]),
            ],
        ]);

        // Mock Matches table to return match with rounds on reload
        $matchesTable = $this->getMockForModel('Matches', ['get']);
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(8, $this->anything())
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(LockMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('lockMatch')
            ->with(8, 3);

        // Act
        $result = $this->controller->lock(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertArrayHasKey('rounds', $body['data']['match']);
        $this->assertCount(1, $body['data']['match']['rounds']);
    }

    public function testLockWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = ['lane_id' => 'invalid'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(LockMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new \App\Exception\ValidationException(['lane_id' => ['Lane ID must be an integer']]));

        $this->matchService
            ->expects($this->never())
            ->method('lockMatch');

        // Act
        $result = $this->controller->lock(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testLockWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $requestData = ['lane_id' => 999];
        $validatedData = ['lane_id' => 999];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(LockMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $this->matchService
            ->expects($this->once())
            ->method('lockMatch')
            ->with(8, 999)
            ->willThrowException(new \RuntimeException('Lane not found'));

        // Act
        $result = $this->controller->lock(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Lane not found', $body['error']['message']);
    }

    public function testUnlock(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $expectedMatch = (object) ['id' => 8, 'locked' => false];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new MatchesController($this->request);

        $this->matchService
            ->expects($this->once())
            ->method('unlockMatch')
            ->with(8)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->unlock(8, $this->matchService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
    }

    public function testUnlockWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new MatchesController($this->request);

        $this->matchService
            ->expects($this->once())
            ->method('unlockMatch')
            ->with(8)
            ->willThrowException(new \RuntimeException('Match not locked'));

        // Act
        $result = $this->controller->unlock(8, $this->matchService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Match not locked', $body['error']['message']);
    }

    public function testReset(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $expectedMatch = (object) ['id' => 8, 'status' => 'scheduled'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['clear_rounds' => false]);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ResetMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['clear_rounds' => false])
            ->willReturn(['clear_rounds' => false]);

        $this->matchService
            ->expects($this->once())
            ->method('resetMatch')
            ->with(8, false)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->reset(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertArrayHasKey('message', $body['data']);
        $this->assertEquals('Match has been reset to scheduled status', $body['data']['message']);
    }

    public function testResetWithClearRounds(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedMatch = (object) ['id' => 8, 'status' => 'scheduled'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['clear_rounds' => true]);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ResetMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['clear_rounds' => true])
            ->willReturn(['clear_rounds' => true]);

        $this->matchService
            ->expects($this->once())
            ->method('resetMatch')
            ->with(8, true)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->reset(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('match', $body['data']);
    }

    public function testResetWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['clear_rounds' => false]);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ResetMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['clear_rounds' => false])
            ->willReturn(['clear_rounds' => false]);

        $this->matchService
            ->expects($this->once())
            ->method('resetMatch')
            ->with(8, false)
            ->willThrowException(new \RuntimeException('Match is already in scheduled status'));

        // Act
        $result = $this->controller->reset(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Match is already in scheduled status', $body['error']['message']);
    }

    public function testResetWithValidationException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody(['clear_rounds' => 'invalid']);
        $this->controller = new MatchesController($this->request);

        $validator = $this->createMock(ResetMatchRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['clear_rounds' => 'invalid'])
            ->willThrowException(new \App\Exception\ValidationException(['clear_rounds' => ['Clear rounds must be a boolean value']]));

        // Act
        $result = $this->controller->reset(8, $this->matchService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('VALIDATION_ERROR', $body['error']['code']);
        $this->assertArrayHasKey('clear_rounds', $body['error']['details']['errors']);
    }

    public function testCompleteRound(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $expectedMatch = (object) [
            'id' => 10,
            'status' => 'in_progress',
            'player1_rounds_won' => 1,
            'player2_rounds_won' => 0,
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new MatchesController($this->request);

        $this->scoringService
            ->expects($this->once())
            ->method('completeCurrentRound')
            ->with(10)
            ->willReturn($expectedMatch);

        // Act
        $result = $this->controller->completeRound(10, $this->scoringService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertEquals(10, $body['data']['match']['id']);
    }

    public function testCompleteRoundWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new MatchesController($this->request);

        $this->scoringService
            ->expects($this->once())
            ->method('completeCurrentRound')
            ->with(10)
            ->willThrowException(new \RuntimeException('Cannot complete round: Player 1 has 3/5 throws, Player 2 has 4/5 throws'));

        // Act
        $result = $this->controller->completeRound(10, $this->scoringService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertStringContainsString('Cannot complete round', $body['error']['message']);
    }

    public function testCompleteRoundWithNoIncompleteRound(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new MatchesController($this->request);

        $this->scoringService
            ->expects($this->once())
            ->method('completeCurrentRound')
            ->with(10)
            ->willThrowException(new \RuntimeException('No incomplete round found for this match'));

        // Act
        $result = $this->controller->completeRound(10, $this->scoringService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('No incomplete round found for this match', $body['error']['message']);
    }
}
