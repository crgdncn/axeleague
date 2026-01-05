<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Middleware;

use App\Middleware\JwtAuthenticationMiddleware;
use Cake\Core\Configure;
use Cake\Http\Exception\UnauthorizedException;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Firebase\JWT\JWT;
use Psr\Http\Server\RequestHandlerInterface;

class JwtAuthenticationMiddlewareTest extends TestCase
{
    private JwtAuthenticationMiddleware $middleware;
    private string $jwtSecret = 'test-secret-key';

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new JwtAuthenticationMiddleware();
        Configure::write('Jwt.secret', $this->jwtSecret);
        Configure::write('Jwt.algorithm', 'HS256');
    }

    public function testPublicRouteLoginAllowsAccessWithoutToken(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/auth/login',
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $handlerResponse = new Response(['body' => '{"token":"abc"}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals('{"token":"abc"}', (string) $response->getBody());
    }

    public function testPublicRouteRegisterAllowsAccessWithoutToken(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/auth/register',
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $handlerResponse = new Response(['body' => '{"user":"created"}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals('{"user":"created"}', (string) $response->getBody());
    }

    public function testOptionsRequestSkipsJwtValidation(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => ['REQUEST_METHOD' => 'OPTIONS'],
        ]);

        $handlerResponse = new Response();

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertInstanceOf(Response::class, $response);
    }

    public function testProtectedRouteWithoutTokenThrowsException(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        // Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Missing authentication token');

        // Act
        $this->middleware->process($request, $handler);
    }

    public function testProtectedRouteWithValidTokenAddsIdentityToRequest(): void
    {
        // Arrange
        $userData = ['id' => 1, 'email' => 'test@example.com', 'role' => 'admin'];
        $token = JWT::encode(['data' => (object) $userData], $this->jwtSecret, 'HS256');

        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => [
                'REQUEST_METHOD' => 'GET',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            ],
        ]);

        $handlerResponse = new Response(['body' => '{"success":true}']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->with($this->callback(function ($modifiedRequest) use ($userData) {
                $identity = $modifiedRequest->getAttribute('identity');

                return $identity->id === 1
                    && $identity->email === 'test@example.com'
                    && $identity->role === 'admin';
            }))
            ->willReturn($handlerResponse);

        // Act
        $response = $this->middleware->process($request, $handler);

        // Assert
        $this->assertEquals('{"success":true}', (string) $response->getBody());
    }

    public function testInvalidTokenThrowsException(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => [
                'REQUEST_METHOD' => 'GET',
                'HTTP_AUTHORIZATION' => 'Bearer invalid-token',
            ],
        ]);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        // Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageMatches('/Invalid or expired token/');

        // Act
        $this->middleware->process($request, $handler);
    }

    public function testExpiredTokenThrowsException(): void
    {
        // Arrange
        $userData = ['id' => 1, 'email' => 'test@example.com'];
        $expiredToken = JWT::encode(
            ['data' => (object) $userData, 'exp' => time() - 3600],
            $this->jwtSecret,
            'HS256',
        );

        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => [
                'REQUEST_METHOD' => 'GET',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $expiredToken,
            ],
        ]);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        // Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageMatches('/Invalid or expired token/');

        // Act
        $this->middleware->process($request, $handler);
    }

    public function testAuthorizationHeaderWithoutBearerPrefixThrowsException(): void
    {
        // Arrange
        $request = new ServerRequest([
            'url' => '/api/protected',
            'environment' => [
                'REQUEST_METHOD' => 'GET',
                'HTTP_AUTHORIZATION' => 'some-token',
            ],
        ]);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        // Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Missing authentication token');

        // Act
        $this->middleware->process($request, $handler);
    }
}
