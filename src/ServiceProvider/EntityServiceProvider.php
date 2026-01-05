<?php

declare(strict_types=1);

namespace App\ServiceProvider;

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
use Cake\Core\ContainerInterface;
use Cake\Core\ServiceProvider;

/**
 * Entity Service Provider
 *
 * Registers all entity services with the dependency injection container
 */
class EntityServiceProvider extends ServiceProvider
{
    /**
     * @var array<string>
     */
    protected array $provides = [
        ArenaService::class,
        BlackoutDateService::class,
        BracketService::class,
        EmailVerificationService::class,
        LaneService::class,
        LeagueService::class,
        MatchService::class,
        PlayerAxeNameService::class,
        PlayerStatisticsService::class,
        QuickRegisterService::class,
        RegistrationService::class,
        RoundService::class,
        RulesetService::class,
        ScoringDeviceService::class,
        ScoringService::class,
        StandingsService::class,
        ThrowService::class,
        TournamentService::class,
        UserService::class,
        WeekService::class,
    ];

    /**
     * Register entity services to the dependency injection container
     *
     * @param  ContainerInterface  $container  The container to register services with
     */
    public function services($container): void
    {
        $container->add(ArenaService::class, function () {
            return new ArenaService();
        });

        $container->add(BlackoutDateService::class, function () {
            return new BlackoutDateService();
        });

        $container->add(EmailVerificationService::class, function () {
            return new EmailVerificationService();
        });

        $container->add(LaneService::class, function () {
            return new LaneService();
        });

        // LeagueService depends on BlackoutDateService
        $container->add(LeagueService::class, function () use ($container) {
            return new LeagueService($container->get(BlackoutDateService::class));
        });

        $container->add(MatchService::class, function () {
            return new MatchService();
        });

        $container->add(PlayerAxeNameService::class, function () {
            return new PlayerAxeNameService();
        });

        $container->add(PlayerStatisticsService::class, function () {
            return new PlayerStatisticsService();
        });

        $container->add(RegistrationService::class, function () {
            return new RegistrationService();
        });

        // QuickRegisterService depends on RegistrationService
        $container->add(QuickRegisterService::class, function () use ($container) {
            return new QuickRegisterService($container->get(RegistrationService::class));
        });

        $container->add(RoundService::class, function () {
            return new RoundService();
        });

        $container->add(RulesetService::class, function () {
            return new RulesetService();
        });

        $container->add(ScoringDeviceService::class, function () {
            return new ScoringDeviceService();
        });

        $container->add(ScoringService::class, function () {
            return new ScoringService();
        });

        $container->add(ThrowService::class, function () {
            return new ThrowService();
        });

        $container->add(UserService::class, function () {
            return new UserService();
        });

        $container->add(WeekService::class, function () {
            return new WeekService();
        });

        $container->add(StandingsService::class, function () {
            return new StandingsService();
        });

        $container->add(BracketService::class, function () {
            return new BracketService();
        });

        // TournamentService depends on StandingsService, BracketService, and PlayerAxeNameService
        $container->add(TournamentService::class, function () use ($container) {
            return new TournamentService(
                $container->get(StandingsService::class),
                $container->get(BracketService::class),
                $container->get(PlayerAxeNameService::class),
            );
        });
    }
}
