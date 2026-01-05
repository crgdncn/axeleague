<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\BracketService;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\StandingsService;
use App\Service\Entity\TournamentService;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Unit tests for TournamentService
 *
 * Tests business logic with mocked dependencies
 */
class TournamentServiceTest extends TestCase
{
    use LocatorAwareTrait;

    private TournamentService $service;
    private StandingsService $standingsService;
    private BracketService $bracketService;
    private PlayerAxeNameService $playerAxeNameService;
    private array $mockedTables = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->standingsService = $this->createMock(StandingsService::class);
        $this->bracketService = $this->createMock(BracketService::class);
        $this->playerAxeNameService = $this->createMock(PlayerAxeNameService::class);
        $this->service = new TournamentService(
            $this->standingsService,
            $this->bracketService,
            $this->playerAxeNameService,
        );
        $this->mockedTables = [];
    }

    public function testConstructorInitializesWithDependencies(): void
    {
        // Assert that service is properly constructed with dependencies
        $this->assertInstanceOf(TournamentService::class, $this->service);

        // Verify dependencies were injected by creating a new instance
        $standingsService = new StandingsService();
        $bracketService = new BracketService();
        $playerAxeNameService = new PlayerAxeNameService();

        $service = new TournamentService(
            $standingsService,
            $bracketService,
            $playerAxeNameService,
        );

        $this->assertInstanceOf(TournamentService::class, $service);
    }

    public function testCreateTournamentThrowsExceptionWhenTournamentSaveFails(): void
    {
        // Arrange
        $leaguesTable = $this->createMock(Table::class);
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // League exists
        $leaguesTable->expects($this->once())
            ->method('exists')
            ->with(['id' => 1])
            ->willReturn(true);

        // Tournament doesn't exist yet
        $tournamentsTable->expects($this->once())
            ->method('exists')
            ->with(['league_id' => 1])
            ->willReturn(false);

        // Mock standings service
        $this->standingsService->expects($this->once())
            ->method('hasMinimumParticipants')
            ->with(1, 2)
            ->willReturn(true);

        $this->standingsService->expects($this->once())
            ->method('getTopParticipants')
            ->with(1, 8)
            ->willReturn([
                (object) ['user_id' => 1, 'seed_position' => 1],
                (object) ['user_id' => 2, 'seed_position' => 2],
            ]);

        // Tournament entity
        $tournamentEntity = $this->createMockEntity(['id' => null]);
        $tournamentsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($tournamentEntity);

        // Save fails
        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournamentEntity)
            ->willReturn(false);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Leagues', $leaguesTable);
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create tournament');

        // Act
        $this->service->createTournament(1, 8);
    }

    public function testCreateTournamentThrowsExceptionWhenParticipantSaveFails(): void
    {
        // Arrange
        $leaguesTable = $this->createMock(Table::class);
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // League exists
        $leaguesTable->expects($this->once())
            ->method('exists')
            ->with(['id' => 1])
            ->willReturn(true);

        // Tournament doesn't exist yet
        $tournamentsTable->expects($this->once())
            ->method('exists')
            ->with(['league_id' => 1])
            ->willReturn(false);

        // Mock standings service
        $this->standingsService->expects($this->once())
            ->method('hasMinimumParticipants')
            ->with(1, 2)
            ->willReturn(true);

        $this->standingsService->expects($this->once())
            ->method('getTopParticipants')
            ->with(1, 8)
            ->willReturn([
                (object) ['user_id' => 1, 'seed_position' => 1],
                (object) ['user_id' => 2, 'seed_position' => 2],
            ]);

        // Tournament entity - save succeeds
        $tournamentEntity = $this->createMockEntity(['id' => 1, 'league_id' => 1]);
        $tournamentsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($tournamentEntity);

        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournamentEntity)
            ->willReturn($tournamentEntity);

        // Participant entity - save fails
        $participantEntity = $this->createMockEntity(['id' => null]);
        $participantsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($participantEntity);

        $participantsTable->expects($this->once())
            ->method('save')
            ->with($participantEntity)
            ->willReturn(false);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Leagues', $leaguesTable);
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create tournament participant');

        // Act
        $this->service->createTournament(1, 8);
    }

    public function testMarkParticipantAbsentThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // Tournament exists and is pending
        $tournament = $this->createMockEntity(['id' => 1, 'status' => 'pending']);
        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($tournament);

        // Participant exists
        $participant = $this->createMockEntity([
            'id' => 1,
            'tournament_id' => 1,
            'user_id' => 10,
            'is_absent' => false,
            'marked_absent_by' => null,
            'marked_absent_at' => null,
        ]);

        $query = $this->createMock(SelectQuery::class);
        $query->expects($this->once())
            ->method('where')
            ->with([
                'tournament_id' => 1,
                'user_id' => 10,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($participant);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Save fails
        $participantsTable->expects($this->once())
            ->method('save')
            ->with($participant)
            ->willReturn(false);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to mark participant as absent');

        // Act
        $this->service->markParticipantAbsent(1, 10, 5);
    }

    public function testUnmarkParticipantAbsentThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // Tournament exists and is pending
        $tournament = $this->createMockEntity(['id' => 1, 'status' => 'pending']);
        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($tournament);

        // Participant exists and is absent
        $participant = $this->createMockEntity([
            'id' => 1,
            'tournament_id' => 1,
            'user_id' => 10,
            'is_absent' => true,
            'marked_absent_by' => 5,
            'marked_absent_at' => new DateTime(),
        ]);

        $query = $this->createMock(SelectQuery::class);
        $query->expects($this->once())
            ->method('where')
            ->with([
                'tournament_id' => 1,
                'user_id' => 10,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($participant);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Save fails
        $participantsTable->expects($this->once())
            ->method('save')
            ->with($participant)
            ->willReturn(false);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to unmark participant as absent');

        // Act
        $this->service->unmarkParticipantAbsent(1, 10);
    }

    public function testStartTournamentThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);

        // Tournament exists and is pending
        $tournament = $this->createMockEntity([
            'id' => 1,
            'status' => 'pending',
            'starts_at' => null,
        ]);

        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($tournament);

        // Save fails
        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournament)
            ->willReturn(false);

        // Inject mocked table
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to start tournament');

        // Act
        $this->service->startTournament(1);
    }

    public function testCompleteTournamentThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);

        // Tournament exists and is in progress
        $tournament = $this->createMockEntity([
            'id' => 1,
            'status' => 'in_progress',
            'completed_at' => null,
        ]);

        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($tournament);

        // Save fails
        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournament)
            ->willReturn(false);

        // Inject mocked table
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to complete tournament');

        // Act
        $this->service->completeTournament(1);
    }

    public function testGenerateBracketUpdatesStatusAndCallsBracketService(): void
    {
        // Arrange
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // Tournament exists and is pending
        $tournament = $this->createMockEntity([
            'id' => 1,
            'status' => 'pending',
            'starts_at' => null,
        ]);

        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($tournament);

        // Participants exist
        $participants = [
            (object) ['id' => 1, 'user_id' => 10, 'seed_position' => 1, 'is_absent' => false],
            (object) ['id' => 2, 'user_id' => 11, 'seed_position' => 2, 'is_absent' => false],
        ];

        $query = $this->createMock(SelectQuery::class);
        $query->expects($this->once())
            ->method('where')
            ->with([
                'tournament_id' => 1,
                'is_absent' => false,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['seed_position' => 'ASC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn($participants);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Bracket service generates bracket
        $expectedBracket = [
            'winners' => [],
            'losers' => [],
            'structure' => ['bracket_size' => 2],
        ];

        $this->bracketService->expects($this->once())
            ->method('generateDoubleEliminationBracket')
            ->with($participants, 1)
            ->willReturn($expectedBracket);

        // Save succeeds
        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournament)
            ->willReturn($tournament);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Act
        $result = $this->service->generateBracket(1);

        // Assert
        $this->assertEquals($expectedBracket, $result);
        $this->assertEquals('in_progress', $tournament->status);
        $this->assertInstanceOf(DateTime::class, $tournament->starts_at);
    }

    public function testCreateTournamentThrowsExceptionWhenNotEnoughQualifiedParticipants(): void
    {
        // Arrange
        $leaguesTable = $this->createMock(Table::class);
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // League exists
        $leaguesTable->expects($this->once())
            ->method('exists')
            ->with(['id' => 1])
            ->willReturn(true);

        // Tournament doesn't exist yet
        $tournamentsTable->expects($this->once())
            ->method('exists')
            ->with(['league_id' => 1])
            ->willReturn(false);

        // Mock standings service - hasMinimumParticipants returns true (league has >= 2)
        $this->standingsService->expects($this->once())
            ->method('hasMinimumParticipants')
            ->with(1, 2)
            ->willReturn(true);

        // But getTopParticipants returns only 1 player (edge case)
        $this->standingsService->expects($this->once())
            ->method('getTopParticipants')
            ->with(1, 8)
            ->willReturn([
                (object) ['user_id' => 1, 'seed_position' => 1],
            ]);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Leagues', $leaguesTable);
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Not enough participants qualified for tournament');

        // Act
        $this->service->createTournament(1, 8);
    }

    public function testCreateTournamentUsesDefaultMaxParticipants(): void
    {
        // Arrange
        $leaguesTable = $this->createMock(Table::class);
        $tournamentsTable = $this->createMock(Table::class);
        $participantsTable = $this->createMock(Table::class);

        // League exists
        $leaguesTable->expects($this->once())
            ->method('exists')
            ->with(['id' => 1])
            ->willReturn(true);

        // Tournament doesn't exist yet
        $tournamentsTable->expects($this->once())
            ->method('exists')
            ->with(['league_id' => 1])
            ->willReturn(false);

        // Mock standings service
        $this->standingsService->expects($this->once())
            ->method('hasMinimumParticipants')
            ->with(1, 2)
            ->willReturn(true);

        // Expects default 16 participants
        $this->standingsService->expects($this->once())
            ->method('getTopParticipants')
            ->with(1, 16)
            ->willReturn([
                (object) ['user_id' => 1, 'seed_position' => 1],
                (object) ['user_id' => 2, 'seed_position' => 2],
            ]);

        // Tournament entity
        $tournamentEntity = $this->createMockEntity(['id' => 1, 'league_id' => 1]);
        $tournamentsTable->expects($this->once())
            ->method('newEntity')
            ->with([
                'league_id' => 1,
                'max_participants' => 16,
                'actual_participants' => 2,
                'status' => 'pending',
            ])
            ->willReturn($tournamentEntity);

        $tournamentsTable->expects($this->once())
            ->method('save')
            ->with($tournamentEntity)
            ->willReturn($tournamentEntity);

        // Mock get with contain
        $tournamentWithRelations = $this->createMockEntity([
            'id' => 1,
            'league_id' => 1,
            'max_participants' => 16,
            'actual_participants' => 2,
            'status' => 'pending',
        ]);

        $tournamentsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($tournamentWithRelations);

        // Participant entities
        $participant1 = $this->createMockEntity(['id' => 1]);
        $participant2 = $this->createMockEntity(['id' => 2]);

        $participantsTable->expects($this->exactly(2))
            ->method('newEntity')
            ->willReturnOnConsecutiveCalls($participant1, $participant2);

        $participantsTable->expects($this->exactly(2))
            ->method('save')
            ->willReturnOnConsecutiveCalls($participant1, $participant2);

        // Inject mocked tables
        $this->injectMockedTable($this->service, 'Leagues', $leaguesTable);
        $this->injectMockedTable($this->service, 'Tournaments', $tournamentsTable);
        $this->injectMockedTable($this->service, 'TournamentParticipants', $participantsTable);

        // Act - No max_participants provided, should default to 16
        $result = $this->service->createTournament(1);

        // Assert
        $this->assertEquals(16, $result->max_participants);
    }

    /**
     * Helper method to create a mock entity with properties
     */
    private function createMockEntity(array $properties = []): Entity
    {
        return new Entity($properties);
    }

    /**
     * Helper method to inject mocked table into service using reflection
     */
    private function injectMockedTable(object $service, string $tableName, object $mockTable): void
    {
        // Store the mock in our array
        $this->mockedTables[$tableName] = $mockTable;

        $reflection = new ReflectionClass($service);

        // Access the protected _tableLocator property from LocatorAwareTrait
        $property = $reflection->getProperty('_tableLocator');
        $property->setAccessible(true);

        $locator = $property->getValue($service);

        if ($locator === null) {
            // Create a mock locator
            $locator = $this->createMock(\Cake\ORM\Locator\LocatorInterface::class);

            // Set up the locator to return our mocks from the array
            $locator->expects($this->any())
                ->method('get')
                ->willReturnCallback(function ($alias) {
                    if (isset($this->mockedTables[$alias])) {
                        return $this->mockedTables[$alias];
                    }
                    throw new \RuntimeException("Unexpected table requested: {$alias}. Available: " . implode(', ', array_keys($this->mockedTables)));
                });

            $property->setValue($service, $locator);
        }
    }
}
