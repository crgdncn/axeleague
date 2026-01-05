<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\WeekService;
use Cake\Http\Response;

class WeeksController extends ApiController
{
    public function index($leagueId, WeekService $weekService): Response
    {
        $weeks = $weekService->getWeeksByLeague((int) $leagueId);

        return $this->jsonResponse(['weeks' => $weeks]);
    }
}
