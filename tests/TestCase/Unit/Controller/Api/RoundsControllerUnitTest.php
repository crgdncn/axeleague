<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\RoundsController;
use App\Service\Entity\RoundService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class RoundsControllerUnitTest extends UnitTestCase
{
    private RoundsController $controller;
    private RoundService|MockObject $roundService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roundService = $this->createMock(RoundService::class);

        $this->request = new ServerRequest([
            'url' => '/api/rounds',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new RoundsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testGetVersion(): void
    {
        // Arrange
        $this->roundService
            ->expects($this->once())
            ->method('getRoundVersion')
            ->with(1)
            ->willReturn(7);

        // Act
        $result = $this->controller->getVersion(1, $this->roundService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('success', $body['data']);
        $this->assertTrue($body['data']['success']);
        $this->assertArrayHasKey('version', $body['data']);
        $this->assertEquals(7, $body['data']['version']);
    }

    public function testGetChanges(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedResult = [
            'has_changes' => true,
            'current_version' => 4,
            'round' => (object) ['id' => 1, 'round_number' => 3],
            'changes' => [
                (object) ['version' => 2, 'change_type' => 'throw_corrected'],
                (object) ['version' => 3, 'change_type' => 'admin_correction'],
            ],
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withQueryParams(['since_version' => '1']);
        $this->controller = new RoundsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->roundService
            ->expects($this->once())
            ->method('getRoundChanges')
            ->with(1, 1)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->getChanges(1, $this->roundService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('success', $body['data']);
        $this->assertTrue($body['data']['success']);
        $this->assertArrayHasKey('has_changes', $body['data']);
        $this->assertTrue($body['data']['has_changes']);
        $this->assertArrayHasKey('current_version', $body['data']);
        $this->assertEquals(4, $body['data']['current_version']);
        $this->assertArrayHasKey('changes', $body['data']);
        $this->assertCount(2, $body['data']['changes']);
    }

    public function testGetChangesNoChanges(): void
    {
        // Arrange
        $expectedResult = [
            'has_changes' => false,
            'current_version' => 1,
            'round' => (object) ['id' => 1, 'round_number' => 1],
            'changes' => [],
        ];

        $this->request = $this->request->withQueryParams(['since_version' => '1']);
        $this->controller = new RoundsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->roundService
            ->expects($this->once())
            ->method('getRoundChanges')
            ->with(1, 1)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->getChanges(1, $this->roundService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('has_changes', $body['data']);
        $this->assertFalse($body['data']['has_changes']);
        $this->assertArrayHasKey('changes', $body['data']);
        $this->assertEmpty($body['data']['changes']);
    }
}
