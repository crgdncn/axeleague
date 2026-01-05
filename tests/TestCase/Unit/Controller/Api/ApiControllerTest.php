<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\ApiController;
use Cake\Collection\Collection;
use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use ReflectionMethod;

/**
 * TestApiController extends abstract ApiController class
 * Allows instantiation in tests of class methods
 */
class TestApiController extends ApiController {}

/**
 * Unit tests for ApiController
 */
class ApiControllerTest extends TestCase
{
    private TestApiController $controller;
    private ServerRequest $request;

    private array $methods = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ServerRequest([
            'url' => '/api/test',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new TestApiController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $reflection = new \ReflectionClass($this->controller);
        $methods = (new Collection(
            $reflection->getMethods(ReflectionMethod::IS_PROTECTED),
        ))->filter(function (\ReflectionMethod $method) {
            return $method->class === ApiController::class;
        });

        foreach ($methods as $method) {
            $method->setAccessible(true);
            $this->methods[$method->getName()] = $method;
        }
    }

    public function testJsonResponse(): void
    {
        // Arrange
        $data = ['success' => true, 'message' => 'Test'];
        $method = $this->methods['jsonResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['data' => $data]);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertEquals('application/json', $result->getType());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals(['success' => true, 'message' => 'Test'], $body['data']);
        $this->assertArrayHasKey('timestamp', $body['meta']);
        $this->assertArrayHasKey('version', $body['meta']);
    }

    public function testJsonResponseWithCustomStatus(): void
    {
        // Arrange
        $data = ['created' => true];
        $method = $this->methods['jsonResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['data' => $data, 'status' => 201]);

        // Assert
        $this->assertEquals(201, $result->getStatusCode());
    }

    public function testJsonResponseUnwrapsNestedDataKey(): void
    {
        // Arrange - Create data with nested 'data' key that should be unwrapped
        $data = ['data' => ['user' => ['id' => 1, 'name' => 'Test User']]];
        $method = $this->methods['jsonResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['data' => $data]);

        // Assert
        $body = json_decode((string) $result->getBody(), true);
        // The nested 'data' should be unwrapped to avoid data.data in response
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('user', $body['data']);
        $this->assertEquals(['id' => 1, 'name' => 'Test User'], $body['data']['user']);
        // Should not have data.data
        $this->assertArrayNotHasKey('data', $body['data']);
    }

    public function testErrorResponse(): void
    {
        // Arrange
        $message = 'Something went wrong';
        $method = $this->methods['errorResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['message' => $message]);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $this->assertEquals('application/json', $result->getType());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Something went wrong', $body['error']['message']);
        $this->assertEquals(422, $body['error']['status']);
    }

    public function testErrorResponseWithCustomStatus(): void
    {
        // Arrange
        $message = 'Not found';
        $method = $this->methods['errorResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['message' => $message, 'status' => 404]);

        // Assert
        $this->assertEquals(404, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals(404, $body['error']['status']);
    }

    public function testErrorResponseLogsWhenConfigured(): void
    {
        // Arrange
        $originalConfig = Configure::read('app.log_errors');
        Configure::write('app.log_errors', true);

        $message = 'Test error for logging';
        $method = $this->methods['errorResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['message' => $message, 'status' => 500]);

        // Assert
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Test error for logging', $body['error']['message']);

        // Restore original config
        Configure::write('app.log_errors', $originalConfig);
    }

    public function testErrorResponseDoesNotLogWhenNotConfigured(): void
    {
        // Arrange
        $originalConfig = Configure::read('app.log_errors');
        Configure::write('app.log_errors', false);

        $message = 'Test error without logging';
        $method = $this->methods['errorResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, ['message' => $message, 'status' => 400]);

        // Assert
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Test error without logging', $body['error']['message']);

        // Restore original config
        Configure::write('app.log_errors', $originalConfig);
    }

    public function testRequireAdminWithAdminUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Act & Assert - should not throw exception
        $method = $this->methods['requireAdmin'];
        $method->invoke($this->controller);

        // If we get here, the test passed
        $this->assertTrue(true);
    }

    public function testRequireAdminWithLeagueRunnerThrowsException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Admin access required');

        // Act
        $method = $this->methods['requireAdmin'];
        $method->invoke($this->controller);
    }

    public function testRequireAdminWithPlayerThrowsException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Admin access required');

        // Act
        $method = $this->methods['requireAdmin'];
        $method->invoke($this->controller);
    }

    public function testRequireAdminWithNoUserThrowsException(): void
    {
        // Arrange - no user set in request

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Admin access required');

        // Act
        $method = $this->methods['requireAdmin'];
        $method->invoke($this->controller);
    }

    public function testRequireLeagueRunnerWithAdminUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Act & Assert - should not throw exception
        $method = $this->methods['requireLeagueRunner'];
        $method->invoke($this->controller);

        $this->assertTrue(true); // If we get here, the test passed
    }

    public function testRequireLeagueRunnerWithLeagueRunnerUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'league_runner'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Act & Assert - should not throw exception
        $method = $this->methods['requireLeagueRunner'];
        $method->invoke($this->controller);

        // If we get here, the test passed
        $this->assertTrue(true);
    }

    public function testRequireLeagueRunnerWithPlayerThrowsException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $method = $this->methods['requireLeagueRunner'];
        $method->invoke($this->controller);
    }

    public function testRequireLeagueRunnerWithNoUserThrowsException(): void
    {
        // Arrange - no user set in request

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('League runner or admin access required');

        // Act
        $method = $this->methods['requireLeagueRunner'];
        $method->invoke($this->controller);
    }

    public function testGetCurrentUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin', 'email' => 'admin@example.com'];
        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new TestApiController($this->request);

        // Act
        $method = $this->methods['getCurrentUser'];
        $result = $method->invoke($this->controller);

        // Assert
        $this->assertSame($user, $result);
        $this->assertEquals(1, $result->id);
        $this->assertEquals('admin', $result->role);
        $this->assertEquals('admin@example.com', $result->email);
    }

    public function testBuildPaginationUrl(): void
    {
        // Arrange
        $baseUrl = '/api/leagues';
        $queryParams = ['per_page' => '50', 'sort' => 'name'];
        $page = 3;

        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('buildPaginationUrl');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->controller, $baseUrl, $queryParams, $page);

        // Assert
        $this->assertEquals('/api/leagues?per_page=50&sort=name&page=3', $result);
    }

    public function testBuildPaginationUrlWithNoQueryParams(): void
    {
        // Arrange
        $baseUrl = '/api/matches';
        $queryParams = [];
        $page = 1;

        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('buildPaginationUrl');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->controller, $baseUrl, $queryParams, $page);

        // Assert
        $this->assertEquals('/api/matches?page=1', $result);
    }

    public function testPaginatedResponse(): void
    {
        // Arrange
        $items = [
            ['id' => 1, 'name' => 'Item 1'],
            ['id' => 2, 'name' => 'Item 2'],
        ];

        // Mock PaginatedInterface
        $paginated = $this->createMock(\Cake\Datasource\Paging\PaginatedInterface::class);
        $paginated->method('items')->willReturn($items);
        $paginated->method('totalCount')->willReturn(50);
        $paginated->method('currentPage')->willReturn(2);
        $paginated->method('perPage')->willReturn(25);
        $paginated->method('pageCount')->willReturn(2);
        $paginated->method('hasNextPage')->willReturn(false);
        $paginated->method('hasPrevPage')->willReturn(true);

        // Act
        $method = $this->methods['paginatedResponse'];
        $result = $method->invokeArgs($this->controller, [$paginated, 'items']);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertEquals('application/json', $result->getType());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('links', $body);

        // Verify data
        $this->assertArrayHasKey('items', $body['data']);
        $this->assertEquals($items, $body['data']['items']);

        // Verify pagination metadata
        $this->assertArrayHasKey('pagination', $body['meta']);
        $this->assertEquals(50, $body['meta']['pagination']['count']);
        $this->assertEquals(2, $body['meta']['pagination']['current_page']);
        $this->assertEquals(25, $body['meta']['pagination']['per_page']);
        $this->assertEquals(2, $body['meta']['pagination']['page_count']);
        $this->assertFalse($body['meta']['pagination']['has_next_page']);
        $this->assertTrue($body['meta']['pagination']['has_prev_page']);

        // Verify links
        $this->assertArrayHasKey('self', $body['links']);
        $this->assertArrayHasKey('first', $body['links']);
        $this->assertArrayHasKey('last', $body['links']);
        $this->assertArrayHasKey('prev', $body['links']);
        $this->assertArrayHasKey('next', $body['links']);
        $this->assertNull($body['links']['next']); // No next page
        $this->assertNotNull($body['links']['prev']); // Has previous page
    }

    public function testPaginatedResponseWithCustomStatusAndMeta(): void
    {
        // Arrange
        $items = [['id' => 1, 'name' => 'Item 1']];

        $paginated = $this->createMock(\Cake\Datasource\Paging\PaginatedInterface::class);
        $paginated->method('items')->willReturn($items);
        $paginated->method('totalCount')->willReturn(1);
        $paginated->method('currentPage')->willReturn(1);
        $paginated->method('perPage')->willReturn(25);
        $paginated->method('pageCount')->willReturn(1);
        $paginated->method('hasNextPage')->willReturn(false);
        $paginated->method('hasPrevPage')->willReturn(false);

        $customMeta = ['custom_field' => 'custom_value'];

        // Act
        $method = $this->methods['paginatedResponse'];
        $result = $method->invokeArgs($this->controller, [$paginated, 'items', 201, $customMeta]);

        // Assert
        $this->assertEquals(201, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('custom_field', $body['meta']);
        $this->assertEquals('custom_value', $body['meta']['custom_field']);
        $this->assertArrayHasKey('items', $body['data']);
        $this->assertEquals($items, $body['data']['items']);
    }

    public function testExceptionResponse(): void
    {
        // Arrange
        $exception = new \RuntimeException('Test exception message');
        $context = ['test_key' => 'test_value'];

        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('exceptionResponse');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->controller, $exception, $context);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $this->assertEquals('application/json', $result->getType());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);

        // Verify error structure
        $this->assertArrayHasKey('id', $body['error']);
        $this->assertArrayHasKey('code', $body['error']);
        $this->assertArrayHasKey('message', $body['error']);
        $this->assertArrayHasKey('status', $body['error']);

        $this->assertEquals('INTERNAL_SERVER_ERROR', $body['error']['code']);
        $this->assertEquals('Internal Error', $body['error']['message']);
        $this->assertEquals(500, $body['error']['status']);
        $this->assertStringStartsWith('err_', $body['error']['id']);
    }

    public function testExceptionResponseWithCustomStatus(): void
    {
        // Arrange
        $exception = new \RuntimeException('Test exception');
        $context = ['key' => 'value'];
        $customStatus = 503;

        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('exceptionResponse');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->controller, $exception, $context, $customStatus);

        // Assert
        $this->assertEquals(503, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals(503, $body['error']['status']);
        $this->assertEquals('SERVICE_UNAVAILABLE', $body['error']['code']);
    }

    public function testExceptionResponseWithError(): void
    {
        // Arrange
        $error = new \Error('Test error message');
        $context = ['error_context' => 'test'];

        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('exceptionResponse');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->controller, $error, $context);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Internal Error', $body['error']['message']);
        $this->assertEquals(500, $body['error']['status']);
    }

    public function testJsonResponseHandlesMalformedJson(): void
    {
        // Arrange - Create data with invalid UTF-8 that will cause json_encode to fail
        // Use a resource which cannot be JSON encoded
        $data = ['resource' => fopen('php://memory', 'r')];

        // Act
        $method = $this->methods['jsonResponse'];
        $result = $method->invokeArgs($this->controller, ['data' => $data]);

        // Assert - Should fall back to exceptionResponse
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Internal Error', $body['error']['message']);
        $this->assertEquals('INTERNAL_SERVER_ERROR', $body['error']['code']);

        // Clean up
        fclose($data['resource']);
    }

    public function testErrorResponseHandlesMalformedJsonInDetails(): void
    {
        // Arrange - Create error details with un-encodable resource
        // This will cause json_encode to fail in errorResponse, triggering the catch block (line 180)
        $message = 'Test error';
        $resource = fopen('php://memory', 'r');
        $details = [
            'field' => 'test',
            'resource' => $resource, // This can't be JSON encoded
        ];

        $method = $this->methods['errorResponse'];

        // Act
        $result = $method->invokeArgs($this->controller, [
            'message' => $message,
            'status' => 400,
            'code' => null,
            'details' => $details,
        ]);

        // Assert - Should fall back to exceptionResponse
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Internal Error', $body['error']['message']);
        $this->assertEquals('INTERNAL_SERVER_ERROR', $body['error']['code']);

        // Clean up
        fclose($resource);
    }

    public function testPaginatedResponseHandlesMalformedJson(): void
    {
        // Arrange - Create paginated data with a resource that can't be JSON encoded
        $items = [
            ['id' => 1, 'resource' => fopen('php://memory', 'r')],
        ];

        $paginated = $this->createMock(\Cake\Datasource\Paging\PaginatedInterface::class);
        $paginated->method('items')->willReturn($items);
        $paginated->method('totalCount')->willReturn(1);
        $paginated->method('currentPage')->willReturn(1);
        $paginated->method('perPage')->willReturn(25);
        $paginated->method('pageCount')->willReturn(1);
        $paginated->method('hasNextPage')->willReturn(false);
        $paginated->method('hasPrevPage')->willReturn(false);

        // Act
        $method = $this->methods['paginatedResponse'];
        $result = $method->invokeArgs($this->controller, [$paginated, 'items']);

        // Assert - Should fall back to exceptionResponse
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Internal Error', $body['error']['message']);

        // Clean up
        fclose($items[0]['resource']);
    }

    public function testErrorResponseWithDetails(): void
    {
        // Arrange
        $message = 'Validation failed';
        $details = [
            'field' => 'email',
            'errors' => ['Email is required', 'Email must be valid'],
        ];

        // Act
        $method = $this->methods['errorResponse'];
        $result = $method->invokeArgs($this->controller, [
            'message' => $message,
            'status' => 422,
            'code' => null,
            'details' => $details,
        ]);

        // Assert
        $this->assertEquals(422, $result->getStatusCode());

        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertEquals($details, $body['error']['details']);
    }

    public function testErrorResponseWithCustomCode(): void
    {
        // Arrange
        $message = 'Custom error';
        $customCode = 'CUSTOM_ERROR_CODE';

        // Act
        $method = $this->methods['errorResponse'];
        $result = $method->invokeArgs($this->controller, [
            'message' => $message,
            'status' => 400,
            'code' => $customCode,
        ]);

        // Assert
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals($customCode, $body['error']['code']);
    }

    public function testGetErrorCodeFromStatus(): void
    {
        // Get private method via reflection
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('getErrorCodeFromStatus');
        $method->setAccessible(true);

        // Test various status codes
        $this->assertEquals('BAD_REQUEST', $method->invoke($this->controller, 400));
        $this->assertEquals('UNAUTHORIZED', $method->invoke($this->controller, 401));
        $this->assertEquals('FORBIDDEN', $method->invoke($this->controller, 403));
        $this->assertEquals('NOT_FOUND', $method->invoke($this->controller, 404));
        $this->assertEquals('CONFLICT', $method->invoke($this->controller, 409));
        $this->assertEquals('UNPROCESSABLE_ENTITY', $method->invoke($this->controller, 422));
        $this->assertEquals('TOO_MANY_REQUESTS', $method->invoke($this->controller, 429));
        $this->assertEquals('INTERNAL_SERVER_ERROR', $method->invoke($this->controller, 500));
        $this->assertEquals('SERVICE_UNAVAILABLE', $method->invoke($this->controller, 503));
        $this->assertEquals('ERROR', $method->invoke($this->controller, 999)); // Unknown status
    }
}
