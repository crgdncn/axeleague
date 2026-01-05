<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\ServiceProvider;

use App\Service\ApiAuthService;
use App\Service\Interface\AuthTokenInterface;
use App\Service\JwtAuthTokenService;
use App\ServiceProvider\AppServiceProvider;
use Cake\Core\Container;
use Cake\TestSuite\TestCase;

/**
 * AppServiceProvider Test
 *
 * Tests core application service registration
 */
class AppServiceProviderTest extends TestCase
{
    private Container $container;
    private AppServiceProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();
        $this->provider = new AppServiceProvider();
        $this->provider->services($this->container);
    }

    public function testAuthTokenInterfaceCanBeResolved(): void
    {
        $service = $this->container->get(AuthTokenInterface::class);

        $this->assertInstanceOf(AuthTokenInterface::class, $service);
        $this->assertInstanceOf(JwtAuthTokenService::class, $service);
    }

    public function testApiAuthServiceCanBeResolved(): void
    {
        $service = $this->container->get(ApiAuthService::class);

        $this->assertInstanceOf(ApiAuthService::class, $service);
    }

    public function testApiAuthServiceReceivesAuthTokenDependency(): void
    {
        $service = $this->container->get(ApiAuthService::class);

        // ApiAuthService should receive AuthTokenInterface in constructor
        $this->assertInstanceOf(ApiAuthService::class, $service);

        // Verify it can be constructed (if construction fails, test fails)
        // The fact we got an instance proves dependency injection worked
    }

    public function testAllProvidedServicesCanBeResolved(): void
    {
        // Get the list of services that should be provided
        $reflection = new \ReflectionClass($this->provider);
        $property = $reflection->getProperty('provides');
        $property->setAccessible(true);
        $provides = $property->getValue($this->provider);

        // Ensure all services can be resolved from the container
        foreach ($provides as $serviceClass) {
            $service = $this->container->get($serviceClass);
            $this->assertNotNull($service, "Failed to resolve {$serviceClass} from container");

            // For interface, check it resolves to a concrete class
            if ($serviceClass === AuthTokenInterface::class) {
                $this->assertInstanceOf(JwtAuthTokenService::class, $service);
            } else {
                $this->assertInstanceOf($serviceClass, $service);
            }
        }
    }
}
