<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\WeeksController;
use App\Service\Entity\WeekService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class WeeksControllerUnitTest extends UnitTestCase
{
    private WeeksController $controller;
    private WeekService|MockObject $weekService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->weekService = $this->createMock(WeekService::class);

        $this->request = new ServerRequest([
            'url' => '/api/leagues/1/weeks',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new WeeksController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Arrange
        $expectedWeeks = [
            (object) ['id' => 1, 'league_id' => 1, 'week_number' => 1],
        ];

        $this->weekService
            ->expects($this->once())
            ->method('getWeeksByLeague')
            ->with(1)
            ->willReturn($expectedWeeks);

        // Act
        $result = $this->controller->index(1, $this->weekService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('weeks', $body['data']);
        $this->assertIsArray($body['data']['weeks']);
    }

    public function testIndexFiltersByLeague(): void
    {
        // Arrange
        $expectedWeeks = [
            (object) ['id' => 1, 'league_id' => 1, 'week_number' => 3],
        ];

        $this->weekService
            ->expects($this->once())
            ->method('getWeeksByLeague')
            ->with(1)
            ->willReturn($expectedWeeks);

        // Act
        $result = $this->controller->index(1, $this->weekService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        foreach ($body['data']['weeks'] as $week) {
            $this->assertEquals(1, $week['league_id']);
        }
    }
}
