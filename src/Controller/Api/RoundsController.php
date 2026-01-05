<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\RoundService;
use Cake\Http\Response;

class RoundsController extends ApiController
{
    public function getVersion($id, RoundService $roundService): Response
    {
        $version = $roundService->getRoundVersion((int) $id);

        return $this->jsonResponse([
            'success' => true,
            'version' => $version,
        ]);
    }

    public function getChanges($id, RoundService $roundService): Response
    {
        $sinceVersion = (int) $this->request->getQuery('since_version', 0);

        $result = $roundService->getRoundChanges((int) $id, $sinceVersion);

        return $this->jsonResponse([
            'success' => true,
            'has_changes' => $result['has_changes'],
            'current_version' => $result['current_version'],
            'round' => $result['round'],
            'changes' => $result['changes'],
        ]);
    }
}
