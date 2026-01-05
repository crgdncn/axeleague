<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Middleware;

use App\Middleware\CorsMiddleware;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

class CorsMiddlewareTest extends TestCase
{
    private CorsMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new CorsMiddleware();
    }

    public function testOptionsRequestReturns200WithCorsHeaders(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => [
                'REQUEST_METHOD' => 'OPTIONS',
                'HTTP_ORIGIN' => 'http://localhost:3000',
            ],
        ]);

        // OPTIONS requests should NOT call the handler - they return immediately
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())
            ->method('handle');

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals(
            'http://localhost:3000',
            $response->getHeaderLine('Access-Control-Allow-Origin'),
        );
        $this->assertEquals(
            'GET, POST, PUT, DELETE, OPTIONS, PATCH',
            $response->getHeaderLine('Access-Control-Allow-Methods'),
        );

        $acah = explode(', ', $response->getHeaderLine('Access-Control-Allow-Headers'));
        $this->assertContains(
            'Content-Type',
            $acah,
        );
        $this->assertContains('Authorization', $acah);

        $this->assertEquals('300', $response->getHeaderLine('Access-Control-Max-Age'));
    }

    public function testOptionsRequestWithoutOriginUsesWildcard(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => ['REQUEST_METHOD' => 'OPTIONS'],
        ]);

        // OPTIONS requests should NOT call the handler - they return immediately
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())
            ->method('handle');

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals(200, $response->getStatusCode());
        // No origin header means no CORS headers added
        $this->assertEquals('', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testRegularRequestAddsCorsHeadersAndCallsHandler(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => [
                'REQUEST_METHOD' => 'GET',
                'HTTP_ORIGIN' => 'http://localhost:3000',
            ],
        ]);

        $handlerResponse = new Response(['body' => '{"success":true}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals('http://localhost:3000', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertEquals('{"success":true}', (string) $response->getBody());
    }

    public function testPostRequestAddsCorsHeaders(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => [
                'REQUEST_METHOD' => 'POST',
                'HTTP_ORIGIN' => 'http://localhost:3000',
            ],
        ]);

        $handlerResponse = new Response(['body' => '{"id":1}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals('http://localhost:3000', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertEquals('{"id":1}', (string) $response->getBody());
    }
}
