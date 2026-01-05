<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\BlackoutDatesController;
use App\Exception\ValidationException;
use App\Service\Entity\BlackoutDateService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\CreateBlackoutDateRequest;
use App\Validator\Request\UpdateBlackoutDateRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use PHPUnit\Framework\MockObject\MockObject;

class BlackoutDatesControllerUnitTest extends UnitTestCase
{
    private BlackoutDatesController $controller;
    private BlackoutDateService|MockObject $blackoutDateService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->blackoutDateService = $this->createMock(BlackoutDateService::class);

        $this->request = new ServerRequest([
            'url' => '/api/blackout-dates',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Arrange
        $blackout1 = new Entity([
            'id' => 1,
            'name' => 'Christmas Week',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
        ]);
        $blackout2 = new Entity([
            'id' => 2,
            'name' => 'New Year',
            'start_date' => '2025-12-31',
            'end_date' => '2026-01-02',
        ]);

        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['find']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['start_date' => 'ASC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$blackout1, $blackout2]);

        $blackoutDatesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        $this->controller = new BlackoutDatesController($this->request);

        // Act
        $result = $this->controller->index();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('blackout_dates', $body['data']);
        $this->assertCount(2, $body['data']['blackout_dates']);
        $this->assertEquals('Christmas Week', $body['data']['blackout_dates'][0]['name']);
        $this->assertEquals('New Year', $body['data']['blackout_dates'][1]['name']);
    }

    public function testView(): void
    {
        // Arrange
        $blackout = new Entity([
            'id' => 1,
            'name' => 'Test Blackout',
            'description' => 'Test description',
            'start_date' => '2025-07-01',
            'end_date' => '2025-07-05',
            'is_active' => true,
        ]);

        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get']);
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($blackout);

        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        $this->controller = new BlackoutDatesController($this->request);

        // Act
        $result = $this->controller->view(1);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('blackout_date', $body['data']);
        $this->assertEquals(1, $body['data']['blackout_date']['id']);
        $this->assertEquals('Test Blackout', $body['data']['blackout_date']['name']);
    }

    public function testAdd(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $blackoutData = [
            'name' => 'Summer Tournament',
            'description' => 'Annual tournament',
            'start_date' => '2025-08-15',
            'end_date' => '2025-08-17',
            'is_active' => true,
        ];
        // Validator transform() returns properly typed data
        $validatedData = [
            'name' => 'Summer Tournament',
            'description' => 'Annual tournament',
            'start_date' => new DateTime('2025-08-15'),
            'end_date' => new DateTime('2025-08-17'),
            'is_active' => true,
        ];
        $expectedBlackout = (object) array_merge($blackoutData, ['id' => 5]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($blackoutData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($blackoutData)
            ->willReturn($validatedData);

        $this->blackoutDateService
            ->expects($this->once())
            ->method('createBlackoutDate')
            ->with(
                name: 'Summer Tournament',
                description: 'Annual tournament',
                startDate: $this->isInstanceOf(DateTime::class),
                endDate: $this->isInstanceOf(DateTime::class),
                isActive: true,
            )
            ->willReturn($expectedBlackout);

        // Act
        $result = $this->controller->add($this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('blackout_date', $body['data']);
        $this->assertEquals('Summer Tournament', $body['data']['blackout_date']['name']);
    }

    public function testAddWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $blackoutData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($blackoutData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($blackoutData)
            ->willThrowException(new ValidationException(['name' => ['Blackout date name is required']]));

        $this->blackoutDateService
            ->expects($this->never())
            ->method('createBlackoutDate');

        // Act
        $result = $this->controller->add($this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testAddWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $blackoutData = [
            'name' => 'Test Blackout',
            'start_date' => '2025-08-15',
            'end_date' => '2025-08-17',
        ];
        // Validator transform() returns properly typed data with defaults
        $validatedData = [
            'name' => 'Test Blackout',
            'description' => null,
            'start_date' => new DateTime('2025-08-15'),
            'end_date' => new DateTime('2025-08-17'),
            'is_active' => true,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($blackoutData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($blackoutData)
            ->willReturn($validatedData);

        $this->blackoutDateService
            ->expects($this->once())
            ->method('createBlackoutDate')
            ->with(
                name: 'Test Blackout',
                description: null,
                startDate: $this->isInstanceOf(DateTime::class),
                endDate: $this->isInstanceOf(DateTime::class),
                isActive: true,
            )
            ->willThrowException(new \RuntimeException('Failed to create blackout date'));

        // Act
        $result = $this->controller->add($this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Failed to create blackout date', $body['error']['message']);
    }

    public function testEdit(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = [
            'name' => 'Updated Name',
            'start_date' => '2025-09-01',
            'end_date' => '2025-09-05',
        ];
        // Validator transform() returns properly typed data for provided fields only
        $validatedData = [
            'name' => 'Updated Name',
            'start_date' => new DateTime('2025-09-01'),
            'end_date' => new DateTime('2025-09-05'),
        ];

        // Create existing blackout date
        $existingBlackoutDate = new Entity([
            'id' => 2,
            'name' => 'Original Name',
            'description' => 'Original description',
            'start_date' => new DateTime('2025-08-01'),
            'end_date' => new DateTime('2025-08-05'),
            'is_active' => true,
        ]);

        $expectedBlackout = (object) [
            'id' => 2,
            'name' => 'Updated Name',
        ];

        // Mock BlackoutDates table to return existing blackout date
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get']);
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with(2)
            ->willReturn($existingBlackoutDate);

        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        $this->blackoutDateService
            ->expects($this->once())
            ->method('updateBlackoutDate')
            ->with(
                id: 2,
                name: 'Updated Name',
                description: 'Original description',
                startDate: $this->isInstanceOf(DateTime::class),
                endDate: $this->isInstanceOf(DateTime::class),
                isActive: true,
            )
            ->willReturn($expectedBlackout);

        // Act
        $result = $this->controller->edit(2, $this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('blackout_date', $body['data']);
        $this->assertEquals('Updated Name', $body['data']['blackout_date']['name']);
    }

    public function testEditWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willThrowException(new ValidationException(['name' => ['Blackout date name cannot be empty']]));

        $this->blackoutDateService
            ->expects($this->never())
            ->method('updateBlackoutDate');

        // Act
        $result = $this->controller->edit(2, $this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testEditWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = [
            'name' => 'Updated Name',
            'start_date' => '2025-09-01',
            'end_date' => '2025-09-05',
        ];
        $validatedData = $updateData;

        // Mock BlackoutDates table to throw exception for non-existent ID
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get']);
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with(999)
            ->willThrowException(new \Exception('Record not found'));

        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        // Service should never be called because controller returns 404 first
        $this->blackoutDateService
            ->expects($this->never())
            ->method('updateBlackoutDate');

        // Act
        $result = $this->controller->edit(999, $this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(404, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Blackout date not found', $body['error']['message']);
    }

    public function testEditWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = [
            'name' => 'Updated Name',
            'start_date' => '2025-09-01',
            'end_date' => '2025-09-05',
        ];
        // Validator transform() returns properly typed data for provided fields only
        $validatedData = [
            'name' => 'Updated Name',
            'start_date' => new DateTime('2025-09-01'),
            'end_date' => new DateTime('2025-09-05'),
        ];

        // Create existing blackout date
        $existingBlackoutDate = new Entity([
            'id' => 2,
            'name' => 'Original Name',
            'description' => 'Original description',
            'start_date' => new DateTime('2025-08-01'),
            'end_date' => new DateTime('2025-08-05'),
            'is_active' => true,
        ]);

        // Mock BlackoutDates table to return existing blackout date
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get']);
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with(2)
            ->willReturn($existingBlackoutDate);

        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateBlackoutDateRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        // Service throws RuntimeException
        $this->blackoutDateService
            ->expects($this->once())
            ->method('updateBlackoutDate')
            ->with(
                id: 2,
                name: 'Updated Name',
                description: 'Original description',
                startDate: $this->isInstanceOf(DateTime::class),
                endDate: $this->isInstanceOf(DateTime::class),
                isActive: true,
            )
            ->willThrowException(new \RuntimeException('Failed to update blackout date'));

        // Act
        $result = $this->controller->edit(2, $this->blackoutDateService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Failed to update blackout date', $body['error']['message']);
    }

    public function testDelete(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->blackoutDateService
            ->expects($this->once())
            ->method('deleteBlackoutDate')
            ->with(3);

        // Act
        $result = $this->controller->delete(3, $this->blackoutDateService);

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
        $this->controller = new BlackoutDatesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->blackoutDateService
            ->expects($this->once())
            ->method('deleteBlackoutDate')
            ->with(999)
            ->willThrowException(new \RuntimeException('Blackout date not found'));

        // Act
        $result = $this->controller->delete(999, $this->blackoutDateService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Blackout date not found', $body['error']['message']);
    }
}
