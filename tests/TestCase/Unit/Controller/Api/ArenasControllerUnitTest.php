<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\ArenasController;
use App\Service\Entity\ArenaService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class ArenasControllerUnitTest extends UnitTestCase
{
    private ArenasController $controller;
    private ArenaService|MockObject $arenaService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arenaService = $this->createMock(ArenaService::class);

        $this->request = new ServerRequest([
            'url' => '/api/arenas',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new ArenasController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Arrange
        $expectedArenas = [
            (object) ['id' => 1, 'name' => 'Arena A', 'location' => '123 Main St', 'is_active' => true],
            (object) ['id' => 2, 'name' => 'Arena B', 'location' => '456 Oak Ave', 'is_active' => true],
        ];

        $this->arenaService
            ->expects($this->once())
            ->method('getArenas')
            ->willReturn($expectedArenas);

        // Act
        $result = $this->controller->index($this->arenaService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('arenas', $body['data']);
        $this->assertIsArray($body['data']['arenas']);
        $this->assertCount(2, $body['data']['arenas']);
    }

    public function testView(): void
    {
        // Arrange
        $expectedArena = (object) ['id' => 1, 'name' => 'Test Arena', 'location' => '789 Elm St', 'is_active' => true];

        $this->arenaService
            ->expects($this->once())
            ->method('getArena')
            ->with(1)
            ->willReturn($expectedArena);

        // Act
        $result = $this->controller->view(1, $this->arenaService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('arena', $body['data']);
        $this->assertEquals('Test Arena', $body['data']['arena']['name']);
    }
}
