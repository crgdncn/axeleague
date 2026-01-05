<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\RulesetsController;
use App\Exception\ValidationException;
use App\Service\Entity\RulesetService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\CreateRulesetRequest;
use App\Validator\Request\UpdateRulesetRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class RulesetsControllerUnitTest extends UnitTestCase
{
    private RulesetsController $controller;
    private RulesetService|MockObject $rulesetService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rulesetService = $this->createMock(RulesetService::class);

        $this->request = new ServerRequest([
            'url' => '/api/rulesets',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Arrange
        $expectedRulesets = [
            (object) ['id' => 1, 'name' => 'Standard Rules', 'is_active' => true],
        ];

        $this->rulesetService
            ->expects($this->once())
            ->method('getRulesets')
            ->willReturn($expectedRulesets);

        // Act
        $result = $this->controller->index($this->rulesetService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('rulesets', $body['data']);
        $this->assertIsArray($body['data']['rulesets']);
    }

    public function testView(): void
    {
        // Arrange
        $expectedRuleset = (object) ['id' => 1, 'name' => 'Test Ruleset', 'is_active' => true];

        $this->rulesetService
            ->expects($this->once())
            ->method('getRuleset')
            ->with(1)
            ->willReturn($expectedRuleset);

        // Act
        $result = $this->controller->view(1, $this->rulesetService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('ruleset', $body['data']);
    }

    public function testAdd(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $rulesetData = [
            'name' => 'Custom Rules',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_inner_points' => 7,
            'clutch_outer_points' => 5,
            'allows_line_scoring' => true,
            'black_red_line_points' => 3,
            'red_blue_line_points' => 1,
            'is_active' => true,
        ];
        // Validator transform() returns properly typed data
        $validatedData = [
            'name' => 'Custom Rules',
            'description' => null,
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_inner_points' => 7,
            'clutch_outer_points' => 5,
            'allows_line_scoring' => true,
            'black_red_line_points' => 3,
            'red_blue_line_points' => 1,
            'is_active' => true,
        ];
        $expectedRuleset = (object) array_merge($rulesetData, ['id' => 5]);

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($rulesetData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($rulesetData)
            ->willReturn($validatedData);

        $this->rulesetService
            ->expects($this->once())
            ->method('createRuleset')
            ->with(
                name: 'Custom Rules',
                description: null,
                bullseyePoints: 6,
                middleRingPoints: 4,
                outerRingPoints: 2,
                clutchOuterPoints: 5,
                clutchInnerPoints: 7,
                allowsLineScoring: true,
                blackRedLinePoints: 3,
                redBlueLinePoints: 1,
                isActive: true,
            )
            ->willReturn($expectedRuleset);

        // Act
        $result = $this->controller->add($this->rulesetService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('ruleset', $body['data']);
        $this->assertEquals('Custom Rules', $body['data']['ruleset']['name']);
    }

    public function testAddFailure(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $rulesetData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($rulesetData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($rulesetData)
            ->willThrowException(new ValidationException(['name' => ['Ruleset name is required']]));

        $this->rulesetService
            ->expects($this->never())
            ->method('createRuleset');

        // Act
        $result = $this->controller->add($this->rulesetService, $validator);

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
        $rulesetData = [
            'name' => 'Test Ruleset',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => false,
        ];

        // Validator transform() returns properly typed data
        $validatedData = [
            'name' => 'Test Ruleset',
            'description' => null,
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => false,
            'black_red_line_points' => 0,
            'red_blue_line_points' => 0,
            'is_active' => true,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($rulesetData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($rulesetData)
            ->willReturn($validatedData);

        $this->rulesetService
            ->expects($this->once())
            ->method('createRuleset')
            ->with(
                name: 'Test Ruleset',
                description: null,
                bullseyePoints: 6,
                middleRingPoints: 4,
                outerRingPoints: 2,
                clutchOuterPoints: 4,
                clutchInnerPoints: 8,
                allowsLineScoring: false,
                blackRedLinePoints: 0,
                redBlueLinePoints: 0,
                isActive: true,
            )
            ->willThrowException(new \RuntimeException('Ruleset name already exists'));

        // Act
        $result = $this->controller->add($this->rulesetService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Ruleset name already exists', $body['error']['message']);
    }

    public function testEdit(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = [
            'name' => 'Updated Ruleset Name',
            'description' => 'Updated description',
            'bullseye_points' => 7,
            'middle_ring_points' => 5,
            'outer_ring_points' => 3,
            'clutch_outer_points' => 5,
            'clutch_inner_points' => 9,
            'allows_line_scoring' => true,
            'black_red_line_points' => 2,
            'red_blue_line_points' => 1,
            'is_active' => false,
        ];
        // Validator transform() returns properly typed data
        $validatedData = [
            'name' => 'Updated Ruleset Name',
            'description' => 'Updated description',
            'bullseye_points' => 7,
            'middle_ring_points' => 5,
            'outer_ring_points' => 3,
            'clutch_outer_points' => 5,
            'clutch_inner_points' => 9,
            'allows_line_scoring' => true,
            'black_red_line_points' => 2,
            'red_blue_line_points' => 1,
            'is_active' => false,
        ];
        $expectedRuleset = (object) ['id' => 1, 'name' => 'Updated Ruleset Name'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        $this->rulesetService
            ->expects($this->once())
            ->method('updateRuleset')
            ->with(
                id: 1,
                name: 'Updated Ruleset Name',
                description: 'Updated description',
                bullseyePoints: 7,
                middleRingPoints: 5,
                outerRingPoints: 3,
                clutchOuterPoints: 5,
                clutchInnerPoints: 9,
                allowsLineScoring: true,
                blackRedLinePoints: 2,
                redBlueLinePoints: 1,
                isActive: false,
            )
            ->willReturn($expectedRuleset);

        // Act
        $result = $this->controller->edit(1, $this->rulesetService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('ruleset', $body['data']);
        $this->assertEquals('Updated Ruleset Name', $body['data']['ruleset']['name']);
    }

    public function testEditWithRuntimeException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = [
            'name' => 'Updated Ruleset Name',
            'description' => null,
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => false,
        ];

        // Validator transform() returns properly typed data
        // NOTE: Update validator only returns fields present in $updateData
        $validatedData = [
            'name' => 'Updated Ruleset Name',
            'description' => null,
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => false,
            // For proper update operation, include all fields the controller expects
            'black_red_line_points' => 0,
            'red_blue_line_points' => 0,
            'is_active' => true,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willReturn($validatedData);

        $this->rulesetService
            ->expects($this->once())
            ->method('updateRuleset')
            ->with(
                id: 1,
                name: 'Updated Ruleset Name',
                description: null,
                bullseyePoints: 6,
                middleRingPoints: 4,
                outerRingPoints: 2,
                clutchOuterPoints: 4,
                clutchInnerPoints: 8,
                allowsLineScoring: false,
                blackRedLinePoints: 0,
                redBlueLinePoints: 0,
                isActive: true,
            )
            ->willThrowException(new \RuntimeException('Ruleset not found'));

        // Act
        $result = $this->controller->edit(1, $this->rulesetService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Ruleset not found', $body['error']['message']);
    }

    public function testEditWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $updateData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($updateData);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateRulesetRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($updateData)
            ->willThrowException(new ValidationException(['name' => ['Ruleset name is required']]));

        $this->rulesetService
            ->expects($this->never())
            ->method('updateRuleset');

        // Act
        $result = $this->controller->edit(999, $this->rulesetService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testDelete(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->rulesetService
            ->expects($this->once())
            ->method('disableRuleset')
            ->with(1);

        // Act
        $result = $this->controller->delete(1, $this->rulesetService);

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
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->rulesetService
            ->expects($this->once())
            ->method('disableRuleset')
            ->with(999)
            ->willThrowException(new \RuntimeException('Ruleset is in use and cannot be deleted'));

        // Act
        $result = $this->controller->delete(999, $this->rulesetService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Ruleset is in use and cannot be deleted', $body['error']['message']);
    }

    public function testEnableRuleset(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->rulesetService
            ->expects($this->once())
            ->method('enableRuleset')
            ->with(1);

        // Act
        $result = $this->controller->enableRuleset(1, $this->rulesetService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('success', $body['data']);
        $this->assertTrue($body['data']['success']);
    }

    public function testEnableRulesetWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RulesetsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->rulesetService
            ->expects($this->once())
            ->method('enableRuleset')
            ->with(999)
            ->willThrowException(new \RuntimeException('Ruleset not found'));

        // Act
        $result = $this->controller->enableRuleset(999, $this->rulesetService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Ruleset not found', $body['error']['message']);
    }
}
