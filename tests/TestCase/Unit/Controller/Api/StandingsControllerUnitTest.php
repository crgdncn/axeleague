<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\StandingsController;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\StandingsService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class StandingsControllerUnitTest extends UnitTestCase
{
    private StandingsController $controller;
    private StandingsService|MockObject $standingsService;
    private PlayerAxeNameService|MockObject $playerAxeNameService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->standingsService = $this->createMock(StandingsService::class);
        $this->playerAxeNameService = $this->createMock(PlayerAxeNameService::class);

        $this->request = new ServerRequest([
            'url' => '/api/leagues/1/standings',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new StandingsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndexReturnsStandings(): void
    {
        // Arrange
        $expectedStandings = [
            (object) [
                'user_id' => 1,
                'name' => 'Player 1',
                'matches_won' => 5,
                'rounds_won' => 12,
                'total_points' => 150,
                'position' => 1,
            ],
            (object) [
                'user_id' => 2,
                'name' => 'Player 2',
                'matches_won' => 3,
                'rounds_won' => 10,
                'total_points' => 120,
                'position' => 2,
            ],
        ];

        $this->standingsService
            ->expects($this->once())
            ->method('getLeagueStandings')
            ->with(1)
            ->willReturn($expectedStandings);

        // Act
        $result = $this->controller->index(
            1,
            $this->standingsService,
            $this->playerAxeNameService,
        );

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('standings', $body['data']);
        $this->assertIsArray($body['data']['standings']);
        $this->assertCount(2, $body['data']['standings']);
    }

    public function testIndexReturnsErrorOnException(): void
    {
        // Arrange
        $this->standingsService
            ->expects($this->once())
            ->method('getLeagueStandings')
            ->with(1)
            ->willThrowException(new \Exception('League not found'));

        // Act
        $result = $this->controller->index(
            1,
            $this->standingsService,
            $this->playerAxeNameService,
        );

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertIsArray($body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertStringContainsString('League not found', $body['error']['message']);
    }
}
