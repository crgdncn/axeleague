<?php

declare(strict_types=1);

namespace App\Service\Entity;

use App\Model\Enum\LeagueStatus;
use Cake\Chronos\ChronosDate;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class LeagueService
{
    use LocatorAwareTrait;

    public function __construct(
        private readonly ?BlackoutDateService $blackoutDateService = null,
    ) {
        // BlackoutDateService is optional to avoid breaking existing code
        // It will be injected by the DI container when available
    }

    public function createLeague(
        string $name,
        int $rulesetId,
        string $dayOfWeek,
        string $time,
        DateTime|ChronosDate $startDate,
        DateTime|ChronosDate $endDate,
        int $duration,
        bool $isMarathon,
        float $cost,
        int $minPlayers = 12,
        int $maxPlayers = 28,
    ): object {
        $leaguesTable = $this->fetchTable('Leagues');

        $data = [
            'name' => $name,
            'ruleset_id' => $rulesetId,
            'day_of_week' => $dayOfWeek,
            'time' => $time,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => $duration,
            'is_marathon' => $isMarathon,
            'cost' => $cost,
            'min_players' => $minPlayers,
            'max_players' => $maxPlayers,
        ];

        $league = $leaguesTable->newEntity($data);

        if (! $leaguesTable->save($league)) {
            throw new \RuntimeException('Failed to create league');
        }

        return $league;
    }

    public function deleteLeague(int $id): bool
    {
        $leaguesTable = $this->fetchTable('Leagues');
        $registrationsTable = $this->fetchTable('Registrations');
        $weeksTable = $this->fetchTable('Weeks');

        // Check if there are any registrations for this league
        $registrationCount = $registrationsTable->find()
            ->where(['league_id' => $id])
            ->count();

        if ($registrationCount > 0) {
            throw new \RuntimeException(
                "Cannot delete league with {$registrationCount} registration(s). "
                . 'Please move or remove all registrations first.',
            );
        }

        // Check if schedule has been generated (weeks/matches exist)
        $weekCount = $weeksTable->find()
            ->where(['league_id' => $id])
            ->count();

        if ($weekCount > 0) {
            throw new \RuntimeException(
                'Cannot delete league with generated schedule. '
                . 'Please delete the schedule first or contact support.',
            );
        }

        $league = $leaguesTable->get($id);

        if (! $leaguesTable->delete($league)) {
            throw new \RuntimeException('Failed to delete league');
        }

        return true;
    }

    public function updateLeague(
        int $id,
        string $name,
        int $rulesetId,
        string $dayOfWeek,
        string $time,
        DateTime|ChronosDate $startDate,
        DateTime|ChronosDate $endDate,
        int $duration,
        bool $isMarathon,
        float $cost,
        int $minPlayers = 12,
        int $maxPlayers = 28,
    ): object {
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->get($id);

        // Track if schedule-affecting fields changed
        $dateFieldsChanged = (
            $league->start_date != $startDate
            || $league->duration != $duration
            || $league->day_of_week != $dayOfWeek
        );

        $data = [
            'name' => $name,
            'ruleset_id' => $rulesetId,
            'day_of_week' => $dayOfWeek,
            'time' => $time,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => $duration,
            'is_marathon' => $isMarathon,
            'cost' => $cost,
            'min_players' => $minPlayers,
            'max_players' => $maxPlayers,
        ];

        $league = $leaguesTable->patchEntity($league, $data);

        if (! $leaguesTable->save($league)) {
            throw new \RuntimeException('Failed to update league');
        }

        // If dates/duration changed and schedule was already generated, regenerate weeks
        if ($dateFieldsChanged && $league->schedule_generated) {
            $this->regenerateWeeks($league);
        }

        return $league;
    }

    /**
     * Regenerate weeks for a league while preserving existing matches
     * Deletes all weeks and regenerates them with blackout logic
     *
     * @param object $league The league to regenerate weeks for
     * @return void
     */
    protected function regenerateWeeks(object $league): void
    {
        $weeksTable = $this->fetchTable('Weeks');
        $matchesTable = $this->fetchTable('Matches');

        // Get all match data for this league to preserve it
        $matches = $matchesTable->find()
            ->where(['league_id' => $league->id])
            ->toArray();

        // Extract match data before deletion (matches will be cascade-deleted with weeks)
        $matchData = [];
        foreach ($matches as $match) {
            $matchData[] = [
                'league_id' => $match->league_id,
                'player1_id' => $match->player1_id,
                'player2_id' => $match->player2_id,
                'match_order' => $match->match_order,
                'status' => $match->status,
            ];
        }

        // Delete all existing weeks (will cascade delete matches)
        $weeksTable->deleteAll(['league_id' => $league->id]);

        // Generate new weeks with blackout logic
        $this->generateWeeks($league);

        // Get newly created weeks
        $newWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->orderBy(['week_number' => 'ASC'])
            ->toArray();

        // Recreate matches and assign to new weeks in order
        $weekIndex = 0;
        foreach ($matchData as $data) {
            $week = $newWeeks[$weekIndex % count($newWeeks)];
            $data['week_id'] = $week->id;

            $match = $matchesTable->newEntity($data);
            $matchesTable->save($match);
            $weekIndex++;
        }
    }

    public function generateSchedule(int $leagueId): object
    {
        $leaguesTable = $this->fetchTable('Leagues', );

        $league = $leaguesTable->get(
            $leagueId,
            contain: [
                'Registrations' => function ($q) {
                    return $q->where(['status' => 'approved']);
                },
                'Arenas.Lanes',
            ],
        );

        if ($league->schedule_generated) {
            throw new \RuntimeException('Schedule already generated');
        }

        // Check that at least one arena is selected
        if (empty($league->arenas) || count($league->arenas) === 0) {
            throw new \RuntimeException('At least one arena must be selected before generating schedule');
        }

        $approvedRegistrations = $league->registrations;
        $playerCount = count($approvedRegistrations);

        if ($playerCount < $league->min_players) {
            throw new \RuntimeException("League must have at least {$league->min_players} players");
        }

        // Generate weeks
        $this->generateWeeks($league);

        // Generate round-robin matches
        $this->generateRoundRobinMatches($league, $approvedRegistrations);

        $league->schedule_generated = true;
        $leaguesTable->save($league);

        return $league;
    }

    /**
     * Generate weeks for a league, accounting for blackout dates
     * Creates week-off markers when weeks fall on blackouts and shifts remaining weeks
     *
     * @param object $league The league to generate weeks for
     * @return void
     */
    protected function generateWeeks(object $league): void
    {
        $weeksTable = $this->fetchTable('Weeks');
        $currentDate = DateTime::parse($league->start_date);
        $weeksGenerated = 0;

        while ($weeksGenerated < $league->duration) {
            // Check if current date falls on a blackout
            $blackout = $this->blackoutDateService?->isDateBlackedOut($currentDate);

            if ($blackout) {
                // Create week-off marker
                $week = $weeksTable->newEntity([
                    'league_id' => $league->id,
                    'week_number' => null,
                    'scheduled_date' => $currentDate,
                    'is_week_off' => true,
                    'week_off_reason' => $blackout->name,
                ]);

                $weeksTable->save($week);

                // Skip to end of blackout period
                $endDate = DateTime::parse($blackout->end_date);
                $currentDate = $endDate->modify('+1 day');

                // Align to the correct day of week
                $currentDate = $this->getNextDayOfWeek($currentDate, $league->day_of_week);
            } else {
                // Create normal week
                $week = $weeksTable->newEntity([
                    'league_id' => $league->id,
                    'week_number' => ++$weeksGenerated,
                    'scheduled_date' => $currentDate,
                    'is_week_off' => false,
                    'week_off_reason' => null,
                ]);

                $weeksTable->save($week);

                // Move to next week
                $currentDate = $currentDate->modify('+1 week');
            }
        }
    }

    /**
     * Generate matches ensuring each player plays exactly 4 matches per week
     * Allows repeat matchups when there aren't enough players for unique pairings
     */
    protected function generateRoundRobinMatches(object $league, array $registrations): void
    {
        $matchesTable = $this->fetchTable('Matches');
        $weeksTable = $this->fetchTable('Weeks');

        // Only get regular weeks (exclude week-off periods)
        $weeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->orderBy(['week_number' => 'ASC'])
            ->toArray();

        $players = collection($registrations)
            ->map(fn($r) => $r->user_id)
            ->toArray();
        $playerCount = count($players);

        // Each player plays 4 matches per week
        $matchesPerPlayerPerWeek = 4;

        // Total matches per week = (players * matches_per_player) / 2
        // (divide by 2 because each match involves 2 players)
        $matchesPerWeek = (int) ($playerCount * $matchesPerPlayerPerWeek / 2);

        // Generate all unique matchups
        $allMatchups = [];
        for ($i = 0; $i < $playerCount; $i++) {
            for ($j = $i + 1; $j < $playerCount; $j++) {
                $allMatchups[] = [$players[$i], $players[$j]];
            }
        }

        // Shuffle matchups for variety
        shuffle($allMatchups);

        $matchOrder = 1;
        $matchupIndex = 0;

        foreach ($weeks as $week) {
            // Track how many matches each player has this week
            $playerMatchCounts = array_fill_keys($players, 0);
            $weekMatches = [];

            // Keep adding matches until we have enough for this week
            $attempts = 0;
            $maxAttempts = $matchesPerWeek * 10; // Prevent infinite loops

            while (count($weekMatches) < $matchesPerWeek && $attempts < $maxAttempts) {
                $attempts++;

                // Get next matchup (cycle through all matchups, allowing repeats)
                $matchup = $allMatchups[$matchupIndex % count($allMatchups)];
                $matchupIndex++;

                [$player1, $player2] = $matchup;

                // Check if both players can still play more matches this week
                if (
                    $playerMatchCounts[$player1] < $matchesPerPlayerPerWeek
                    && $playerMatchCounts[$player2] < $matchesPerPlayerPerWeek
                ) {
                    $weekMatches[] = $matchup;
                    $playerMatchCounts[$player1]++;
                    $playerMatchCounts[$player2]++;
                }
            }

            // Save all matches for this week
            foreach ($weekMatches as $matchup) {
                [$player1, $player2] = $matchup;

                $matchEntity = $matchesTable->newEntity([
                    'league_id' => $league->id,
                    'week_id' => $week->id,
                    'player1_id' => $player1,
                    'player2_id' => $player2,
                    'match_order' => $matchOrder++,
                    'status' => 'scheduled',
                ]);

                $matchesTable->save($matchEntity);
            }
        }
    }

    /**
     * Get the next occurrence of a specific day of the week from a given date
     * If the date is already on the target day, returns that date
     *
     * @param DateTime $date Starting date
     * @param string $dayOfWeek Target day (e.g., 'monday', 'tuesday')
     * @return DateTime Date adjusted to next occurrence of day
     */
    protected function getNextDayOfWeek(DateTime $date, string $dayOfWeek): DateTime
    {
        $result = clone $date;
        $targetDay = strtolower($dayOfWeek);
        $currentDay = strtolower($result->format('l'));

        // If already on the target day, return as-is
        if ($currentDay === $targetDay) {
            return $result;
        }

        // Otherwise, find next occurrence
        return $result->modify("next {$targetDay}");
    }

    /**
     * Get a single league by ID with optional associations
     *
     * @param int $leagueId League ID
     * @param array $contain Associations to load
     * @return object League entity
     */
    public function getLeague(int $leagueId, array $contain = []): object
    {
        $leaguesTable = $this->fetchTable('Leagues');

        return $leaguesTable->get($leagueId, contain: $contain);
    }

    /**
     * Get filtered leagues query with associations
     *
     * @param LeagueStatus|null $status Filter by status enum (null returns all leagues)
     * @return object Query object ready for pagination
     */
    public function getFilteredQuery(?LeagueStatus $status): object
    {
        $leaguesTable = $this->fetchTable('Leagues');

        $query = $leaguesTable->find()
            ->contain(['Rulesets', 'Registrations', 'Arenas'])
            ->orderBy(['Leagues.start_date' => 'DESC']);

        if ($status === null) {
            return $query;
        }

        $today = new DateTime('today');

        return match ($status) {
            LeagueStatus::UPCOMING => $query->where([
                'Leagues.start_date >' => $today,
                'Leagues.schedule_generated' => false,
            ]),
            LeagueStatus::ACTIVE => $query->where([
                'OR' => [
                    [
                        'Leagues.start_date <=' => $today,
                        'Leagues.end_date >=' => $today,
                    ],
                    [
                        'Leagues.schedule_generated' => true,
                        'Leagues.end_date >=' => $today,
                    ],
                ],
            ]),
            LeagueStatus::COMPLETED => $query->where([
                'Leagues.end_date <' => $today,
            ]),
        };
    }

    /**
     * Update league arenas with conflict checking
     *
     * @param int $leagueId League ID
     * @param array $arenaIds Array of arena IDs to assign
     * @return object Updated league entity
     * @throws \RuntimeException if arena conflict exists
     */
    public function updateLeagueArenas(int $leagueId, array $arenaIds): object
    {
        $leaguesTable = $this->fetchTable('Leagues');
        $arenasTable = $this->fetchTable('Arenas');

        $league = $leaguesTable->get($leagueId);

        // Check for conflicts with other leagues on the same day/time
        $conflictingLeagues = $leaguesTable->find()
            ->contain(['Arenas'])
            ->where([
                'Leagues.id !=' => $leagueId,
                'Leagues.day_of_week' => $league->day_of_week,
                'Leagues.time' => $league->time,
            ])
            ->all();

        foreach ($conflictingLeagues as $conflictingLeague) {
            if (!empty($conflictingLeague->arenas)) {
                $conflictingArenaIds = collection($conflictingLeague->arenas)
                    ->map(fn($a) => $a->id)
                    ->toArray();

                $overlappingArenas = collection($arenaIds)
                    ->filter(fn($id) => in_array($id, $conflictingArenaIds, true))
                    ->toArray();

                if (!empty($overlappingArenas)) {
                    $arenaNames = $arenasTable->find()
                        ->where(['id IN' => $overlappingArenas])
                        ->all()
                        ->extract('name')
                        ->toArray();

                    throw new \RuntimeException(
                        "Arena conflict: {$conflictingLeague->name} is already using "
                        . implode(', ', $arenaNames) . " on {$league->day_of_week} at {$league->time}",
                    );
                }
            }
        }

        // Link arenas to league (replaces existing associations)
        $arenas = $arenasTable->find()
            ->where(['Arenas.id IN' => $arenaIds])
            ->all();

        // $leaguesTable->Arenas was causing some issues getting mocks to work
        // This is a workaround that will be fixed at a later date
        $leaguesTable->getAssociation('Arenas')->replaceLinks($league, $arenas->toArray());

        // Reload with associations
        return $leaguesTable->get($leagueId, contain: ['Arenas']);
    }

    /**
     * Get leagues where a user has matches
     *
     * @param int $userId User ID
     * @return array Array of league entities
     */
    public function getMyLeagues(int $userId): array
    {
        $matchesTable = $this->fetchTable('Matches');

        // Get all matches for the user with league information
        $matches = $matchesTable->find()
            ->contain(['Leagues.Rulesets'])
            ->where([
                'OR' => [
                    ['Matches.player1_id' => $userId],
                    ['Matches.player2_id' => $userId],
                ],
            ])
            ->all();

        if ($matches->isEmpty()) {
            return [];
        }

        // Extract unique leagues and sort by created date descending
        $leaguesById = [];
        foreach ($matches as $match) {
            if ($match->league && !isset($leaguesById[$match->league->id])) {
                $leaguesById[$match->league->id] = $match->league;
            }
        }

        $leagues = collection($leaguesById)->values()->toArray();
        usort($leagues, fn($a, $b) => $b->created <=> $a->created);

        return $leagues;
    }

    /**
     * Complete a league and snapshot all player axe names
     *
     * This should be called when a league finishes to preserve the axe names
     * that players used during the league for historical accuracy.
     *
     * @param int $leagueId League ID
     * @param PlayerAxeNameService $axeNameService Service for managing axe names
     * @return void
     */
    public function completeLeague(int $leagueId, PlayerAxeNameService $axeNameService): void
    {
        $registrationsTable = $this->fetchTable('Registrations');

        // Get all approved registrations for this league
        $registrations = $registrationsTable->find()
            ->where([
                'league_id' => $leagueId,
                'status' => 'approved',
            ])
            ->all();

        // Snapshot each player's current axe name for this league
        foreach ($registrations as $registration) {
            $axeNameService->snapshotLeagueName($registration->user_id, $leagueId);
        }
    }
}
