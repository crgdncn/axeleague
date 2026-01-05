<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\PlayerAxeNamesController;
use App\Exception\ValidationException;
use App\Service\Entity\PlayerAxeNameService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\UpdateAxeNameRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Entity;

class PlayerAxeNamesControllerUnitTest extends UnitTestCase
{
    private PlayerAxeNamesController $controller;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ServerRequest([
            'url' => '/api/player-axe-names',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    // ========== current() method tests ==========

    public function testCurrentWithAxeName(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];

        $axeNameRecord = new Entity([
            'id' => 1,
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_current' => true,
            'league_id' => null,
            'tournament_id' => null,
        ]);

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 1,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($axeNameRecord);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->controller->current();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('axe_name', $body['data']);
        $this->assertEquals('Thunder Axe', $body['data']['axe_name']);
    }

    public function testCurrentWithNoAxeName(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'email' => 'player@example.com', 'role' => 'player'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->controller->current();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('axe_name', $body['data']);
        $this->assertNull($body['data']['axe_name']);
    }

    // ========== updateCurrent() method tests ==========

    public function testUpdateCurrentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => '  Lightning Strike  '];
        $validatedData = ['axe_name' => 'Lightning Strike'];

        $expectedRecord = new Entity([
            'id' => 1,
            'user_id' => 1,
            'axe_name' => 'Lightning Strike',
            'is_current' => true,
        ]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->once())
            ->method('updateCurrentAxeName')
            ->with(1, 'Lightning Strike')
            ->willReturn($expectedRecord);

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('axe_name', $body['data']);
    }

    public function testUpdateCurrentMissingAxeName(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new ValidationException(['axe_name' => ['Axe name is required']]));

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->never())
            ->method('updateCurrentAxeName');

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testUpdateCurrentAxeNameNotString(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => 123];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new ValidationException(['axe_name' => ['Axe name is required']]));

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->never())
            ->method('updateCurrentAxeName');

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testUpdateCurrentAxeNameTooShort(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => 'A'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new ValidationException(['axe_name' => ['Axe name must be between 2 and 100 characters']]));

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->never())
            ->method('updateCurrentAxeName');

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testUpdateCurrentAxeNameTooLong(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $longName = str_repeat('A', 101);
        $requestData = ['axe_name' => $longName];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new ValidationException(['axe_name' => ['Axe name must be between 2 and 100 characters']]));

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->never())
            ->method('updateCurrentAxeName');

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testUpdateCurrentRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => 'Valid Name'];
        $validatedData = ['axe_name' => 'Valid Name'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->once())
            ->method('updateCurrentAxeName')
            ->with(1, 'Valid Name')
            ->willThrowException(new \RuntimeException('Failed to update axe name'));

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to update axe name', $body['error']['message']);
    }

    public function testUpdateCurrentException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];
        $requestData = ['axe_name' => 'Valid Name'];
        $validatedData = ['axe_name' => 'Valid Name'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($requestData);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateAxeNameRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $service = $this->createMock(PlayerAxeNameService::class);
        $service->expects($this->once())
            ->method('updateCurrentAxeName')
            ->with(1, 'Valid Name')
            ->willThrowException(new \Exception('Database error'));

        // Act
        $result = $this->controller->updateCurrent($service, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Database error', $body['error']['message']);
    }

    // ========== deleteCurrent() method tests ==========

    public function testDeleteCurrentSuccess(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];

        $axeNameRecord = new Entity([
            'id' => 1,
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_current' => true,
        ]);

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'delete']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 1,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($axeNameRecord);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $axeNamesTable->expects($this->once())
            ->method('delete')
            ->with($axeNameRecord)
            ->willReturn(true);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->controller->deleteCurrent();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertTrue($body['data']['success']);
    }

    public function testDeleteCurrentNotFound(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'email' => 'player@example.com', 'role' => 'player'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'delete']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $axeNamesTable->expects($this->never())
            ->method('delete');

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->controller->deleteCurrent();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(404, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('No axe name found', $body['error']['message']);
    }

    public function testDeleteCurrentFailure(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'email' => 'player@example.com', 'role' => 'player'];

        $axeNameRecord = new Entity([
            'id' => 1,
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_current' => true,
        ]);

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new PlayerAxeNamesController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'delete']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($axeNameRecord);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $axeNamesTable->expects($this->once())
            ->method('delete')
            ->with($axeNameRecord)
            ->willReturn(false);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->controller->deleteCurrent();

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to delete axe name', $body['error']['message']);
    }
}
