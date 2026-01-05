<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Middleware;

use App\Middleware\ContainerMiddleware;
use Cake\Core\Container;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

class ContainerMiddlewareTest extends TestCase
{
    public function testAttachesContainerToRequest(): void
    {
        // Arrange
        $container = new Container();
        $middleware = new ContainerMiddleware($container);

        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $handlerResponse = new Response(['body' => '{"success":true}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->with($this->callback(function ($modifiedRequest) use ($container) {
                return $modifiedRequest->getAttribute('container') === $container;
            }))
            ->willReturn($handlerResponse);

        // Act
        $response = $middleware->process($request, $handler);

        // Assert
        $this->assertEquals('{"success":true}', (string) $response->getBody());
    }

    public function testContainerIsAccessibleFromRequestAttribute(): void
    {
        // Arrange
        $container = new Container();
        $middleware = new ContainerMiddleware($container);

        $request = new ServerRequest([
            'url' => '/api/test',
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $capturedRequest = null;
        $handlerResponse = new Response();

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->willReturnCallback(function ($req) use (&$capturedRequest, $handlerResponse) {
                $capturedRequest = $req;

                return $handlerResponse;
            });

        // Act
        $middleware->process($request, $handler);

        // Assert
        $this->assertNotNull($capturedRequest);
        $this->assertInstanceOf(Container::class, $capturedRequest->getAttribute('container'));
        $this->assertSame($container, $capturedRequest->getAttribute('container'));
    }
}
