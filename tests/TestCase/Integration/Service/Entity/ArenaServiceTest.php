<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\ArenaService;
use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class ArenaServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        ArenasFixture::class,
    ];

    protected ArenaService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ArenaService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetArenasReturnsOnlyActiveArenas(): void
    {
        // Arrange
        $this->createArena('Test Arena A', true);
        $this->createArena('Test Arena B', true);
        $this->createArena('Inactive Test Arena', false);

        // Act
        $arenas = $this->service->getArenas();

        // Assert
        $this->assertIsArray($arenas);
        $this->assertCount(4, $arenas); // 2 from fixture (Arena 1, Arena 2) + 2 created here
        foreach ($arenas as $arena) {
            $this->assertTrue($arena->is_active);
        }
    }

    public function testGetArenasReturnsEmptyArrayWhenNoActiveArenas(): void
    {
        // Arrange - Disable all fixture arenas
        $arenasTable = $this->getTableLocator()->get('Arenas');
        $arenasTable->updateAll(['is_active' => false], ['1 = 1']);
        $this->createArena('Inactive Test Arena 2', false);

        // Act
        $arenas = $this->service->getArenas();

        // Assert
        $this->assertIsArray($arenas);
        $this->assertCount(0, $arenas);
    }

    public function testGetArenaReturnsArenaById(): void
    {
        // Arrange
        $arena = $this->createArena('Test Arena', true);

        // Act
        $result = $this->service->getArena($arena->id);

        // Assert
        $this->assertEquals($arena->id, $result->id);
        $this->assertEquals('Test Arena', $result->name);
    }

    public function testGetArenaThrowsExceptionForInvalidId(): void
    {
        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->getArena(99999);
    }

    private function createArena(string $name, bool $isActive): object
    {
        $arenasTable = $this->getTableLocator()->get('Arenas');

        $arena = $arenasTable->newEntity([
            'name' => $name,
            'is_active' => $isActive,
        ]);

        $arenasTable->save($arena);

        return $arena;
    }
}
