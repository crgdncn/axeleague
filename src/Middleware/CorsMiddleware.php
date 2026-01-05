<?php

declare(strict_types=1);

namespace App\Middleware;

use Cake\Core\Configure;
use Cake\Http\CorsBuilder;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CorsMiddleware implements MiddlewareInterface
{
    private array $allowedOrigins;

    public function __construct()
    {
        // Read allowed origins from configuration
        // Falls back to localhost:3000 if not configured
        $this->allowedOrigins = Configure::read('Cors.allowedOrigins', ['http://localhost:3000']);
    }

    public function process(
        ServerRequestInterface|ServerRequest $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        // Handle OPTIONS preflight requests immediately
        if ($request->getMethod() === 'OPTIONS') {
            $response = new Response();
            $response = $response->withStatus(200);
        } else {
            $response = $handler->handle($request);
        }

        /**
         * @var CorsBuilder $builder
         */
        $builder = $response->cors($request);

        return $builder->allowOrigin($this->allowedOrigins)
            ->allowMethods(['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'PATCH'])
            ->allowHeaders(['Content-Type', 'Authorization', 'X-Requested-With'])
            ->allowCredentials()
            ->exposeHeaders(['Content-Length', 'Content-Type'])
            ->maxAge(300)
            ->build();
    }
}
