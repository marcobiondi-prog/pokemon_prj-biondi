<?php

namespace App\Api;

class PokemonApiController
{
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    public function list()
    {
        $limit = (int) ($_GET['limit'] ?? 20);
        $offset = (int) ($_GET['offset'] ?? 0);

        $cacheFile = __DIR__ . '/../../cache/pokemon_list.json';

        // Crea la cartella cache se non esiste
        if (!is_dir(dirname($cacheFile))) {
            mkdir(dirname($cacheFile), 0755, true);
        }

        // Cache valida per 24 ore
        if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 86400) {
            $allPokemons = json_decode(file_get_contents($cacheFile), true);
        } else {
            // Recupera da PokeAPI
            $response = @file_get_contents("https://pokeapi.co/api/v2/pokemon?limit=1000");
            if (!$response) {
                $this->jsonResponse(['error' => 'Impossibile recuperare i pokemon'], 503);
            }

            $data = json_decode($response, true);
            $allPokemons = $data['results'] ?? [];

            // Salva in cache
            file_put_contents($cacheFile, json_encode($allPokemons));
        }

        $pokemons = array_slice($allPokemons, $offset, $limit);
        $formatted = [];

        foreach ($pokemons as $pokemon) {
            $id = (int) substr($pokemon['url'], strrpos($pokemon['url'], '/') - 1, 1);
            if ($pokemon['url']) {
                preg_match('/\/(\d+)\//', $pokemon['url'], $matches);
                $id = $matches[1] ?? 0;
            }

            $formatted[] = [
                'id' => $id,
                'name' => ucfirst($pokemon['name']),
                'image' => "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$id}.png"
            ];
        }

        $this->jsonResponse([
            'pokemons' => $formatted,
            'total' => count($allPokemons),
            'limit' => $limit,
            'offset' => $offset
        ]);
    }

    public function detail()
    {
        $pokemonName = trim($_GET['name'] ?? '');
        if (empty($pokemonName)) {
            $this->jsonResponse(['error' => 'Nome pokemon richiesto'], 400);
        }

        $response = @file_get_contents("https://pokeapi.co/api/v2/pokemon/" . strtolower($pokemonName));
        if (!$response) {
            $this->jsonResponse(['error' => 'Pokemon non trovato'], 404);
        }

        $data = json_decode($response, true);

        $this->jsonResponse([
            'id' => $data['id'] ?? 0,
            'name' => ucfirst($data['name'] ?? ''),
            'types' => array_map(fn($t) => $t['type']['name'], $data['types'] ?? []),
            'stats' => array_reduce($data['stats'] ?? [], function($carry, $stat) {
                $carry[$stat['stat']['name']] = $stat['base_stat'];
                return $carry;
            }, []),
            'image' => $data['sprites']['other']['official-artwork']['front_default'] ?? '',
            'height' => $data['height'] ?? 0,
            'weight' => $data['weight'] ?? 0
        ]);
    }
}
