<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\LaneService;
use Cake\Http\Response;

class LanesController extends ApiController
{
    public function index(LaneService $laneService): Response
    {
        $lanes = $laneService->getLanes();

        return $this->jsonResponse(['lanes' => $lanes]);
    }

    public function view($id, LaneService $laneService): Response
    {
        $lane = $laneService->getLane((int) $id);

        return $this->jsonResponse(['lane' => $lane]);
    }
}
