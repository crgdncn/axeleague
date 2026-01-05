<?php

declare(strict_types=1);

namespace App\ServiceProvider;

use App\Job\SendPasswordChangedEmailJob;
use App\Mailer\UserMailer;
use App\Service\ApiAuthService;
use App\Service\Interface\AuthTokenInterface;
use App\Service\JwtAuthTokenService;
use App\Service\QueueService;
use Cake\Core\ContainerInterface;
use Cake\Core\ServiceProvider;

/**
 * Application Service Provider
 *
 * Registers core application services with the dependency injection container
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<string>
     */
    protected array $provides = [
        AuthTokenInterface::class,
        ApiAuthService::class,
        QueueService::class,
        UserMailer::class,
        SendPasswordChangedEmailJob::class,
    ];

    /**
     * Register core services to the dependency injection container
     *
     * @param  ContainerInterface  $container  The container to register services with
     */
    public function services($container): void
    {
        $container->add(AuthTokenInterface::class, function () {
            return new JwtAuthTokenService();
        });

        $container->add(ApiAuthService::class, function () use ($container) {
            return new ApiAuthService($container->get(AuthTokenInterface::class));
        });

        $container->add(QueueService::class, function () {
            return new QueueService();
        });

        $container->add(UserMailer::class, function () {
            return new UserMailer();
        });

        $container->add(SendPasswordChangedEmailJob::class, function () use ($container) {
            return new SendPasswordChangedEmailJob($container->get(UserMailer::class));
        });
    }
}
