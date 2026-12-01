<?php

namespace App\Api;

use App\PokeApiService;

require_once __DIR__ . '/../app/PokeApiService.php';

class PokemonApiController
{
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function list()
    {
        $limit = (int) ($_GET['limit'] ?? PokeApiService::MAX_POKEMON_ID);
        $offset = (int) ($_GET['offset'] ?? 0);

        $res = PokeApiService::getAllPokemonList($limit, $offset);

        $this->jsonResponse([
            'pokemons' => $res['pokemons'],
            'total'    => $res['total'],
            'limit'    => $limit,
            'offset'   => $offset
        ]);
    }

    public function detail()
    {
        $identifier = trim((string) ($_GET['id'] ?? $_GET['name'] ?? ''));
        if ($identifier === '') {
            $this->jsonResponse(['error' => 'ID o nome pokemon richiesto'], 400);
        }

        $pokemon = PokeApiService::getPokemonByIdOrName($identifier);
        if (!$pokemon) {
            $this->jsonResponse(['error' => 'Pokemon non trovato'], 404);
        }

        $this->jsonResponse($pokemon);
    }
}

