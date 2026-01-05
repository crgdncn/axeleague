<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\PlayerStatisticsController;
use App\Service\Entity\PlayerStatisticsService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class PlayerStatisticsControllerUnitTest extends UnitTestCase
{
    private PlayerStatisticsController $controller;
    private PlayerStatisticsService|MockObject $playerStatisticsService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->playerStatisticsService = $this->createMock(PlayerStatisticsService::class);

        $this->request = new ServerRequest([
            'url' => '/api/player-statistics',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new PlayerStatisticsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testViewOwnStatistics(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];
        $expectedStats = [
            (object) ['id' => 1, 'user_id' => 2, 'league_id' => 1, 'matches_played' => 5],
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerStatisticsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->playerStatisticsService
            ->expects($this->once())
            ->method('getPlayerStatistics')
            ->with(2, null, $user)
            ->willReturn($expectedStats);

        // Act
        $result = $this->controller->view(2, $this->playerStatisticsService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('statistics', $body['data']);
        $this->assertIsArray($body['data']['statistics']);
    }

    public function testViewOtherPlayerStatisticsAsPlayer(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerStatisticsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->playerStatisticsService
            ->expects($this->once())
            ->method('getPlayerStatistics')
            ->with(3, null, $user)
            ->willThrowException(new \RuntimeException('Forbidden'));

        // Act
        $result = $this->controller->view(3, $this->playerStatisticsService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(403, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Forbidden', $body['error']['message']);
    }

    public function testViewAnyPlayerStatisticsAsAdmin(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedStats = [
            (object) ['id' => 1, 'user_id' => 3, 'league_id' => 1, 'matches_played' => 10],
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerStatisticsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->playerStatisticsService
            ->expects($this->once())
            ->method('getPlayerStatistics')
            ->with(3, null, $user)
            ->willReturn($expectedStats);

        // Act
        $result = $this->controller->view(3, $this->playerStatisticsService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('statistics', $body['data']);
        $this->assertIsArray($body['data']['statistics']);
    }

    public function testViewWithLeagueFilter(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];
        $expectedStats = [
            (object) ['id' => 1, 'user_id' => 2, 'league_id' => 1, 'matches_played' => 5],
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withQueryParams(['league_id' => '1']);
        $this->controller = new PlayerStatisticsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->playerStatisticsService
            ->expects($this->once())
            ->method('getPlayerStatistics')
            ->with(2, 1, $user)
            ->willReturn($expectedStats);

        // Act
        $result = $this->controller->view(2, $this->playerStatisticsService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('statistics', $body['data']);
        foreach ($body['data']['statistics'] as $stat) {
            $this->assertEquals(1, $stat['league_id']);
        }
    }
}
