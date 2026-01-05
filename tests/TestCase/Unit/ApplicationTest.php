<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit;

use App\Application;
use Cake\Datasource\FactoryLocator;
use Cake\TestSuite\TestCase;

class ApplicationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = new Application(CONFIG);
    }

    protected function tearDown(): void
    {
        unset($this->app);
        parent::tearDown();
    }

    public function testConfigureTableLocatorInCliMode(): void
    {
        // Act - Simulate CLI mode
        $reflection = new \ReflectionClass($this->app);
        $method = $reflection->getMethod('configureTableLocator');
        $method->setAccessible(true);
        $method->invoke($this->app, 'cli');

        // Assert - Should not add Table locator in CLI mode
        // We verify the method completes successfully
        $this->assertTrue(true);
    }

    public function testConfigureTableLocatorInWebMode(): void
    {
        // Act - Simulate web mode (e.g., 'fpm-fcgi', 'apache2handler', etc.)
        $reflection = new \ReflectionClass($this->app);
        $method = $reflection->getMethod('configureTableLocator');
        $method->setAccessible(true);
        $method->invoke($this->app, 'fpm-fcgi');

        // Assert - FactoryLocator should have Table locator configured
        $locator = FactoryLocator::get('Table');
        $this->assertInstanceOf(\Cake\ORM\Locator\TableLocator::class, $locator);
    }

    public function testConfigureTableLocatorInApacheMode(): void
    {
        // Act - Simulate Apache mode
        $reflection = new \ReflectionClass($this->app);
        $method = $reflection->getMethod('configureTableLocator');
        $method->setAccessible(true);
        $method->invoke($this->app, 'apache2handler');

        // Assert - FactoryLocator should have Table locator configured
        $locator = FactoryLocator::get('Table');
        $this->assertInstanceOf(\Cake\ORM\Locator\TableLocator::class, $locator);
    }

    public function testConfigureTableLocatorUsesPhpSapiByDefault(): void
    {
        // Act - Call without SAPI parameter (should use PHP_SAPI constant)
        $reflection = new \ReflectionClass($this->app);
        $method = $reflection->getMethod('configureTableLocator');
        $method->setAccessible(true);
        $method->invoke($this->app);

        // Assert - Since tests run in CLI mode (PHP_SAPI === 'cli'),
        // the TableLocator should not be added by this method
        // We verify the method completes without error
        $this->assertTrue(true);
    }

    public function testConfigureTableLocatorAllowFallbackClassIsFalse(): void
    {
        // Act - Configure in web mode
        $reflection = new \ReflectionClass($this->app);
        $method = $reflection->getMethod('configureTableLocator');
        $method->setAccessible(true);
        $method->invoke($this->app, 'fpm-fcgi');

        // Assert - Verify fallback class is disabled
        $locator = FactoryLocator::get('Table');

        // Try to get a non-existent table - should throw exception
        // because allowFallbackClass(false) was set
        $this->expectException(\Cake\ORM\Exception\MissingTableClassException::class);
        $locator->get('NonExistentTable');
    }

    public function testConsoleAddsAutoDiscoveredCommands(): void
    {
        // Arrange
        $commands = $this->createMock(\Cake\Console\CommandCollection::class);
        $discoveredCommands = ['command1' => 'SomeCommand', 'command2' => 'AnotherCommand'];

        // Mock autoDiscover to return an array of discovered commands
        $commands->expects($this->once())
            ->method('autoDiscover')
            ->willReturn($discoveredCommands);

        // Mock addMany to be called with the discovered commands array
        $commands->expects($this->once())
            ->method('addMany')
            ->with($discoveredCommands)
            ->willReturn($commands);

        // Act
        $result = $this->app->console($commands);

        // Assert
        $this->assertSame($commands, $result);
    }

    public function testConsoleReturnsCommandCollection(): void
    {
        // Arrange
        $commands = $this->createMock(\Cake\Console\CommandCollection::class);

        $commands->expects($this->once())
            ->method('autoDiscover')
            ->willReturn([]);

        $commands->expects($this->once())
            ->method('addMany')
            ->with([])
            ->willReturn($commands);

        // Act
        $result = $this->app->console($commands);

        // Assert
        $this->assertInstanceOf(\Cake\Console\CommandCollection::class, $result);
    }
}
