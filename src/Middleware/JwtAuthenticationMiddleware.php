<?php

declare(strict_types=1);

namespace App\Middleware;

use Cake\Core\Configure;
use Cake\Http\Exception\UnauthorizedException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class JwtAuthenticationMiddleware implements MiddlewareInterface
{
    protected array $publicRoutes = [
        '/api/auth/login',
        '/api/auth/register',
        '/api/auth/verify-email',
        '/api/auth/resend-verification',
    ];

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $path = $request->getUri()->getPath();

        // Skip JWT validation for public routes
        if ($this->isPublicRoute($path)) {
            return $handler->handle($request);
        }

        // Skip JWT validation for OPTIONS requests (CORS preflight)
        if ($request->getMethod() === 'OPTIONS') {
            return $handler->handle($request);
        }

        $token = $this->getTokenFromRequest($request);

        if (! $token) {
            throw new UnauthorizedException('Missing authentication token');
        }

        try {
            $secret = Configure::read('Jwt.secret');
            $algorithm = Configure::read('Jwt.algorithm', 'HS256');

            $decoded = JWT::decode($token, new Key($secret, $algorithm));

            // Add decoded user data to request
            $request = $request->withAttribute('identity', $decoded->data);
        } catch (\Exception $e) {
            throw new UnauthorizedException('Invalid or expired token: ' . $e->getMessage());
        }

        return $handler->handle($request);
    }

    protected function isPublicRoute(string $path): bool
    {
        foreach ($this->publicRoutes as $route) {
            if (str_starts_with($path, $route)) {
                return true;
            }
        }

        return false;
    }

    protected function getTokenFromRequest(ServerRequestInterface $request): ?string
    {
        $header = $request->getHeaderLine('Authorization');

        if (empty($header)) {
            return null;
        }

        if (preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
