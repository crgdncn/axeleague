<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\StandingsService;
use Cake\Http\Response;

class StandingsController extends ApiController
{
    /**
     * Get league standings
     *
     * GET /api/leagues/{leagueId}/standings
     *
     * @param int $leagueId The league ID
     * @param StandingsService $standingsService Injected standings service
     * @param PlayerAxeNameService $axeNameService Injected axe name service
     * @return Response JSON response with standings
     */
    public function index($leagueId, StandingsService $standingsService, PlayerAxeNameService $axeNameService): Response
    {
        try {
            $standings = $standingsService->getLeagueStandings((int) $leagueId, $axeNameService);

            return $this->jsonResponse([
                'standings' => $standings,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }
}
