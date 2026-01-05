<?php

declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        $builder->setExtensions(['json']);

        // API routes
        $builder->prefix('Api', function (RouteBuilder $routes) {
            // Authentication routes (no auth required)
            $routes->connect('/auth/login', ['controller' => 'Auth', 'action' => 'login']);
            $routes->connect('/auth/register', ['controller' => 'Auth', 'action' => 'register']);
            $routes->connect('/auth/verify-email', ['controller' => 'Auth', 'action' => 'verifyEmail'], ['_method' => 'GET']);
            $routes->connect('/auth/resend-verification', ['controller' => 'Auth', 'action' => 'resendVerification'], ['_method' => 'POST']);

            // Protected routes (JWT required)
            $routes->connect('/auth/me', ['controller' => 'Auth', 'action' => 'me']);
            $routes->connect('/auth/update-email', ['controller' => 'Auth', 'action' => 'updateEmail'], ['_method' => 'PUT']);
            $routes->connect('/auth/change-password', ['controller' => 'Auth', 'action' => 'changePassword'], ['_method' => 'PUT']);

            // Users
            $routes->connect('/users/me', ['controller' => 'Users', 'action' => 'updateProfile'], ['_method' => 'PUT']);

            // Rulesets
            $routes->resources('Rulesets', function (RouteBuilder $routes) {
                $routes->put('/enable', ['controller' => 'Rulesets', 'action' => 'enableRuleset']);
            });

            // Leagues - custom routes BEFORE resources
            $routes->connect('/leagues/my-leagues', ['controller' => 'Leagues', 'action' => 'myLeagues'], ['_method' => 'GET']);
            $routes->connect('/leagues/{id}/generate-schedule', ['controller' => 'Leagues', 'action' => 'generateSchedule'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/leagues/{id}/arenas', ['controller' => 'Leagues', 'action' => 'updateArenas'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);

            // Leagues weeks endpoint
            $routes->connect('/leagues/{leagueId}/weeks', ['controller' => 'Weeks', 'action' => 'index'], ['leagueId' => '[0-9]+', 'pass' => ['leagueId'], '_method' => 'GET']);

            $routes->resources('Leagues');

            // Registrations - custom routes BEFORE resources
            $routes->connect('/registrations/quick-register', ['controller' => 'Registrations', 'action' => 'quickRegister'], ['_method' => 'POST']);
            $routes->connect('/registrations/move', ['controller' => 'Registrations', 'action' => 'move'], ['_method' => 'PUT']);
            $routes->connect('/registrations/{id}/approve', ['controller' => 'Registrations', 'action' => 'approve'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);
            $routes->connect('/registrations/{id}/reject', ['controller' => 'Registrations', 'action' => 'reject'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);

            // Registrations resources
            $routes->resources('Registrations');

            // Matches - custom routes BEFORE resources
            $routes->connect('/matches/{id}/lock', ['controller' => 'Matches', 'action' => 'lock'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/matches/{id}/unlock', ['controller' => 'Matches', 'action' => 'unlock'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/matches/{id}/reset', ['controller' => 'Matches', 'action' => 'reset'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/matches/{id}/complete-round', ['controller' => 'Matches', 'action' => 'completeRound'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/matches/{id}/record-throw', ['controller' => 'Matches', 'action' => 'recordThrow'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'POST']);
            $routes->connect('/matches/{id}/forfeit', ['controller' => 'Matches', 'action' => 'forfeit'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);
            $routes->put('/matches/move', ['controller' => 'Matches', 'action' => 'move']);

            // Matches resources
            $routes->resources('Matches');

            // Rounds
            $routes->get('/rounds/:id/version', ['controller' => 'Rounds', 'action' => 'getVersion'])->setPass(['id'])->setPatterns(['id' => '[0-9]+']);
            $routes->get('/rounds/:id/changes', ['controller' => 'Rounds', 'action' => 'getChanges'])->setPass(['id'])->setPatterns(['id' => '[0-9]+']);

            // Throws
            $routes->connect('/throws/{id}/correct', ['controller' => 'Throws', 'action' => 'correct'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);
            $routes->connect('/throws/{id}/admin-correct', ['controller' => 'Throws', 'action' => 'adminCorrect'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'PUT']);
            $routes->connect('/throws/{id}', ['controller' => 'Throws', 'action' => 'delete'], ['id' => '[0-9]+', 'pass' => ['id'], '_method' => 'DELETE']);

            // Arenas
            $routes->resources('Arenas', ['only' => ['index', 'view']]);

            // Lanes
            $routes->resources('Lanes', ['only' => ['index', 'view']]);

            // Blackout Dates
            $routes->resources('BlackoutDates', ['path' => 'blackout-dates']);

            // Scoring Devices
            $routes->get('/scoring-devices', ['controller' => 'ScoringDevices', 'action' => 'index']);
            $routes->get('/scoring-devices/current', ['controller' => 'ScoringDevices', 'action' => 'current']);
            $routes->connect('/scoring-devices/{id}/enter-scoring-mode', ['controller' => 'ScoringDevices', 'action' => 'enterScoringMode'])->setPass(['id'])->setPatterns(['id' => '[0-9]+'])->setMethods(['PUT']);
            $routes->connect('/scoring-devices/{id}/exit-scoring-mode', ['controller' => 'ScoringDevices', 'action' => 'exitScoringMode'])->setPass(['id'])->setPatterns(['id' => '[0-9]+'])->setMethods(['PUT']);

            // Player Statistics
            $routes->get('/players/:id/statistics', ['controller' => 'PlayerStatistics', 'action' => 'view'])->setPass(['id'])->setPatterns(['id' => '[0-9]+']);

            // Player Axe Names
            $routes->get('/player-axe-names/current', ['controller' => 'PlayerAxeNames', 'action' => 'current']);
            $routes->put('/player-axe-names/current', ['controller' => 'PlayerAxeNames', 'action' => 'updateCurrent']);
            $routes->delete('/player-axe-names/current', ['controller' => 'PlayerAxeNames', 'action' => 'deleteCurrent']);

            // Standings
            $routes->get('/leagues/:leagueId/standings', ['controller' => 'Standings', 'action' => 'index'])->setPass(['leagueId'])->setPatterns(['leagueId' => '[0-9]+']);

            // Tournaments
            $routes->post('/leagues/:leagueId/tournaments', ['controller' => 'Tournaments', 'action' => 'create'])->setPass(['leagueId'])->setPatterns(['leagueId' => '[0-9]+']);

            $routes->resources('Tournaments', function (RouteBuilder $routes) {
                $routes->post('/generate-bracket', ['action' => 'generateBracket']);
                $routes->put('/start', ['action' => 'start']);
                $routes->put('/complete', ['action' => 'complete']);
            });

            $routes->put('/tournaments/:tournamentId/participants/:userId/mark-absent', ['controller' => 'Tournaments', 'action' => 'markAbsent'])->setPass(['tournamentId', 'userId'])->setPatterns(['tournamentId' => '[0-9]+', 'userId' => '[0-9]+']);

            $routes->delete('/tournaments/:tournamentId/participants/:userId/mark-absent', ['controller' => 'Tournaments', 'action' => 'unmarkAbsent'])->setPass(['tournamentId', 'userId'])->setPatterns(['tournamentId' => '[0-9]+', 'userId' => '[0-9]+']);
        });
    });
};
