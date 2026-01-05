<?php

declare(strict_types=1);

namespace App;

use App\Middleware\CorsMiddleware;
use App\Middleware\JwtAuthenticationMiddleware;
use App\ServiceProvider\AppServiceProvider;
use App\ServiceProvider\EntityServiceProvider;
use App\ServiceProvider\RequestValidationProvider;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Datasource\FactoryLocator;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\ORM\Locator\TableLocator;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\Console\CommandCollection;

class Application extends BaseApplication
{
    public function bootstrap(): void
    {
        parent::bootstrap();

        // Load Migrations plugin
        $this->addPlugin('Migrations');
        $this->addPlugin('Bake');
        $this->addPlugin('Cake/Queue');

        if (Configure::read('debug')) {
            $this->addPlugin('Cake/Repl');
        }

        $this->configureTableLocator();
    }

    /**
     * Configure the table locator for non-CLI environments
     * Protected to allow testing with different SAPI values
     */
    protected function configureTableLocator(?string $sapi = null): void
    {
        $sapi = $sapi ?? PHP_SAPI;

        if ($sapi !== 'cli') {
            FactoryLocator::add(
                'Table',
                (new TableLocator())->allowFallbackClass(false),
            );
        }
    }

    /**
     * @param CommandCollection $commands The command collection to update
     * @return CommandCollection
     */
    public function console(CommandCollection $commands): CommandCollection
    {
        $commands->addMany($commands->autoDiscover());

        return $commands;
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue
            // CORS middleware - must be first to handle preflight requests
            ->add(new CorsMiddleware())

            // Catch any exceptions in the lower layers
            ->add(new ErrorHandlerMiddleware(Configure::read('Error'), $this))

            // Handle plugin/theme assets
            ->add(new AssetMiddleware([
                'cacheTime' => Configure::read('Asset.cacheTime'),
            ]))

            // Add routing middleware
            ->add(new RoutingMiddleware($this))

            // Parse various types of encoded request bodies
            ->add(new BodyParserMiddleware())

            // JWT Authentication Middleware
            ->add(new JwtAuthenticationMiddleware());

        return $middlewareQueue;
    }

    public function services(ContainerInterface $container): void
    {
        $container->addServiceProvider(new AppServiceProvider());
        $container->addServiceProvider(new EntityServiceProvider());
        $container->addServiceProvider(new RequestValidationProvider());
    }
}
