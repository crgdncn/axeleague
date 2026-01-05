<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Entity\ArenaService;
use Cake\Http\Response;

class ArenasController extends ApiController
{
    public function index(ArenaService $arenaService): Response
    {
        $arenas = $arenaService->getArenas();

        return $this->jsonResponse(['arenas' => $arenas]);
    }

    public function view($id, ArenaService $arenaService): Response
    {
        $arena = $arenaService->getArena((int) $id);

        return $this->jsonResponse(['arena' => $arena]);
    }
}
