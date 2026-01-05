<?php

namespace App\ServiceProvider;

use App\Validator\Request\ChangePasswordRequest;
use App\Validator\Request\CorrectThrowRequest;
use App\Validator\Request\CreateBlackoutDateRequest;
use App\Validator\Request\CreateLeagueRequest;
use App\Validator\Request\CreateRegistrationRequest;
use App\Validator\Request\CreateRulesetRequest;
use App\Validator\Request\CreateTournamentRequest;
use App\Validator\Request\ExitScoringModeRequest;
use App\Validator\Request\ForfeitMatchRequest;
use App\Validator\Request\GetLeaguesRequest;
use App\Validator\Request\GetMatchesRequest;
use App\Validator\Request\LockMatchRequest;
use App\Validator\Request\LoginRequest;
use App\Validator\Request\MoveMatchRequest;
use App\Validator\Request\MoveRegistrationsRequest;
use App\Validator\Request\QuickRegisterRequest;
use App\Validator\Request\RecordThrowRequest;
use App\Validator\Request\RegisterRequest;
use App\Validator\Request\ResendVerificationRequest;
use App\Validator\Request\ResetMatchRequest;
use App\Validator\Request\UpdateArenasRequest;
use App\Validator\Request\UpdateAxeNameRequest;
use App\Validator\Request\UpdateBlackoutDateRequest;
use App\Validator\Request\UpdateEmailRequest;
use App\Validator\Request\UpdateLeagueRequest;
use App\Validator\Request\UpdateProfileRequest;
use App\Validator\Request\UpdateRulesetRequest;
use Cake\Collection\Collection;
use Cake\Core\ContainerInterface;
use Cake\Core\ServiceProvider;

class RequestValidationProvider extends ServiceProvider
{
    /**
     * @var array<string>
     */
    protected array $provides = [
        ChangePasswordRequest::class,
        CorrectThrowRequest::class,
        CreateBlackoutDateRequest::class,
        CreateLeagueRequest::class,
        CreateRegistrationRequest::class,
        CreateRulesetRequest::class,
        CreateTournamentRequest::class,
        ExitScoringModeRequest::class,
        ForfeitMatchRequest::class,
        GetLeaguesRequest::class,
        GetMatchesRequest::class,
        LockMatchRequest::class,
        LoginRequest::class,
        MoveMatchRequest::class,
        MoveRegistrationsRequest::class,
        QuickRegisterRequest::class,
        RecordThrowRequest::class,
        RegisterRequest::class,
        ResendVerificationRequest::class,
        ResetMatchRequest::class,
        UpdateArenasRequest::class,
        UpdateAxeNameRequest::class,
        UpdateBlackoutDateRequest::class,
        UpdateEmailRequest::class,
        UpdateLeagueRequest::class,
        UpdateProfileRequest::class,
        UpdateRulesetRequest::class,
    ];

    public function services(ContainerInterface $container): void
    {
        (new collection($this->provides))
            ->each(function ($class) use ($container) {
                $container->add(
                    $class,
                    fn() => new $class(),
                );
            });
    }
}
