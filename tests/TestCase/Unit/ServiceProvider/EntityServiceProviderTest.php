<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\ServiceProvider;

use App\Service\Entity\ArenaService;
use App\Service\Entity\BlackoutDateService;
use App\Service\Entity\BracketService;
use App\Service\Entity\EmailVerificationService;
use App\Service\Entity\LaneService;
use App\Service\Entity\LeagueService;
use App\Service\Entity\MatchService;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\PlayerStatisticsService;
use App\Service\Entity\QuickRegisterService;
use App\Service\Entity\RegistrationService;
use App\Service\Entity\RoundService;
use App\Service\Entity\RulesetService;
use App\Service\Entity\ScoringDeviceService;
use App\Service\Entity\ScoringService;
use App\Service\Entity\StandingsService;
use App\Service\Entity\ThrowService;
use App\Service\Entity\TournamentService;
use App\Service\Entity\UserService;
use App\Service\Entity\WeekService;
use App\ServiceProvider\EntityServiceProvider;
use Cake\Core\Container;
use Cake\TestSuite\TestCase;

/**
 * EntityServiceProvider Test
 *
 * Tests entity service registration
 */
class EntityServiceProviderTest extends TestCase
{
    private Container $container;
    private EntityServiceProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();
        $this->provider = new EntityServiceProvider();
        $this->provider->services($this->container);
    }

    public function testArenaServiceCanBeResolved(): void
    {
        $service = $this->container->get(ArenaService::class);

        $this->assertInstanceOf(ArenaService::class, $service);
    }

    public function testBlackoutDateServiceCanBeResolved(): void
    {
        $service = $this->container->get(BlackoutDateService::class);

        $this->assertInstanceOf(BlackoutDateService::class, $service);
    }

    public function testBracketServiceCanBeResolved(): void
    {
        $service = $this->container->get(BracketService::class);

        $this->assertInstanceOf(BracketService::class, $service);
    }

    public function testEmailVerificationServiceCanBeResolved(): void
    {
        $service = $this->container->get(EmailVerificationService::class);

        $this->assertInstanceOf(EmailVerificationService::class, $service);
    }

    public function testLaneServiceCanBeResolved(): void
    {
        $service = $this->container->get(LaneService::class);

        $this->assertInstanceOf(LaneService::class, $service);
    }

    public function testLeagueServiceCanBeResolved(): void
    {
        $service = $this->container->get(LeagueService::class);

        $this->assertInstanceOf(LeagueService::class, $service);
    }

    public function testMatchServiceCanBeResolved(): void
    {
        $service = $this->container->get(MatchService::class);

        $this->assertInstanceOf(MatchService::class, $service);
    }

    public function testPlayerAxeNameServiceCanBeResolved(): void
    {
        $service = $this->container->get(PlayerAxeNameService::class);

        $this->assertInstanceOf(PlayerAxeNameService::class, $service);
    }

    public function testPlayerStatisticsServiceCanBeResolved(): void
    {
        $service = $this->container->get(PlayerStatisticsService::class);

        $this->assertInstanceOf(PlayerStatisticsService::class, $service);
    }

    public function testQuickRegisterServiceCanBeResolved(): void
    {
        $service = $this->container->get(QuickRegisterService::class);

        $this->assertInstanceOf(QuickRegisterService::class, $service);
    }

    public function testRegistrationServiceCanBeResolved(): void
    {
        $service = $this->container->get(RegistrationService::class);

        $this->assertInstanceOf(RegistrationService::class, $service);
    }

    public function testRoundServiceCanBeResolved(): void
    {
        $service = $this->container->get(RoundService::class);

        $this->assertInstanceOf(RoundService::class, $service);
    }

    public function testRulesetServiceCanBeResolved(): void
    {
        $service = $this->container->get(RulesetService::class);

        $this->assertInstanceOf(RulesetService::class, $service);
    }

    public function testScoringDeviceServiceCanBeResolved(): void
    {
        $service = $this->container->get(ScoringDeviceService::class);

        $this->assertInstanceOf(ScoringDeviceService::class, $service);
    }

    public function testScoringServiceCanBeResolved(): void
    {
        $service = $this->container->get(ScoringService::class);

        $this->assertInstanceOf(ScoringService::class, $service);
    }

    public function testStandingsServiceCanBeResolved(): void
    {
        $service = $this->container->get(StandingsService::class);

        $this->assertInstanceOf(StandingsService::class, $service);
    }

    public function testThrowServiceCanBeResolved(): void
    {
        $service = $this->container->get(ThrowService::class);

        $this->assertInstanceOf(ThrowService::class, $service);
    }

    public function testTournamentServiceCanBeResolved(): void
    {
        $service = $this->container->get(TournamentService::class);

        $this->assertInstanceOf(TournamentService::class, $service);
    }

    public function testUserServiceCanBeResolved(): void
    {
        $service = $this->container->get(UserService::class);

        $this->assertInstanceOf(UserService::class, $service);
    }

    public function testWeekServiceCanBeResolved(): void
    {
        $service = $this->container->get(WeekService::class);

        $this->assertInstanceOf(WeekService::class, $service);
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
            $this->assertInstanceOf($serviceClass, $service);
        }
    }
}
