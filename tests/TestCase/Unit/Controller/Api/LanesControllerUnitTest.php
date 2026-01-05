<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\LanesController;
use App\Service\Entity\LaneService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Entity;
use PHPUnit\Framework\MockObject\MockObject;

class LanesControllerUnitTest extends UnitTestCase
{
    private LanesController $controller;
    private LaneService|MockObject $laneService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->laneService = $this->createMock(LaneService::class);

        $this->request = new ServerRequest([
            'url' => '/api/lanes',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new LanesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndexReturnsAllLanes(): void
    {
        // Arrange
        $lane1 = new Entity([
            'id' => 1,
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
            'arena' => new Entity(['id' => 1, 'name' => 'Main Arena']),
        ]);

        $lane2 = new Entity([
            'id' => 2,
            'arena_id' => 1,
            'lane_number' => 2,
            'name' => 'Lane 2',
            'is_active' => true,
            'arena' => new Entity(['id' => 1, 'name' => 'Main Arena']),
        ]);

        $lanes = [$lane1, $lane2];

        $this->laneService
            ->expects($this->once())
            ->method('getLanes')
            ->willReturn($lanes);

        // Act
        $result = $this->controller->index($this->laneService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('lanes', $body['data']);
        $this->assertCount(2, $body['data']['lanes']);
        $this->assertEquals(1, $body['data']['lanes'][0]['id']);
        $this->assertEquals(2, $body['data']['lanes'][1]['id']);
    }

    public function testIndexReturnsEmptyArrayWhenNoLanes(): void
    {
        // Arrange
        $this->laneService
            ->expects($this->once())
            ->method('getLanes')
            ->willReturn([]);

        // Act
        $result = $this->controller->index($this->laneService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('lanes', $body['data']);
        $this->assertCount(0, $body['data']['lanes']);
    }

    public function testViewReturnsSpecificLane(): void
    {
        // Arrange
        $lane = new Entity([
            'id' => 5,
            'arena_id' => 2,
            'lane_number' => 3,
            'name' => 'Lane 3',
            'is_active' => true,
            'arena' => new Entity(['id' => 2, 'name' => 'Side Arena']),
        ]);

        $this->laneService
            ->expects($this->once())
            ->method('getLane')
            ->with(5)
            ->willReturn($lane);

        // Act
        $result = $this->controller->view(5, $this->laneService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('lane', $body['data']);
        $this->assertEquals(5, $body['data']['lane']['id']);
        $this->assertEquals('Lane 3', $body['data']['lane']['name']);
        $this->assertEquals(2, $body['data']['lane']['arena_id']);
    }

    public function testViewConvertsIdToInteger(): void
    {
        // Arrange
        $lane = new Entity(['id' => 10, 'name' => 'Test Lane']);

        $this->laneService
            ->expects($this->once())
            ->method('getLane')
            ->with(10)  // Should be integer, not string
            ->willReturn($lane);

        // Act
        $result = $this->controller->view('10', $this->laneService);

        // Assert - expectation verified by mock
        $this->assertInstanceOf(Response::class, $result);
    }
}
