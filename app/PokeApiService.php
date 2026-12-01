<?php

namespace App;

/**
 * Servizio per il database mondiale dei Pokémon (PokéAPI v2 — Pokédex Nazionale 1..1025)
 * con cache locale veloce, traduzione dei 18 tipi in italiano e sprite GIF animati.
 */
class PokeApiService
{
    public const MAX_POKEMON_ID = 1025;

    private const TYPE_MAP_IT = [
        'fire'     => 'Fuoco',
        'water'    => 'Acqua',
        'grass'    => 'Erba',
        'electric' => 'Elettro',
        'ice'      => 'Ghiaccio',
        'fighting' => 'Lotta',
        'poison'   => 'Veleno',
        'ground'   => 'Terra',
        'flying'   => 'Volante',
        'psychic'  => 'Psico',
        'bug'      => 'Insetto',
        'rock'     => 'Roccia',
        'ghost'    => 'Spettro',
        'dragon'   => 'Drago',
        'dark'     => 'Buio',
        'steel'    => 'Acciaio',
        'fairy'    => 'Folletto',
        'normal'   => 'Normale',
    ];

    private static function cacheDir(): string
    {
        $dir = __DIR__ . '/../cache/pokeapi';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private static function httpGet(string $url): ?string
    {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 8,
                'header'  => "User-Agent: PokeChallengeApp/2.0\r\nAccept: application/json\r\n",
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        return $res !== false ? $res : null;
    }

    public static function translateType(?string $enType): ?string
    {
        if (!$enType) {
            return null;
        }
        $key = strtolower(trim($enType));
        return self::TYPE_MAP_IT[$key] ?? ucfirst($key);
    }

    public static function getAnimatedGifUrl(int $id): string
    {
        return "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$id}.gif";
    }

    public static function getGen5GifUrl(int $id): string
    {
        return "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/versions/generation-v/black-white/animated/{$id}.gif";
    }

    public static function getArtworkUrl(int $id): string
    {
        return "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$id}.png";
    }

    /**
     * Restituisce la lista completa del Pokédex Nazionale (fino a 1025 Pokémon) con cache locale.
     */
    public static function getAllPokemonList(int $limit = self::MAX_POKEMON_ID, int $offset = 0): array
    {
        $cacheFile = self::cacheDir() . '/national_pokedex.json';
        $all = null;

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 604800)) {
            $decoded = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($decoded) && count($decoded) >= 150) {
                $all = $decoded;
            }
        }

        if ($all === null) {
            $raw = self::httpGet('https://pokeapi.co/api/v2/pokemon?limit=' . self::MAX_POKEMON_ID . '&offset=0');
            if ($raw) {
                $data = json_decode($raw, true);
                $results = $data['results'] ?? [];
                $all = [];
                foreach ($results as $entry) {
                    $id = 0;
                    if (!empty($entry['url']) && preg_match('/\/(\d+)\/?$/', $entry['url'], $m)) {
                        $id = (int) $m[1];
                    }
                    if ($id <= 0 || $id > self::MAX_POKEMON_ID) {
                        continue;
                    }
                    $name = self::formatName($entry['name'] ?? ('Pokemon #' . $id));
                    $all[] = [
                        'id'       => $id,
                        'name'     => $name,
                        'nome'     => $name,
                        'gif'      => self::getAnimatedGifUrl($id),
                        'fallback' => self::getArtworkUrl($id),
                        'image'    => self::getAnimatedGifUrl($id),
                    ];
                }
                if (!empty($all)) {
                    @file_put_contents($cacheFile, json_encode($all, JSON_UNESCAPED_UNICODE));
                }
            }
        }

        if (empty($all)) {
            // Fallback minimo se offline
            $fallback = [
                [1, 'Bulbasaur'], [3, 'Venusaur'], [4, 'Charmander'], [6, 'Charizard'],
                [7, 'Squirtle'], [9, 'Blastoise'], [25, 'Pikachu'], [94, 'Gengar'],
                [130, 'Gyarados'], [149, 'Dragonite'], [150, 'Mewtwo'], [248, 'Tyranitar'],
                [384, 'Rayquaza'], [445, 'Garchomp'], [448, 'Lucario'], [658, 'Greninja'],
            ];
            $all = array_map(fn($item) => [
                'id'       => $item[0],
                'name'     => $item[1],
                'nome'     => $item[1],
                'gif'      => self::getAnimatedGifUrl($item[0]),
                'fallback' => self::getArtworkUrl($item[0]),
                'image'    => self::getAnimatedGifUrl($item[0]),
            ], $fallback);
        }

        return [
            'total'    => count($all),
            'pokemons' => array_slice($all, max(0, $offset), max(1, $limit)),
        ];
    }

    /**
     * Recupera i dettagli reali (statistiche base, tipi in italiano, sprite animato) per qualsiasi Pokémon del mondo.
     */
    public static function getPokemonByIdOrName(string|int $identifier): ?array
    {
        $slug = strtolower(trim((string) $identifier));
        if ($slug === '') {
            return null;
        }

        $safeKey = preg_replace('/[^a-z0-9_-]/', '', $slug);
        $cacheFile = self::cacheDir() . "/pokemon_{$safeKey}.json";

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 2592000)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['id']) && !empty($cached['sheet_v2'])) {
                return $cached;
            }
        }

        $raw = self::httpGet('https://pokeapi.co/api/v2/pokemon/' . urlencode($slug));
        if (!$raw) {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['id'])) {
            return null;
        }

        $id = (int) $data['id'];
        $stats = [];
        foreach ($data['stats'] ?? [] as $s) {
            $statName = $s['stat']['name'] ?? '';
            $stats[$statName] = (int) ($s['base_stat'] ?? 50);
        }

        $types = [];
        foreach ($data['types'] ?? [] as $t) {
            $types[] = self::translateType($t['type']['name'] ?? 'normal');
        }

        $abilities = [];
        foreach ($data['abilities'] ?? [] as $ab) {
            $abName = $ab['ability']['name'] ?? '';
            if ($abName !== '') {
                $abilities[] = self::formatName($abName) . (!empty($ab['is_hidden']) ? ' (Nascosta)' : '');
            }
        }

        $nome = self::formatName($data['name'] ?? ('Pokemon #' . $id));
        $primaryType = $types[0] ?? 'Normale';
        $hp = $stats['hp'] ?? 60;
        $atk = $stats['attack'] ?? 60;
        $def = $stats['defense'] ?? 60;
        $spAtk = $stats['special-attack'] ?? 60;
        $spDef = $stats['special-defense'] ?? 60;
        $spd = $stats['speed'] ?? 60;
        $totalStats = $hp + $atk + $def + $spAtk + $spDef + $spd;

        $heightDm = (int) ($data['height'] ?? 0);
        $weightHg = (int) ($data['weight'] ?? 0);

        $matchups = self::getTypeMatchups($primaryType);

        $pokemon = [
            'id'              => $id,
            'nome'            => $nome,
            'name'            => $nome,
            'tipo_primario'   => $primaryType,
            'tipo_secondario' => $types[1] ?? null,
            'hp'              => $hp,
            'attacco'         => $atk,
            'difesa'          => $def,
            'sp_attacco'      => $spAtk,
            'sp_difesa'       => $spDef,
            'velocita'        => $spd,
            'total_stats'     => $totalStats,
            'abilities'       => $abilities,
            'base_experience' => (int) ($data['base_experience'] ?? 0),
            'height'          => $heightDm,
            'weight'          => $weightHg,
            'height_m'        => number_format($heightDm / 10, 1, ',', '.') . ' m',
            'weight_kg'       => number_format($weightHg / 10, 1, ',', '.') . ' kg',
            'physical_move'   => self::getMoveForType($primaryType, 'physical'),
            'special_move'    => self::getMoveForType($primaryType, 'special'),
            'strengths'       => $matchups['strengths'],
            'weaknesses'      => $matchups['weaknesses'],
            'descrizionr'     => 'Pokémon #' . $id . ' dal Pokédex Mondiale.',
            'gif'             => self::getAnimatedGifUrl($id),
            'gen5_gif'        => self::getGen5GifUrl($id),
            'artwork'         => self::getArtworkUrl($id),
            'sheet_v2'        => true,
        ];

        @file_put_contents($cacheFile, json_encode($pokemon, JSON_UNESCAPED_UNICODE));
        if ((string) $id !== $safeKey) {
            @file_put_contents(self::cacheDir() . "/pokemon_{$id}.json", json_encode($pokemon, JSON_UNESCAPED_UNICODE));
        }

        return $pokemon;
    }

    /**
     * Punti di forza e debolezze per tipo (in italiano).
     */
    public static function getTypeMatchups(string $tipo): array
    {
        $map = [
            'Fuoco'    => ['strengths' => ['Erba', 'Ghiaccio', 'Insetto', 'Acciaio'], 'weaknesses' => ['Acqua', 'Terra', 'Roccia']],
            'Acqua'    => ['strengths' => ['Fuoco', 'Terra', 'Roccia'], 'weaknesses' => ['Erba', 'Elettro']],
            'Erba'     => ['strengths' => ['Acqua', 'Terra', 'Roccia'], 'weaknesses' => ['Fuoco', 'Ghiaccio', 'Volante', 'Veleno', 'Insetto']],
            'Elettro'  => ['strengths' => ['Acqua', 'Volante'], 'weaknesses' => ['Terra']],
            'Ghiaccio' => ['strengths' => ['Erba', 'Terra', 'Volante', 'Drago'], 'weaknesses' => ['Fuoco', 'Lotta', 'Roccia', 'Acciaio']],
            'Lotta'    => ['strengths' => ['Normale', 'Ghiaccio', 'Roccia', 'Buio', 'Acciaio'], 'weaknesses' => ['Volante', 'Psico', 'Folletto']],
            'Veleno'   => ['strengths' => ['Erba', 'Folletto'], 'weaknesses' => ['Terra', 'Psico']],
            'Terra'    => ['strengths' => ['Fuoco', 'Elettro', 'Veleno', 'Roccia', 'Acciaio'], 'weaknesses' => ['Acqua', 'Erba', 'Ghiaccio']],
            'Volante'  => ['strengths' => ['Erba', 'Lotta', 'Insetto'], 'weaknesses' => ['Elettro', 'Ghiaccio', 'Roccia']],
            'Psico'    => ['strengths' => ['Lotta', 'Veleno'], 'weaknesses' => ['Insetto', 'Spettro', 'Buio']],
            'Insetto'  => ['strengths' => ['Erba', 'Psico', 'Buio'], 'weaknesses' => ['Fuoco', 'Volante', 'Roccia']],
            'Roccia'   => ['strengths' => ['Fuoco', 'Ghiaccio', 'Volante', 'Insetto'], 'weaknesses' => ['Acqua', 'Erba', 'Lotta', 'Terra', 'Acciaio']],
            'Spettro'  => ['strengths' => ['Psico', 'Spettro'], 'weaknesses' => ['Spettro', 'Buio']],
            'Drago'    => ['strengths' => ['Drago'], 'weaknesses' => ['Ghiaccio', 'Drago', 'Folletto']],
            'Buio'     => ['strengths' => ['Psico', 'Spettro'], 'weaknesses' => ['Lotta', 'Insetto', 'Folletto']],
            'Acciaio'  => ['strengths' => ['Ghiaccio', 'Roccia', 'Folletto'], 'weaknesses' => ['Fuoco', 'Lotta', 'Terra']],
            'Folletto' => ['strengths' => ['Lotta', 'Drago', 'Buio'], 'weaknesses' => ['Veleno', 'Acciaio']],
            'Normale'  => ['strengths' => [], 'weaknesses' => ['Lotta']],
        ];
        return $map[$tipo] ?? ['strengths' => [], 'weaknesses' => []];
    }

    /**
     * Restituisce nome mossa e GIF animata dell'attacco in base al tipo del Pokémon.
     */
    public static function getMoveForType(string $tipoPrimario, string $moveType): array
    {
        $base = '/pokemon/lan_challenge-/assets/img/attacks/';
        $t = strtolower(trim($tipoPrimario));

        if ($moveType === 'physical') {
            $physicalNames = [
                'fuoco'    => 'Rogodenti',
                'acqua'    => 'Idrondata',
                'erba'     => 'Foglielama',
                'elettro'  => 'Tuonopugno',
                'drago'    => 'Dragartigli',
                'spettro'  => 'Ombrartigli',
                'psico'    => 'Cozzata Zen',
                'buio'     => 'Sgranocchio',
                'acciaio'  => 'Codacciaio',
                'folletto' => 'Carineria',
                'lotta'    => 'Zuffa',
                'terra'    => 'Terremoto',
                'roccia'   => 'Frana',
                'ghiaccio' => 'Gelopugno',
                'volante'  => 'Baldeali',
                'veleno'   => 'Velenpuntura',
                'insetto'  => 'Forbice X',
            ];
            return [
                'name' => $physicalNames[$t] ?? 'Lacerazione',
                'gif'  => $base . 'physical_slash.gif',
            ];
        }

        $specialMap = [
            'fuoco'    => ['name' => 'Fuocobomba',     'gif' => $base . 'fire_blast.gif'],
            'acqua'    => ['name' => 'Idropompa',      'gif' => $base . 'water_pulse.gif'],
            'erba'     => ['name' => 'Solarraggio',    'gif' => $base . 'grass_storm.gif'],
            'insetto'  => ['name' => 'Ronzio',         'gif' => $base . 'bug_beam.gif'],
            'elettro'  => ['name' => 'Fulmine',        'gif' => $base . 'special_beam.gif'],
            'drago'    => ['name' => 'Dragobolide',    'gif' => $base . 'fire_blast.gif'],
            'spettro'  => ['name' => 'Palla Ombra',    'gif' => $base . 'special_beam.gif'],
            'psico'    => ['name' => 'Psichico',       'gif' => $base . 'special_beam.gif'],
            'buio'     => ['name' => 'Neropulsar',     'gif' => $base . 'special_beam.gif'],
            'acciaio'  => ['name' => 'Cannonflash',    'gif' => $base . 'special_beam.gif'],
            'folletto' => ['name' => 'Forza Lunare',   'gif' => $base . 'special_beam.gif'],
            'lotta'    => ['name' => 'Forzasfera',     'gif' => $base . 'special_beam.gif'],
            'terra'    => ['name' => 'Geoforza',       'gif' => $base . 'fire_blast.gif'],
            'roccia'   => ['name' => 'Gemmoforza',     'gif' => $base . 'special_beam.gif'],
            'ghiaccio' => ['name' => 'Geloraggio',     'gif' => $base . 'water_pulse.gif'],
            'volante'  => ['name' => 'Tifone',         'gif' => $base . 'water_pulse.gif'],
            'veleno'   => ['name' => 'Fangobomba',     'gif' => $base . 'bug_beam.gif'],
            'normale'  => ['name' => 'Iper Raggio',    'gif' => $base . 'special_beam.gif'],
        ];

        return $specialMap[$t] ?? ['name' => 'Iper Raggio', 'gif' => $base . 'special_beam.gif'];
    }

    private static function formatName(string $raw): string
    {
        return implode(' ', array_map('ucfirst', explode('-', $raw)));
    }
}
