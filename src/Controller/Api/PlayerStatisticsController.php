<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\PlayerStatisticsService;
use Cake\Http\Response;

class PlayerStatisticsController extends ApiController
{
    public function view($playerId, PlayerStatisticsService $playerStatisticsService): Response
    {
        $user = $this->getCurrentUser();
        $leagueId = $this->request->getQuery('league_id');

        try {
            $statistics = $playerStatisticsService->getPlayerStatistics(
                (int) $playerId,
                $leagueId ? (int) $leagueId : null,
                $user,
            );

            return $this->jsonResponse(['statistics' => $statistics]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }
    }
}
