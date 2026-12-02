/* ============================================================================
   PokéChallenge Arena — Web App 24/7 (GitHub Pages PWA)
   Database Mondiale 1.025 Pokémon · GIF Animate · Intro 3D · CPU AI · Remoto P2P
   ============================================================================ */

(function () {
    'use strict';

    const MAX_POKEMON = 1025;
    const SPECIAL_COST = 50;
    const PHYSICAL_GAIN = 35;

    const TYPE_IT = {
        fire: 'Fuoco', water: 'Acqua', grass: 'Erba', electric: 'Elettro',
        ice: 'Ghiaccio', fighting: 'Lotta', poison: 'Veleno', ground: 'Terra',
        flying: 'Volante', psychic: 'Psico', bug: 'Insetto', rock: 'Roccia',
        ghost: 'Spettro', dragon: 'Drago', dark: 'Buio', steel: 'Acciaio',
        fairy: 'Folletto', normal: 'Normale'
    };

    const MATCHUPS = {
        Fuoco:    { s: ['Erba', 'Ghiaccio', 'Insetto', 'Acciaio'], w: ['Acqua', 'Terra', 'Roccia'] },
        Acqua:    { s: ['Fuoco', 'Terra', 'Roccia'], w: ['Erba', 'Elettro'] },
        Erba:     { s: ['Acqua', 'Terra', 'Roccia'], w: ['Fuoco', 'Ghiaccio', 'Volante', 'Veleno', 'Insetto'] },
        Elettro:  { s: ['Acqua', 'Volante'], w: ['Terra'] },
        Ghiaccio: { s: ['Erba', 'Terra', 'Volante', 'Drago'], w: ['Fuoco', 'Lotta', 'Roccia', 'Acciaio'] },
        Lotta:    { s: ['Normale', 'Ghiaccio', 'Roccia', 'Buio', 'Acciaio'], w: ['Volante', 'Psico', 'Folletto'] },
        Veleno:   { s: ['Erba', 'Folletto'], w: ['Terra', 'Psico'] },
        Terra:    { s: ['Fuoco', 'Elettro', 'Veleno', 'Roccia', 'Acciaio'], w: ['Acqua', 'Erba', 'Ghiaccio'] },
        Volante:  { s: ['Erba', 'Lotta', 'Insetto'], w: ['Elettro', 'Ghiaccio', 'Roccia'] },
        Psico:    { s: ['Lotta', 'Veleno'], w: ['Insetto', 'Spettro', 'Buio'] },
        Insetto:  { s: ['Erba', 'Psico', 'Buio'], w: ['Fuoco', 'Volante', 'Roccia'] },
        Roccia:   { s: ['Fuoco', 'Ghiaccio', 'Volante', 'Insetto'], w: ['Acqua', 'Erba', 'Lotta', 'Terra', 'Acciaio'] },
        Spettro:  { s: ['Psico', 'Spettro'], w: ['Spettro', 'Buio'] },
        Drago:    { s: ['Drago'], w: ['Ghiaccio', 'Drago', 'Folletto'] },
        Buio:     { s: ['Psico', 'Spettro'], w: ['Lotta', 'Insetto', 'Folletto'] },
        Acciaio:  { s: ['Ghiaccio', 'Roccia', 'Folletto'], w: ['Fuoco', 'Lotta', 'Terra'] },
        Folletto: { s: ['Lotta', 'Drago', 'Buio'], w: ['Veleno', 'Acciaio'] },
        Normale:  { s: [], w: ['Lotta'] }
    };

    const TYPE_CHART = {
        Fuoco:    { Erba: 1.5, Insetto: 1.5, Ghiaccio: 1.5, Acciaio: 1.5, Acqua: 0.75, Fuoco: 0.75, Roccia: 0.75, Drago: 0.75 },
        Acqua:    { Fuoco: 1.5, Terra: 1.5, Roccia: 1.5, Erba: 0.75, Acqua: 0.75, Drago: 0.75 },
        Erba:     { Acqua: 1.5, Terra: 1.5, Roccia: 1.5, Fuoco: 0.75, Insetto: 0.75, Erba: 0.75, Volante: 0.75, Veleno: 0.75, Drago: 0.75 },
        Elettro:  { Acqua: 1.5, Volante: 1.5, Erba: 0.75, Elettro: 0.75, Drago: 0.75, Terra: 0.5 },
        Ghiaccio: { Erba: 1.5, Terra: 1.5, Volante: 1.5, Drago: 1.5, Fuoco: 0.75, Acqua: 0.75, Acciaio: 0.75 },
        Lotta:    { Normale: 1.5, Ghiaccio: 1.5, Roccia: 1.5, Buio: 1.5, Acciaio: 1.5, Psico: 0.75, Folletto: 0.75, Volante: 0.75 },
        Veleno:   { Erba: 1.5, Folletto: 1.5, Veleno: 0.75, Terra: 0.75, Roccia: 0.75, Spettro: 0.75 },
        Terra:    { Fuoco: 1.5, Elettro: 1.5, Veleno: 1.5, Roccia: 1.5, Acciaio: 1.5, Erba: 0.75, Insetto: 0.75 },
        Volante:  { Erba: 1.5, Lotta: 1.5, Insetto: 1.5, Elettro: 0.75, Roccia: 0.75, Acciaio: 0.75 },
        Psico:    { Lotta: 1.5, Veleno: 1.5, Psico: 0.75, Acciaio: 0.75, Buio: 0.5 },
        Insetto:  { Erba: 1.5, Psico: 1.5, Buio: 1.5, Fuoco: 0.75, Lotta: 0.75, Volante: 0.75, Folletto: 0.75 },
        Roccia:   { Fuoco: 1.5, Ghiaccio: 1.5, Volante: 1.5, Insetto: 1.5, Lotta: 0.75, Terra: 0.75, Acciaio: 0.75 },
        Spettro:  { Psico: 1.5, Spettro: 1.5, Buio: 0.75 },
        Drago:    { Drago: 1.5, Acciaio: 0.75, Folletto: 0.5 },
        Buio:     { Psico: 1.5, Spettro: 1.5, Lotta: 0.75, Buio: 0.75, Folletto: 0.75 },
        Acciaio:  { Ghiaccio: 1.5, Roccia: 1.5, Folletto: 1.5, Fuoco: 0.75, Acqua: 0.75, Elettro: 0.75, Acciaio: 0.75 },
        Folletto: { Lotta: 1.5, Drago: 1.5, Buio: 1.5, Fuoco: 0.75, Veleno: 0.75, Acciaio: 0.75 }
    };

    const PHYS_MOVES = {
        fuoco: 'Rogodenti', acqua: 'Idrondata', erba: 'Foglielama', elettro: 'Tuonopugno',
        drago: 'Dragartigli', spettro: 'Ombrartigli', psico: 'Cozzata Zen', buio: 'Sgranocchio',
        acciaio: 'Codacciaio', folletto: 'Carineria', lotta: 'Zuffa', terra: 'Terremoto',
        roccia: 'Frana', ghiaccio: 'Gelopugno', volante: 'Baldeali', veleno: 'Velenpuntura', insetto: 'Forbice X'
    };

    const SPEC_MOVES = {
        fuoco:    { name: 'Fuocobomba',   gif: './assets/img/attacks/fire_blast.gif' },
        acqua:    { name: 'Idropompa',    gif: './assets/img/attacks/water_pulse.gif' },
        erba:     { name: 'Solarraggio',  gif: './assets/img/attacks/grass_storm.gif' },
        insetto:  { name: 'Ronzio',       gif: './assets/img/attacks/bug_beam.gif' },
        elettro:  { name: 'Fulmine',      gif: './assets/img/attacks/special_beam.gif' },
        drago:    { name: 'Dragobolide',  gif: './assets/img/attacks/fire_blast.gif' },
        spettro:  { name: 'Palla Ombra',  gif: './assets/img/attacks/special_beam.gif' },
        psico:    { name: 'Psichico',     gif: './assets/img/attacks/special_beam.gif' },
        buio:     { name: 'Neropulsar',   gif: './assets/img/attacks/special_beam.gif' },
        acciaio:  { name: 'Cannonflash',  gif: './assets/img/attacks/special_beam.gif' },
        folletto: { name: 'Forza Lunare', gif: './assets/img/attacks/special_beam.gif' },
        lotta:    { name: 'Forzasfera',   gif: './assets/img/attacks/special_beam.gif' },
        terra:    { name: 'Geoforza',     gif: './assets/img/attacks/fire_blast.gif' },
        roccia:   { name: 'Gemmoforza',   gif: './assets/img/attacks/special_beam.gif' },
        ghiaccio: { name: 'Geloraggio',   gif: './assets/img/attacks/water_pulse.gif' },
        volante:  { name: 'Tifone',       gif: './assets/img/attacks/water_pulse.gif' },
        veleno:   { name: 'Fangobomba',   gif: './assets/img/attacks/bug_beam.gif' },
        normale:  { name: 'Iper Raggio',  gif: './assets/img/attacks/special_beam.gif' }
    };

    const gifUrl = (id) => `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/${id}.gif`;
    const artUrl = (id) => `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/${id}.png`;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    const fmtName = (s) => String(s || '').split('-').map((w) => w ? w[0].toUpperCase() + w.slice(1) : '').join(' ');
    const typeSlug = (t) => String(t || 'normale').toLowerCase().trim();
    const todayStr = () => new Date().toISOString().slice(0, 10);

    function getMoveForType(tipo, moveType) {
        const key = typeSlug(tipo);
        if (moveType === 'physical') {
            return { name: PHYS_MOVES[key] || 'Lacerazione', gif: './assets/img/attacks/physical_slash.gif' };
        }
        return SPEC_MOVES[key] || { name: 'Iper Raggio', gif: './assets/img/attacks/special_beam.gif' };
    }

    // ------------------------------------------------------------------------
    // Storage & State
    // ------------------------------------------------------------------------
    const STORAGE_KEY = 'pokechallenge_ghpages_state_v2';
    const POKEDEX_CACHE_KEY = 'pokechallenge_world_list_v1';
    const detailCache = {};
    let worldList = [];
    let currentRoute = { page: 'dashboard', params: { tab: 'challenges' } };
    let navHistory = [];
    let flashMsg = null;
    let attackLocked = false;
    let cpuTimer = null;
    let introTimer = null;

    // PeerJS WebRTC live remote connection state
    let peerInstance = null;
    let activeConn = null;
    let activeRemoteBattleId = null;

    function defaultState() {
        return {
            user: { name: 'Marco Biondi', email: 'mabiondi82@gmail.com' },
            challenges: [
                {
                    id: 1,
                    title: 'Sfida dei Campioni Kanto',
                    description: 'Scontro tra titani del Pokédex Mondiale!',
                    status: 'accepted',
                    opponent: 'Ash Ketchum',
                    initials: 'AK',
                    pokemonId: 6,
                    pokemonName: 'Charizard',
                    progress: 100,
                    createdAt: todayStr()
                },
                {
                    id: 2,
                    title: 'Torneo Leggendari',
                    description: 'Rayquaza vs Mewtwo — Chi dominerà l\'arena?',
                    status: 'pending',
                    opponent: 'Gary Oak',
                    initials: 'GO',
                    pokemonId: 384,
                    pokemonName: 'Rayquaza',
                    progress: 50,
                    createdAt: todayStr()
                }
            ],
            battles: [
                {
                    id: 1,
                    mode: 'cpu',
                    difficulty: 'normal',
                    status: 'ongoing',
                    turn: 1,
                    opponentName: 'CPU AI',
                    p1: { id: 6, nome: 'Charizard', tipo_primario: 'Fuoco', tipo_secondario: 'Volante', hp: 78, attacco: 84, difesa: 78, sp_attacco: 109, sp_difesa: 85, velocita: 100 },
                    p2: { id: 9, nome: 'Blastoise', tipo_primario: 'Acqua', tipo_secondario: null, hp: 79, attacco: 83, difesa: 100, sp_attacco: 85, sp_difesa: 105, velocita: 78 },
                    p1MaxHp: 78, p2MaxHp: 79, p1Hp: 78, p2Hp: 79, p1Energy: 50, p2Energy: 50,
                    lastAttack: null,
                    battleLog: ['Battaglia pronta: Charizard (Fuoco) vs Blastoise (Acqua)!'],
                    createdAt: todayStr()
                },
                {
                    id: 2,
                    mode: 'cpu',
                    difficulty: 'expert',
                    status: 'ongoing',
                    turn: 1,
                    opponentName: 'CPU Esperto',
                    p1: { id: 384, nome: 'Rayquaza', tipo_primario: 'Drago', tipo_secondario: 'Volante', hp: 105, attacco: 150, difesa: 90, sp_attacco: 150, sp_difesa: 90, velocita: 95 },
                    p2: { id: 150, nome: 'Mewtwo', tipo_primario: 'Psico', tipo_secondario: null, hp: 106, attacco: 110, difesa: 90, sp_attacco: 154, sp_difesa: 90, velocita: 130 },
                    p1MaxHp: 105, p2MaxHp: 106, p1Hp: 105, p2Hp: 106, p1Energy: 50, p2Energy: 50,
                    lastAttack: null,
                    battleLog: ['Scontro Leggendario: Rayquaza vs Mewtwo!'],
                    createdAt: todayStr()
                },
                {
                    id: 3,
                    mode: 'cpu',
                    difficulty: 'normal',
                    status: 'completed',
                    turn: 5,
                    opponentName: 'CPU AI',
                    p1: { id: 658, nome: 'Greninja', tipo_primario: 'Acqua', tipo_secondario: 'Buio', hp: 72, attacco: 95, difesa: 67, sp_attacco: 103, sp_difesa: 71, velocita: 122 },
                    p2: { id: 448, nome: 'Lucario', tipo_primario: 'Lotta', tipo_secondario: 'Acciaio', hp: 70, attacco: 110, difesa: 70, sp_attacco: 115, sp_difesa: 70, velocita: 90 },
                    p1MaxHp: 72, p2MaxHp: 70, p1Hp: 28, p2Hp: 0, p1Energy: 35, p2Energy: 20,
                    winnerSide: 'p1',
                    lastAttack: null,
                    battleLog: ['Greninja ha trionfato su Lucario con Idropompa!'],
                    createdAt: todayStr()
                }
            ]
        };
    }

    let state = loadState();

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.user && Array.isArray(parsed.battles)) return parsed;
            }
        } catch (e) {}
        return defaultState();
    }

    function saveState() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) {}
    }

    function nextId(arr) {
        return arr.reduce((m, x) => Math.max(m, Number(x.id) || 0), 0) + 1;
    }

    // ------------------------------------------------------------------------
    // Worldwide PokéAPI Loader (1.025 Pokémon)
    // ------------------------------------------------------------------------
    async function ensureWorldList() {
        if (worldList.length >= 150) return worldList;
        try {
            const cached = localStorage.getItem(POKEDEX_CACHE_KEY);
            if (cached) {
                const parsed = JSON.parse(cached);
                if (Array.isArray(parsed) && parsed.length >= 150) {
                    worldList = parsed;
                    return worldList;
                }
            }
        } catch (e) {}

        try {
            const res = await fetch(`https://pokeapi.co/api/v2/pokemon?limit=${MAX_POKEMON}&offset=0`);
            const data = await res.json();
            worldList = (data.results || []).map((r) => {
                const m = r.url.match(/\/(\d+)\/?$/);
                const id = m ? Number(m[1]) : 0;
                return { id, name: fmtName(r.name), gif: gifUrl(id), fallback: artUrl(id) };
            }).filter((p) => p.id > 0 && p.id <= MAX_POKEMON);
            try { localStorage.setItem(POKEDEX_CACHE_KEY, JSON.stringify(worldList)); } catch (e) {}
        } catch (err) {
            worldList = [
                [1,'Bulbasaur'],[3,'Venusaur'],[4,'Charmander'],[6,'Charizard'],[7,'Squirtle'],[9,'Blastoise'],
                [25,'Pikachu'],[94,'Gengar'],[130,'Gyarados'],[149,'Dragonite'],[150,'Mewtwo'],
                [248,'Tyranitar'],[384,'Rayquaza'],[445,'Garchomp'],[448,'Lucario'],[658,'Greninja'],[1007,'Koraidon']
            ].map(([id, name]) => ({ id, name, gif: gifUrl(id), fallback: artUrl(id) }));
        }
        return worldList;
    }

    async function fetchPokemonDetail(idOrName) {
        const key = String(idOrName).toLowerCase().trim();
        if (detailCache[key]) return detailCache[key];

        const res = await fetch(`https://pokeapi.co/api/v2/pokemon/${encodeURIComponent(key)}`);
        if (!res.ok) throw new Error('Pokémon non trovato');
        const data = await res.json();
        const id = Number(data.id);
        const sMap = {};
        (data.stats || []).forEach((s) => { sMap[s.stat.name] = Number(s.base_stat) || 50; });
        const types = (data.types || []).map((t) => TYPE_IT[t.type.name] || fmtName(t.type.name));
        const primary = types[0] || 'Normale';
        const abilities = (data.abilities || []).map((a) => fmtName(a.ability.name) + (a.is_hidden ? ' (Nascosta)' : ''));
        const hp = sMap['hp'] || 60;
        const attacco = sMap['attack'] || 60;
        const difesa = sMap['defense'] || 60;
        const sp_attacco = sMap['special-attack'] || 60;
        const sp_difesa = sMap['special-defense'] || 60;
        const velocita = sMap['speed'] || 60;
        const m = MATCHUPS[primary] || { s: [], w: [] };

        const poke = {
            id,
            nome: fmtName(data.name),
            tipo_primario: primary,
            tipo_secondario: types[1] || null,
            hp, attacco, difesa, sp_attacco, sp_difesa, velocita,
            total_stats: hp + attacco + difesa + sp_attacco + sp_difesa + velocita,
            abilities,
            base_experience: data.base_experience || 0,
            height_m: ((data.height || 0) / 10).toFixed(1).replace('.', ',') + ' m',
            weight_kg: ((data.weight || 0) / 10).toFixed(1).replace('.', ',') + ' kg',
            physical_move: getMoveForType(primary, 'physical'),
            special_move: getMoveForType(primary, 'special'),
            strengths: m.s,
            weaknesses: m.w,
            gif: gifUrl(id),
            artwork: artUrl(id)
        };
        detailCache[String(id)] = poke;
        detailCache[key] = poke;
        return poke;
    }

    // ------------------------------------------------------------------------
    // Scheda Personale Pokémon Modal
    // ------------------------------------------------------------------------
    function statColor(v) {
        if (v >= 110) return '#10b981';
        if (v >= 80)  return '#22c55e';
        if (v >= 55)  return '#f59e0b';
        return '#ef4444';
    }

    function statBarRow(label, val) {
        const pct = Math.min(100, Math.round((val / 180) * 100));
        return `
            <div class="poke-sheet-stat-row">
                <span class="poke-sheet-stat-name">${label}</span>
                <span class="poke-sheet-stat-num">${val}</span>
                <div class="poke-sheet-stat-track">
                    <div class="poke-sheet-stat-fill" style="width:${pct}%;background:${statColor(val)};"></div>
                </div>
            </div>`;
    }

    window.openPokemonSheet = async function (idOrName) {
        const modal = document.getElementById('pokemon-sheet-modal');
        const body = document.getElementById('poke-sheet-body');
        if (!modal || !body) return;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        body.innerHTML = '<div class="poke-sheet-loading">Caricamento scheda dal Pokédex Mondiale...</div>';
        try {
            const p = await fetchPokemonDetail(idOrName);
            const t1 = p.tipo_primario;
            const t2 = p.tipo_secondario;
            const abHtml = p.abilities.length
                ? p.abilities.map((a) => `<span class="poke-sheet-chip">${esc(a)}</span>`).join('')
                : '<span class="poke-sheet-chip">Standard</span>';
            const strHtml = p.strengths.length
                ? p.strengths.map((s) => `<span class="poke-type-pill t-${typeSlug(s)}">${esc(s)}</span>`).join('')
                : '<span class="poke-sheet-muted">Bilanciato</span>';
            const weakHtml = p.weaknesses.length
                ? p.weaknesses.map((w) => `<span class="poke-type-pill t-${typeSlug(w)}">${esc(w)}</span>`).join('')
                : '<span class="poke-sheet-muted">Nessuna particolare</span>';

            body.innerHTML = `
                <div class="poke-sheet-hero type-${typeSlug(t1)}">
                    <div class="poke-sheet-hero-top">
                        <div>
                            <div class="poke-sheet-dex-num">Pokédex Nazionale N. ${String(p.id).padStart(3, '0')}</div>
                            <h3 id="poke-sheet-title" class="poke-sheet-name">${esc(p.nome)}</h3>
                            <div class="poke-type-row" style="margin-top:6px;">
                                <span class="poke-type-pill t-${typeSlug(t1)}">${esc(t1)}</span>
                                ${t2 ? `<span class="poke-type-pill t-${typeSlug(t2)}">${esc(t2)}</span>` : ''}
                            </div>
                        </div>
                        <div class="poke-sheet-bst">
                            <span class="poke-sheet-bst-label">TOTALE</span>
                            <span class="poke-sheet-bst-val">${p.total_stats}</span>
                        </div>
                    </div>
                    <div class="poke-sheet-sprite-wrap">
                        <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.artwork}';" alt="${esc(p.nome)}" class="poke-sheet-sprite">
                    </div>
                </div>
                <div class="poke-sheet-content">
                    <div class="poke-sheet-bio-grid">
                        <div class="poke-sheet-bio-item"><span class="poke-sheet-bio-label">Altezza</span><strong>${esc(p.height_m)}</strong></div>
                        <div class="poke-sheet-bio-item"><span class="poke-sheet-bio-label">Peso</span><strong>${esc(p.weight_kg)}</strong></div>
                        <div class="poke-sheet-bio-item"><span class="poke-sheet-bio-label">Exp Base</span><strong>${p.base_experience || '—'}</strong></div>
                    </div>
                    <div class="poke-sheet-section">
                        <h4 class="poke-sheet-section-title">📊 Statistiche Base</h4>
                        ${statBarRow('HP', p.hp)}
                        ${statBarRow('ATK', p.attacco)}
                        ${statBarRow('DEF', p.difesa)}
                        ${statBarRow('SP.ATK', p.sp_attacco)}
                        ${statBarRow('SP.DEF', p.sp_difesa)}
                        ${statBarRow('SPD', p.velocita)}
                    </div>
                    <div class="poke-sheet-section">
                        <h4 class="poke-sheet-section-title">✨ Abilità</h4>
                        <div class="poke-sheet-chips">${abHtml}</div>
                    </div>
                    <div class="poke-sheet-section">
                        <h4 class="poke-sheet-section-title">⚔️ Mosse in Arena</h4>
                        <div class="poke-sheet-moves-grid">
                            <div class="poke-sheet-move-card">
                                <img src="${p.physical_move.gif}" alt="${esc(p.physical_move.name)}">
                                <div><span class="poke-sheet-move-cat">Fisica</span><strong>${esc(p.physical_move.name)}</strong></div>
                            </div>
                            <div class="poke-sheet-move-card">
                                <img src="${p.special_move.gif}" alt="${esc(p.special_move.name)}">
                                <div><span class="poke-sheet-move-cat special">Speciale</span><strong>${esc(p.special_move.name)}</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="poke-sheet-section poke-sheet-matchups">
                        <div><h4 class="poke-sheet-section-title">💪 Forte contro</h4><div class="poke-type-row">${strHtml}</div></div>
                        <div><h4 class="poke-sheet-section-title">🛡️ Debole contro</h4><div class="poke-type-row">${weakHtml}</div></div>
                    </div>
                </div>`;
        } catch (e) {
            body.innerHTML = '<div class="poke-sheet-loading">Impossibile caricare la scheda Pokémon. Controlla la connessione.</div>';
        }
    };

    window.closePokemonSheet = function () {
        const modal = document.getElementById('pokemon-sheet-modal');
        if (modal) modal.style.display = 'none';
        document.body.style.overflow = '';
    };

    // ------------------------------------------------------------------------
    // Intro 3D Card Rotanti + VS Centrale
    // ------------------------------------------------------------------------
    window.play3DIntro = function (battle) {
        const overlay = document.getElementById('battle-3d-intro');
        const stage = document.getElementById('battle-3d-stage');
        if (!overlay || !stage || !battle || !battle.p1 || !battle.p2) return;
        const p1 = battle.p1;
        const p2 = battle.p2;
        stage.innerHTML = `
            <div class="card-3d-scene">
                <div class="card-3d-flipper card-3d-left">
                    <div class="card-3d-face card-3d-front type-${typeSlug(p1.tipo_primario)}">
                        <div class="card-3d-tag">${esc(battle.challengerName || state.user.name)}</div>
                        <img src="${gifUrl(p1.id)}" onerror="this.onerror=null;this.src='${artUrl(p1.id)}';" alt="${esc(p1.nome)}" class="card-3d-gif">
                        <div class="card-3d-name">${esc(p1.nome)}</div>
                        <div class="card-3d-types"><span class="poke-type-pill t-${typeSlug(p1.tipo_primario)}">${esc(p1.tipo_primario)}</span></div>
                        <div class="card-3d-mini-stats"><span>HP ${battle.p1MaxHp}</span><span>ATK ${p1.attacco}</span><span>SPD ${p1.velocita}</span></div>
                    </div>
                    <div class="card-3d-face card-3d-back"><div class="card-3d-back-emblem"><div class="card-3d-pokeball"></div><span>POKÉCHALLENGE</span></div></div>
                </div>
            </div>
            <div class="battle-3d-vs-wrap">
                <div class="battle-3d-vs-ring"></div>
                <div class="battle-3d-vs-badge">VS</div>
            </div>
            <div class="card-3d-scene">
                <div class="card-3d-flipper card-3d-right">
                    <div class="card-3d-face card-3d-front type-${typeSlug(p2.tipo_primario)}">
                        <div class="card-3d-tag">${esc(battle.opponentName || 'CPU AI')}</div>
                        <img src="${gifUrl(p2.id)}" onerror="this.onerror=null;this.src='${artUrl(p2.id)}';" alt="${esc(p2.nome)}" class="card-3d-gif">
                        <div class="card-3d-name">${esc(p2.nome)}</div>
                        <div class="card-3d-types"><span class="poke-type-pill t-${typeSlug(p2.tipo_primario)}">${esc(p2.tipo_primario)}</span></div>
                        <div class="card-3d-mini-stats"><span>HP ${battle.p2MaxHp}</span><span>ATK ${p2.attacco}</span><span>SPD ${p2.velocita}</span></div>
                    </div>
                    <div class="card-3d-face card-3d-back"><div class="card-3d-back-emblem"><div class="card-3d-pokeball"></div><span>POKÉCHALLENGE</span></div></div>
                </div>
            </div>`;

        overlay.classList.remove('is-playing', 'is-closing');
        overlay.style.display = 'flex';
        void overlay.offsetWidth;
        overlay.classList.add('is-playing');
        if (introTimer) clearTimeout(introTimer);
        introTimer = setTimeout(() => window.close3DIntro(), 3500);
    };

    window.close3DIntro = function () {
        const overlay = document.getElementById('battle-3d-intro');
        if (!overlay || overlay.style.display === 'none') return;
        if (introTimer) clearTimeout(introTimer);
        overlay.classList.add('is-closing');
        setTimeout(() => {
            overlay.style.display = 'none';
            overlay.classList.remove('is-playing', 'is-closing');
        }, 250);
    };

    // ------------------------------------------------------------------------
    // PeerJS WebRTC Online Multiplayer (Invito Remoto via Email 24/7!)
    // ------------------------------------------------------------------------
    function cleanupPeer() {
        try { if (activeConn) activeConn.close(); } catch (e) {}
        try { if (peerInstance) peerInstance.destroy(); } catch (e) {}
        activeConn = null;
        peerInstance = null;
        activeRemoteBattleId = null;
    }

    function hostRemoteRoom(battle) {
        if (typeof Peer === 'undefined' || !battle.roomId) return;
        if (activeRemoteBattleId === battle.id && peerInstance && !peerInstance.destroyed) return;
        cleanupPeer();
        activeRemoteBattleId = battle.id;

        try {
            peerInstance = new Peer(battle.roomId);
            peerInstance.on('connection', (conn) => {
                activeConn = conn;
                conn.on('data', (msg) => handleRemoteMessage(battle.id, msg));
            });
        } catch (e) {
            console.warn('PeerJS host fallback:', e);
        }
    }

    function joinRemoteRoom(battle, onConnected) {
        if (typeof Peer === 'undefined' || !battle.roomId) {
            if (onConnected) onConnected(false);
            return;
        }
        cleanupPeer();
        activeRemoteBattleId = battle.id;
        try {
            peerInstance = new Peer();
            peerInstance.on('open', () => {
                const conn = peerInstance.connect(battle.roomId, { reliable: true });
                activeConn = conn;
                conn.on('open', () => {
                    conn.send({
                        type: 'join',
                        opponentName: battle.opponentName,
                        p2: battle.p2
                    });
                    if (onConnected) onConnected(true);
                });
                conn.on('data', (msg) => handleRemoteMessage(battle.id, msg));
                conn.on('error', () => { if (onConnected) onConnected(false); });
            });
            peerInstance.on('error', () => { if (onConnected) onConnected(false); });
        } catch (e) {
            if (onConnected) onConnected(false);
        }
    }

    function handleRemoteMessage(battleId, msg) {
        const b = state.battles.find((x) => x.id === battleId);
        if (!b || !msg) return;

        if (msg.type === 'join' && msg.p2) {
            b.p2 = msg.p2;
            b.p2MaxHp = Math.max(30, Number(msg.p2.hp) || 80);
            b.p2Hp = b.p2MaxHp;
            b.opponentName = msg.opponentName || b.opponentEmail || 'Avversario';
            b.status = 'ongoing';
            b.battleLog.push(`${b.opponentName} si è collegato con ${msg.p2.nome}! Inizia lo scontro!`);
            saveState();
            if (activeConn && activeConn.open) {
                activeConn.send({ type: 'sync', battle: b });
            }
            if (currentRoute.page === 'battle/play' && Number(currentRoute.params.id) === b.id) {
                render();
                window.play3DIntro(b);
            }
        } else if (msg.type === 'move') {
            applyBattleMove(b, msg.moveType, true);
        } else if (msg.type === 'sync' && msg.battle) {
            Object.assign(b, msg.battle, { mySide: b.mySide });
            saveState();
            if (currentRoute.page === 'battle/play') render();
        }
    }

    // ------------------------------------------------------------------------
    // Motore Combattimento (Fisico / Speciale / Critico / Energia / CPU AI)
    // ------------------------------------------------------------------------
    function calcDamage(attacker, defender, moveType) {
        let base, mult = 1.0;
        if (moveType === 'special') {
            base = Math.max(10, Math.round((attacker.sp_attacco * 0.52) - (defender.sp_difesa * 0.22)));
            mult = (TYPE_CHART[attacker.tipo_primario] && TYPE_CHART[attacker.tipo_primario][defender.tipo_primario]) || 1.0;
        } else {
            base = Math.max(7, Math.round((attacker.attacco * 0.45) - (defender.difesa * 0.20)));
        }
        const critChance = Math.min(35, Math.max(12, Math.round(10 + ((attacker.velocita || 60) / 5))));
        const isCrit = (Math.floor(Math.random() * 100) + 1) <= critChance;
        const damage = Math.max(4, Math.round(base * mult * (isCrit ? 1.5 : 1.0)));
        let note = '';
        if (mult > 1) note = 'È superefficace!';
        else if (mult < 1) note = 'Non è molto efficace...';
        else if (isCrit) note = 'Colpo Critico devastante!';
        return { damage, isCrit, note };
    }

    function applyBattleMove(battle, moveType, fromRemote) {
        if (!battle || battle.status === 'completed') return;
        const turn = Number(battle.turn) || 1;
        const isP1 = (turn % 2 === 1);
        const attacker = isP1 ? battle.p1 : battle.p2;
        const defender = isP1 ? battle.p2 : battle.p1;
        const targetSide = isP1 ? 'p2' : 'p1';
        const moveInfo = getMoveForType(attacker.tipo_primario, moveType);
        const { damage, isCrit, note } = calcDamage(attacker, defender, moveType);

        if (moveType === 'special') {
            if (isP1) {
                battle.p1Energy = Math.max(0, battle.p1Energy - SPECIAL_COST);
                battle.p2Hp = Math.max(0, battle.p2Hp - damage);
            } else {
                battle.p2Energy = Math.max(0, battle.p2Energy - SPECIAL_COST);
                battle.p1Hp = Math.max(0, battle.p1Hp - damage);
            }
        } else {
            if (isP1) {
                battle.p1Energy = Math.min(100, battle.p1Energy + PHYSICAL_GAIN);
                battle.p2Hp = Math.max(0, battle.p2Hp - damage);
            } else {
                battle.p2Energy = Math.min(100, battle.p2Energy + PHYSICAL_GAIN);
                battle.p1Hp = Math.max(0, battle.p1Hp - damage);
            }
        }

        const cat = moveType === 'special' ? 'Speciale' : 'Fisico';
        const enTxt = moveType === 'special' ? '-50% Energia ⚡' : '+35% Energia ⚡';
        battle.lastAttack = {
            attacker_name: attacker.nome,
            move_name: moveInfo.name,
            category: cat,
            damage,
            is_crit: isCrit,
            gif: moveInfo.gif,
            target: targetSide,
            note
        };
        battle.battleLog.push(`Turno ${turn}: ${attacker.nome} usa ${moveInfo.name} (${cat}) → ${isCrit ? '💥 Colpo Critico! ' : ''}-${damage} HP a ${defender.nome}! (${enTxt})`);
        battle.turn = turn + 1;

        const remHp = isP1 ? battle.p2Hp : battle.p1Hp;
        if (remHp <= 0) {
            battle.status = 'completed';
            battle.winnerSide = isP1 ? 'p1' : 'p2';
            battle.battleLog.push(`${defender.nome} è esausto! 🏆 ${attacker.nome} vince la battaglia!`);
        }

        saveState();

        if (!fromRemote && battle.mode === 'remote' && activeConn && activeConn.open) {
            activeConn.send({ type: 'sync', battle });
        }

        if (battle.status === 'completed') {
            navigate('battle/result', { id: battle.id });
        } else {
            render();
        }
    }

    window.triggerAttack = function (battleId, moveType) {
        if (attackLocked) return;
        const battle = state.battles.find((b) => b.id === battleId);
        if (!battle || battle.status !== 'ongoing') return;
        attackLocked = true;

        const isP1 = (battle.turn % 2 === 1);
        const attacker = isP1 ? battle.p1 : battle.p2;
        const target = isP1 ? 'p2' : 'p1';
        const moveInfo = getMoveForType(attacker.tipo_primario, moveType);

        const fxOverlay = document.getElementById('fx-' + target);
        const fxImg = document.getElementById('fx-img-' + target);
        const card = document.getElementById('card-' + target);

        if (fxOverlay && fxImg) {
            fxImg.src = moveInfo.gif + '?t=' + Date.now();
            fxOverlay.classList.add('active');
        }
        if (card) {
            card.classList.remove('battle-card-hit');
            void card.offsetWidth;
            card.classList.add('battle-card-hit');
        }

        setTimeout(() => {
            attackLocked = false;
            applyBattleMove(battle, moveType, false);
        }, 620);
    };

    // ------------------------------------------------------------------------
    // Navigazione & Header Sync
    // ------------------------------------------------------------------------
    function syncHeaderUser() {
        const av = document.getElementById('header-user-avatar');
        const nm = document.getElementById('header-user-name');
        if (av) av.textContent = (state.user.name || 'M').trim().charAt(0).toUpperCase();
        if (nm) nm.textContent = state.user.name || 'Trainer';
    }

    function syncActiveNav() {
        const p = currentRoute.page;
        const tab = currentRoute.params.tab || 'challenges';
        const isDash = p === 'dashboard';
        const isHist = isDash && tab === 'battles';

        ['desk-nav-dashboard', 'desk-nav-challenges', 'desk-nav-battle'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('is-active');
        });
        if (isDash) document.getElementById('desk-nav-dashboard')?.classList.add('is-active');
        else if (p.startsWith('challenges')) document.getElementById('desk-nav-challenges')?.classList.add('is-active');
        else if (p.startsWith('battle')) document.getElementById('desk-nav-battle')?.classList.add('is-active');

        ['mobile-nav-home', 'mobile-nav-challenges', 'mobile-nav-battle', 'mobile-nav-history', 'mobile-nav-profile'].forEach((id) => {
            document.getElementById(id)?.classList.remove('is-active');
        });
        if (isHist) document.getElementById('mobile-nav-history')?.classList.add('is-active');
        else if (isDash) document.getElementById('mobile-nav-home')?.classList.add('is-active');
        else if (p.startsWith('challenges')) document.getElementById('mobile-nav-challenges')?.classList.add('is-active');
        else if (p.startsWith('battle')) document.getElementById('mobile-nav-battle')?.classList.add('is-active');
        else if (p === 'user/profile') document.getElementById('mobile-nav-profile')?.classList.add('is-active');
    }

    const navForwardHistory = [];

    window.navigate = function (page, params = {}, skipHistory = false) {
        if (cpuTimer) { clearTimeout(cpuTimer); cpuTimer = null; }
        if (!skipHistory && currentRoute) {
            navHistory.push({ ...currentRoute });
            if (navHistory.length > 20) navHistory.shift();
            navForwardHistory.length = 0;
        }
        currentRoute = { page, params };
        render();
        const mainEl = document.querySelector('.studio-main');
        if (mainEl) mainEl.scrollTop = 0;
        window.scrollTo(0, 0);
    };

    window.appBack = function () {
        if (navHistory.length) {
            if (currentRoute) navForwardHistory.push({ ...currentRoute });
            const prev = navHistory.pop();
            navigate(prev.page, prev.params, true);
        } else {
            navigate('dashboard', { tab: 'challenges' }, true);
        }
    };

    window.appForward = function () {
        if (navForwardHistory.length) {
            if (currentRoute) navHistory.push({ ...currentRoute });
            const next = navForwardHistory.pop();
            navigate(next.page, next.params, true);
        } else {
            navigate('battle/play');
        }
    };

    function showFlash(msg, type = 'success') {
        flashMsg = { msg, type };
    }

    function consumeFlashHtml() {
        if (!flashMsg) return '';
        const html = `<div class="alert alert-${flashMsg.type === 'danger' ? 'danger' : 'success'}">${esc(flashMsg.msg)}</div>`;
        flashMsg = null;
        return html;
    }

    // ------------------------------------------------------------------------
    // Views Rendering
    // ------------------------------------------------------------------------
    function render() {
        syncHeaderUser();
        syncActiveNav();
        const root = document.getElementById('app-root');
        if (!root) return;

        switch (currentRoute.page) {
            case 'dashboard':         renderDashboard(root); break;
            case 'challenges/create': renderChallengeCreate(root); break;
            case 'challenges/show':   renderChallengeDetail(root); break;
            case 'battle/create':     renderBattleCreate(root); break;
            case 'battle/join':       renderBattleJoin(root); break;
            case 'battle/play':       renderBattlePlay(root); break;
            case 'battle/result':     renderBattleResult(root); break;
            case 'user/profile':      renderProfile(root); break;
            default:                  renderDashboard(root); break;
        }
    }

    // 1. DASHBOARD
    function renderDashboard(root) {
        const tab = currentRoute.params.tab || 'challenges';
        const showCh = tab === 'challenges' || tab === 'all';
        const showBt = tab === 'battles' || tab === 'all';

        const challengesHtml = state.challenges.length === 0
            ? `<div class="alert alert-info" style="margin-bottom:0;"><p style="margin:0;">Non hai ancora creato nessuna challenge. Usa il tasto <strong>+ Nuova</strong> per iniziare.</p></div>`
            : `<div class="dex-list">${state.challenges.map((c) => {
                const isAcc = c.status === 'accepted';
                return `
                <div class="dex-row">
                    <div class="dex-row-info" style="flex:1;min-width:0;">
                        <h4 class="dex-row-title">${esc(c.title)}</h4>
                        <div class="challenge-status-row">
                            <span class="challenge-status-badge ${isAcc ? 'is-accepted' : 'is-pending'}">${isAcc ? '✅ Accettata' : '⏳ In attesa'}</span>
                            <span class="challenge-date-meta">${esc(c.createdAt)}</span>
                        </div>
                        <div class="dex-row-actions">
                            <button type="button" class="dex-action-btn" onclick="navigate('challenges/show',{id:${c.id}})">Visualizza</button>
                            <button type="button" class="dex-action-btn dex-action-danger" onclick="deleteChallenge(${c.id})">Elimina</button>
                        </div>
                    </div>
                    <div class="dex-row-visual">
                        ${c.pokemonId
                            ? `<img src="${gifUrl(c.pokemonId)}" onerror="this.onerror=null;this.src='${artUrl(c.pokemonId)}';" alt="${esc(c.pokemonName)}" class="battle-row-gif" style="cursor:pointer;" onclick="openPokemonSheet(${c.pokemonId})">`
                            : `<span class="dex-avatar">${esc(c.initials || 'PK')}</span>`}
                    </div>
                </div>`;
            }).join('')}</div>`;

        const battlesHtml = state.battles.length === 0
            ? `<div class="alert alert-info" style="margin-bottom:0;"><p style="margin:0;">Nessuna battaglia ancora giocata. Premi <strong>+ Battaglia</strong> per scendere in arena.</p></div>`
            : `<div class="dex-list">${state.battles.map((b) => {
                const done = b.status === 'completed';
                const modeLbl = b.mode === 'remote' ? '📧 Remoto' : '🤖 CPU';
                const winP = b.winnerSide === 'p2' ? b.p2 : b.p1;
                const loseP = b.winnerSide === 'p2' ? b.p1 : b.p2;
                const titleTxt = done
                    ? `🏆 ${esc(winP.nome)} batte ${esc(loseP.nome)}`
                    : `⚔️ ${esc(b.p1.nome)} vs ${esc(b.p2 ? b.p2.nome : 'In attesa...')}`;
                return `
                <div class="dex-row">
                    <div class="dex-row-info" style="flex:1;min-width:0;">
                        <h4 class="dex-row-title">${titleTxt}</h4>
                        <div class="dex-row-sub">${modeLbl} · ${done ? 'Conclusa' : (b.status === 'waiting' ? 'In attesa invito' : 'In corso')} · Turni: ${Math.max(1, (b.turn || 1) - (done ? 1 : 0))} · ${esc(b.createdAt)}</div>
                        <div class="dex-row-actions">
                            ${done
                                ? `<button type="button" class="dex-action-btn" onclick="navigate('battle/result',{id:${b.id}})">Risultato</button>`
                                : `<button type="button" class="dex-action-btn dex-action-primary" onclick="navigate('battle/play',{id:${b.id}})">Continua</button>`}
                            <button type="button" class="dex-action-btn dex-action-danger" onclick="deleteBattle(${b.id})">🗑️ Elimina</button>
                        </div>
                    </div>
                    <div class="dex-row-visual">
                        <div class="battle-row-gifs">
                            <img src="${gifUrl(b.p1.id)}" onerror="this.onerror=null;this.src='${artUrl(b.p1.id)}';" alt="${esc(b.p1.nome)}" class="battle-row-gif" style="cursor:pointer;" onclick="openPokemonSheet(${b.p1.id})">
                            <span class="battle-row-vs">VS</span>
                            ${b.p2
                                ? `<img src="${gifUrl(b.p2.id)}" onerror="this.onerror=null;this.src='${artUrl(b.p2.id)}';" alt="${esc(b.p2.nome)}" class="battle-row-gif" style="cursor:pointer;" onclick="openPokemonSheet(${b.p2.id})">`
                                : `<span style="font-size:24px;padding:0 8px;">❓</span>`}
                        </div>
                    </div>
                </div>`;
            }).join('')}</div>`;

        root.innerHTML = `
            <div class="dashboard">
                ${consumeFlashHtml()}
                <div class="dash-section-switcher" role="tablist">
                    <button type="button" class="dash-switcher-btn ${tab === 'challenges' ? 'is-active' : ''}" onclick="navigate('dashboard',{tab:'challenges'},true)">
                        🎯 Le tue Challenge <span class="studio-count-badge">${state.challenges.length}</span>
                    </button>
                    <button type="button" class="dash-switcher-btn ${tab === 'battles' ? 'is-active' : ''}" onclick="navigate('dashboard',{tab:'battles'},true)">
                        ⚔️ Storico Battaglie <span class="studio-count-badge blue">${state.battles.length}</span>
                    </button>
                    <button type="button" class="dash-switcher-btn ${tab === 'all' ? 'is-active' : ''}" onclick="navigate('dashboard',{tab:'all'},true)">
                        Tutte
                    </button>
                </div>

                <div class="studio-dash-grid" style="${tab !== 'all' ? 'grid-template-columns:1fr;' : ''}">
                    ${showCh ? `
                    <section class="studio-panel">
                        <div class="studio-panel-header">
                            <h3 class="studio-panel-title">🎯 Le tue Challenge <span class="studio-count-badge">${state.challenges.length}</span></h3>
                            <button type="button" class="dex-action-btn dex-action-primary" onclick="navigate('challenges/create')">+ Nuova</button>
                        </div>
                        ${challengesHtml}
                    </section>` : ''}

                    ${showBt ? `
                    <section class="studio-panel">
                        <div class="studio-panel-header">
                            <h3 class="studio-panel-title">⚔️ Storico Battaglie <span class="studio-count-badge blue">${state.battles.length}</span></h3>
                            <button type="button" class="dex-action-btn dex-action-primary" onclick="navigate('battle/create')">+ Battaglia</button>
                        </div>
                        ${battlesHtml}
                    </section>` : ''}
                </div>
            </div>`;
    }

    window.deleteChallenge = function (id) {
        const c = state.challenges.find((x) => x.id === id);
        if (!c || !confirm(`Sei sicuro di voler eliminare la challenge "${c.title}"?`)) return;
        state.challenges = state.challenges.filter((x) => x.id !== id);
        saveState();
        showFlash('Challenge eliminata con successo!');
        render();
    };

    window.deleteBattle = function (id) {
        const b = state.battles.find((x) => x.id === id);
        if (!b || !confirm(`Sei sicuro di voler eliminare il combattimento ${b.p1.nome} vs ${b.p2 ? b.p2.nome : 'Avversario'}?`)) return;
        state.battles = state.battles.filter((x) => x.id !== id);
        saveState();
        showFlash('Combattimento eliminato con successo!');
        render();
    };

    // 2. CREA CHALLENGE
    function renderChallengeCreate(root) {
        root.innerHTML = `
            <div class="challenge-form">
                <h2>🎯 Crea una Nuova Challenge</h2>
                <form id="chCreateForm" class="form">
                    <div class="form-group">
                        <label for="ch_title">Titolo</label>
                        <input type="text" id="ch_title" required class="form-control" placeholder="Es. Sfida dei Campioni">
                    </div>
                    <div class="form-group">
                        <label for="ch_desc">Descrizione</label>
                        <textarea id="ch_desc" required class="form-control" rows="3" placeholder="Descrivi la tua challenge..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="ch_poke_search">🔴 Scegli il tuo Pokémon</label>
                        <input type="text" id="ch_poke_search" class="form-control" placeholder="Scrivi il nome (es. Charizard, Greninja, Pikachu...)" autocomplete="off" style="margin-bottom:8px;">
                        <div id="ch_poke_list" class="poke-search-dropdown" style="display:none;"></div>
                        <input type="hidden" id="ch_poke_id">
                        <input type="hidden" id="ch_poke_name">
                        <div id="ch_poke_preview" class="poke-preview-card poke-preview-p1" style="display:none;"></div>
                    </div>
                    <div class="form-group">
                        <label for="ch_opp">Chi vuoi sfidare?</label>
                        <select id="ch_opp" required class="form-control">
                            <option value="Ash Ketchum">Ash Ketchum</option>
                            <option value="Gary Oak">Gary Oak</option>
                            <option value="Misty Waterflower">Misty Waterflower</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Crea Challenge</button>
                        <button type="button" class="btn btn-secondary" onclick="navigate('dashboard',{tab:'challenges'})">Annulla</button>
                    </div>
                </form>
            </div>`;

        bindWorldPicker('ch_poke_search', 'ch_poke_list', 'ch_poke_id', 'ch_poke_preview', 'ch_poke_name');
        document.getElementById('chCreateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            await resolveTypedPoke('ch_poke_search', 'ch_poke_id', 'ch_poke_name');
            const title = document.getElementById('ch_title').value.trim();
            const desc = document.getElementById('ch_desc').value.trim();
            const opp = document.getElementById('ch_opp').value;
            const pid = Number(document.getElementById('ch_poke_id').value) || 6;
            const pname = document.getElementById('ch_poke_name').value || 'Charizard';
            state.challenges.unshift({
                id: nextId(state.challenges),
                title, description: desc, status: 'pending',
                opponent: opp,
                initials: opp.split(' ').map((w) => w[0]).join('').toUpperCase().slice(0, 2),
                pokemonId: pid, pokemonName: pname,
                progress: 50, createdAt: todayStr()
            });
            saveState();
            showFlash(`Challenge "${title}" creata con successo!`);
            navigate('dashboard', { tab: 'challenges' });
        });
    }

    // 3. DETTAGLIO CHALLENGE
    function renderChallengeDetail(root) {
        const c = state.challenges.find((x) => x.id === Number(currentRoute.params.id)) || state.challenges[0];
        if (!c) { navigate('dashboard', { tab: 'challenges' }); return; }
        root.innerHTML = `
            <div class="challenge-form">
                <h2>🎯 ${esc(c.title)}</h2>
                <p style="color:#475569;margin-bottom:16px;">${esc(c.description)}</p>
                <div class="remote-challenger-card" style="margin-bottom:16px;">
                    <img src="${gifUrl(c.pokemonId || 6)}" onerror="this.onerror=null;this.src='${artUrl(c.pokemonId || 6)}';" alt="${esc(c.pokemonName)}" class="remote-challenger-gif" onclick="openPokemonSheet(${c.pokemonId || 6})">
                    <div style="flex:1;">
                        <div style="font-size:11px;font-weight:700;color:#ef4444;text-transform:uppercase;">Il tuo Pokémon</div>
                        <strong style="font-size:18px;">${esc(c.pokemonName || 'Charizard')}</strong>
                        <div style="font-size:12px;color:#64748b;">Avversario: ${esc(c.opponent)} · ${c.status === 'accepted' ? 'Accettata' : 'In attesa'}</div>
                    </div>
                    <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${c.pokemonId || 6})">📋 Scheda</button>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-primary" onclick="startBattleFromChallenge(${c.pokemonId || 6})">⚔️ Lotta Ora!</button>
                    <button type="button" class="btn btn-secondary" onclick="navigate('dashboard',{tab:'challenges'})">Torna alla Dashboard</button>
                </div>
            </div>`;
    }

    window.startBattleFromChallenge = async function (p1Id) {
        const p1 = await fetchPokemonDetail(p1Id);
        const pool = [3, 6, 9, 25, 94, 130, 149, 150, 248, 384, 445, 448, 658].filter((x) => x !== p1.id);
        const p2 = await fetchPokemonDetail(pool[Math.floor(Math.random() * pool.length)]);
        const nb = createBattleObj({ mode: 'cpu', difficulty: 'normal', p1, p2, opponentName: 'CPU AI' });
        navigate('battle/play', { id: nb.id, intro: true });
    };

    // 4. CREA BATTAGLIA (CPU AI vs INVITO REMOTO EMAIL)
    function renderBattleCreate(root) {
        root.innerHTML = `
            <div class="challenge-form">
                <h2>⚔️ Nuova Battaglia Pokémon</h2>
                <p style="font-size:13px;color:#64748b;margin-top:-6px;margin-bottom:16px;">
                    Database Mondiale (1.025 Pokémon) — Combatti subito contro la CPU o invita un avversario online via email!
                </p>
                <form id="battleCreateForm" class="form">
                    <input type="hidden" id="battle_mode" value="cpu">
                    <div class="form-group">
                        <label>Modalità di Scontro</label>
                        <div class="battle-mode-switcher">
                            <button type="button" id="mode-btn-cpu" class="battle-mode-btn is-active" onclick="setCreateMode('cpu')">
                                <span class="battle-mode-icon">🤖</span>
                                <span class="battle-mode-text"><strong>Contro la CPU</strong><small>Lotta immediata AI</small></span>
                            </button>
                            <button type="button" id="mode-btn-remote" class="battle-mode-btn" onclick="setCreateMode('remote')">
                                <span class="battle-mode-icon">📧</span>
                                <span class="battle-mode-text"><strong>Invito Email</strong><small>Sfida online 24/7</small></span>
                            </button>
                        </div>
                    </div>

                    <div id="cpu-sec" class="form-group">
                        <label for="cpu_diff">Difficoltà CPU</label>
                        <select id="cpu_diff" class="form-control">
                            <option value="normal">🤖 CPU Normale — Strategia equilibrata</option>
                            <option value="expert">🔥 CPU Esperto — Mosse speciali mirate</option>
                        </select>
                    </div>

                    <div id="rem-sec" class="form-group" style="display:none;">
                        <label for="opp_email">📧 Email dell'Avversario da invitare</label>
                        <input type="email" id="opp_email" class="form-control" placeholder="es. amico@gmail.com">
                        <div style="font-size:12px;color:#64748b;margin-top:6px;">
                            Verrà generato un link online diretto: l'avversario si collega dal proprio dispositivo, sceglie il suo Pokémon e combatterete live!
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="bt_p1_search">🔴 Scegli il tuo Pokémon</label>
                        <input type="text" id="bt_p1_search" class="form-control" placeholder="Es. Charizard, Rayquaza, Greninja, Pikachu..." autocomplete="off" style="margin-bottom:8px;">
                        <div id="bt_p1_list" class="poke-search-dropdown" style="display:none;"></div>
                        <input type="hidden" id="bt_p1_id">
                        <div id="bt_p1_preview" class="poke-preview-card poke-preview-p1" style="display:none;"></div>
                    </div>

                    <div class="form-group" id="opp-poke-sec">
                        <label for="bt_p2_search">🔵 Pokémon della CPU <span style="font-weight:400;color:#64748b;">(opzionale — vuoto = casuale)</span></label>
                        <input type="text" id="bt_p2_search" class="form-control" placeholder="Es. Blastoise, Mewtwo, Garchomp, Gengar..." autocomplete="off" style="margin-bottom:8px;">
                        <div id="bt_p2_list" class="poke-search-dropdown" style="display:none;"></div>
                        <input type="hidden" id="bt_p2_id">
                        <div id="bt_p2_preview" class="poke-preview-card poke-preview-p2" style="display:none;"></div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" id="battleSubmitBtn" class="btn btn-primary">⚔️ Inizia Scontro vs CPU</button>
                        <button type="button" class="btn btn-secondary" onclick="navigate('dashboard',{tab:'battles'})">Annulla</button>
                    </div>
                </form>
            </div>`;

        bindWorldPicker('bt_p1_search', 'bt_p1_list', 'bt_p1_id', 'bt_p1_preview');
        bindWorldPicker('bt_p2_search', 'bt_p2_list', 'bt_p2_id', 'bt_p2_preview');

        document.getElementById('battleCreateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('battleSubmitBtn');
            await resolveTypedPoke('bt_p1_search', 'bt_p1_id');
            await resolveTypedPoke('bt_p2_search', 'bt_p2_id');

            const p1Id = Number(document.getElementById('bt_p1_id').value);
            const p2Id = Number(document.getElementById('bt_p2_id').value);
            const mode = document.getElementById('battle_mode').value;
            const diff = document.getElementById('cpu_diff').value;
            const oppEmail = document.getElementById('opp_email').value.trim();

            if (!p1Id) { alert('Scrivi e seleziona il tuo Pokémon prima di iniziare!'); return; }
            if (mode === 'remote' && (!oppEmail || !oppEmail.includes('@'))) {
                alert('Inserisci un indirizzo email valido per invitare il tuo avversario!');
                return;
            }

            btn.disabled = true;
            btn.textContent = '⏳ Caricamento Pokémon...';

            try {
                const p1 = await fetchPokemonDetail(p1Id);
                if (mode === 'remote') {
                    const roomId = 'pokechallenge-' + Math.random().toString(36).slice(2, 10);
                    const nb = createBattleObj({
                        mode: 'remote',
                        status: 'waiting',
                        roomId,
                        mySide: 'p1',
                        opponentEmail: oppEmail,
                        opponentName: oppEmail,
                        challengerName: state.user.name,
                        p1,
                        p2: null
                    });
                    hostRemoteRoom(nb);
                    showFlash(`Invito online pronto per ${oppEmail}! Premi "Invia Email" o "Copia Link".`);
                    navigate('battle/play', { id: nb.id });
                } else {
                    let chosenP2Id = p2Id;
                    if (!chosenP2Id || chosenP2Id === p1.id) {
                        const pool = [3, 6, 9, 25, 94, 130, 149, 150, 248, 257, 282, 384, 445, 448, 658, 778, 887, 1007, 1008].filter((x) => x !== p1.id);
                        chosenP2Id = pool[Math.floor(Math.random() * pool.length)];
                    }
                    const p2 = await fetchPokemonDetail(chosenP2Id);
                    const nb = createBattleObj({
                        mode: 'cpu',
                        difficulty: diff,
                        opponentName: diff === 'expert' ? 'CPU Esperto' : 'CPU AI',
                        challengerName: state.user.name,
                        p1, p2
                    });
                    navigate('battle/play', { id: nb.id, intro: true });
                }
            } catch (err) {
                alert('Errore nel caricamento del Pokémon. Riprova!');
                btn.disabled = false;
                btn.textContent = mode === 'remote' ? '📧 Crea Scontro e Invita via Email' : '⚔️ Inizia Scontro vs CPU';
            }
        });
    }

    window.setCreateMode = function (mode) {
        document.getElementById('battle_mode').value = mode;
        document.getElementById('mode-btn-cpu').classList.toggle('is-active', mode === 'cpu');
        document.getElementById('mode-btn-remote').classList.toggle('is-active', mode === 'remote');
        document.getElementById('cpu-sec').style.display = mode === 'cpu' ? 'block' : 'none';
        document.getElementById('rem-sec').style.display = mode === 'remote' ? 'block' : 'none';
        document.getElementById('opp-poke-sec').style.display = mode === 'cpu' ? 'block' : 'none';
        document.getElementById('battleSubmitBtn').textContent = mode === 'remote'
            ? '📧 Crea Scontro e Invita via Email'
            : '⚔️ Inizia Scontro vs CPU';
    };

    function createBattleObj({ mode, difficulty = 'normal', status = 'ongoing', roomId = '', mySide = 'p1', opponentEmail = '', opponentName = 'CPU AI', challengerName = state.user.name, p1, p2 }) {
        const p1Max = Math.max(30, Number(p1.hp) || 80);
        const p2Max = p2 ? Math.max(30, Number(p2.hp) || 80) : 80;
        const nb = {
            id: nextId(state.battles),
            mode, difficulty, status, roomId, mySide,
            opponentEmail, opponentName, challengerName,
            turn: 1,
            p1, p2,
            p1MaxHp: p1Max, p2MaxHp: p2Max,
            p1Hp: p1Max, p2Hp: p2Max,
            p1Energy: 50, p2Energy: 50,
            lastAttack: null,
            battleLog: [
                status === 'waiting'
                    ? `Invito remoto creato per ${opponentEmail}! In attesa di connessione...`
                    : `Battaglia iniziata: ${p1.nome} (${p1.tipo_primario}) vs ${p2.nome} (${p2.tipo_primario})!`
            ],
            createdAt: todayStr()
        };
        state.battles.unshift(nb);
        saveState();
        return nb;
    }

    // 5. ACCETTA INVITO REMOTO VIA EMAIL (?join=ROOM&p1=ID&host=NAME)
    async function renderBattleJoin(root) {
        const { room, p1Id, host, email } = currentRoute.params;
        root.innerHTML = `<div class="challenge-form"><div style="padding:30px;text-align:center;color:#64748b;">Caricamento invito remoto...</div></div>`;
        let p1;
        try { p1 = await fetchPokemonDetail(Number(p1Id) || 6); }
        catch (e) { p1 = { id: 6, nome: 'Charizard', tipo_primario: 'Fuoco', hp: 78, attacco: 84, difesa: 78, sp_attacco: 109, sp_difesa: 85, velocita: 100 }; }

        const defName = email ? fmtName(email.split('@')[0]) : 'Sfidante';
        root.innerHTML = `
            <div class="challenge-form">
                <h2>📧 Invito a Scontro Remoto!</h2>
                <p style="font-size:13.5px;color:#475569;margin-bottom:16px;">
                    <strong>${esc(host || 'Un allenatore')}</strong> ti ha sfidato online su PokéChallenge Arena!
                </p>
                <div class="remote-challenger-card">
                    <img src="${gifUrl(p1.id)}" onerror="this.onerror=null;this.src='${artUrl(p1.id)}';" alt="${esc(p1.nome)}" class="remote-challenger-gif" onclick="openPokemonSheet(${p1.id})">
                    <div style="flex:1;">
                        <div style="font-size:11px;font-weight:700;color:#ef4444;text-transform:uppercase;">Pokémon Sfidante</div>
                        <strong style="font-size:18px;">${esc(p1.nome)}</strong>
                        <div style="font-size:12px;color:#64748b;">${esc(p1.tipo_primario)}${p1.tipo_secondario ? ' / ' + esc(p1.tipo_secondario) : ''} · HP ${p1.hp}</div>
                    </div>
                    <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${p1.id})">📋 Scheda</button>
                </div>

                <form id="joinForm" class="form" style="margin-top:18px;">
                    <div class="form-group">
                        <label for="join_name">Il tuo nome Allenatore</label>
                        <input type="text" id="join_name" value="${esc(defName)}" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="join_p2_search">🔵 Scegli il tuo Pokémon per la lotta</label>
                        <input type="text" id="join_p2_search" class="form-control" placeholder="Es. Mewtwo, Lucario, Blastoise, Gengar..." autocomplete="off" style="margin-bottom:8px;">
                        <div id="join_p2_list" class="poke-search-dropdown" style="display:none;"></div>
                        <input type="hidden" id="join_p2_id">
                        <div id="join_p2_preview" class="poke-preview-card poke-preview-p2" style="display:none;"></div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" id="joinSubmitBtn" class="btn btn-primary" style="width:100%;">⚔️ Accetta e Entra in Arena!</button>
                    </div>
                </form>
            </div>`;

        bindWorldPicker('join_p2_search', 'join_p2_list', 'join_p2_id', 'join_p2_preview');
        document.getElementById('joinForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            await resolveTypedPoke('join_p2_search', 'join_p2_id');
            const p2Id = Number(document.getElementById('join_p2_id').value);
            if (!p2Id) { alert('Scegli il tuo Pokémon prima di entrare in arena!'); return; }
            const btn = document.getElementById('joinSubmitBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Connessione allo scontro...';

            const oppName = document.getElementById('join_name').value.trim() || defName;
            state.user.name = oppName;
            const p2 = await fetchPokemonDetail(p2Id);
            const nb = createBattleObj({
                mode: 'remote',
                status: 'ongoing',
                roomId: room,
                mySide: 'p2',
                opponentEmail: email || '',
                opponentName: oppName,
                challengerName: host || 'Sfidante',
                p1, p2
            });

            joinRemoteRoom(nb, (connected) => {
                if (!connected) {
                    // Fallback fluido se l'host ha chiuso la scheda: continua subito contro l'AI del Pokémon dell'host!
                    nb.mode = 'cpu';
                    nb.mySide = 'p1';
                    nb.p1 = p2; nb.p2 = p1;
                    const tmpMax = nb.p1MaxHp; nb.p1MaxHp = nb.p2MaxHp; nb.p2MaxHp = tmpMax;
                    nb.p1Hp = nb.p1MaxHp; nb.p2Hp = nb.p2MaxHp;
                    nb.opponentName = (host || 'Avversario') + ' (AI)';
                    saveState();
                }
                window.history.replaceState({}, '', location.pathname);
                navigate('battle/play', { id: nb.id, intro: true });
            });
        });
    }

    // 6. ARENA BATTAGLIA PLAY
    function renderBattlePlay(root) {
        let b = state.battles.find((x) => x.id === Number(currentRoute.params.id));
        if (!b) b = state.battles.find((x) => x.status !== 'completed') || state.battles[0];
        if (!b) {
            navigate('battle/create');
            return;
        }
        if (b.status === 'completed') {
            navigate('battle/result', { id: b.id }, true);
            return;
        }
        if (b.mode === 'remote' && b.mySide === 'p1' && b.roomId) {
            hostRemoteRoom(b);
        }

        const p1 = b.p1;
        const p2 = b.p2 || { id: 150, nome: 'In attesa...', tipo_primario: 'Normale', hp: 80, attacco: 0, difesa: 0, sp_attacco: 0, sp_difesa: 0, velocita: 0 };
        const isWaiting = b.mode === 'remote' && b.status === 'waiting';
        const isCpu = b.mode === 'cpu';
        const isRemote = b.mode === 'remote';
        const isP1Turn = (b.turn % 2 === 1);
        const mySide = b.mySide || 'p1';
        const isCpuTurn = isCpu && !isP1Turn && !isWaiting;
        const isRemoteWaitTurn = isRemote && !isWaiting && ((isP1Turn && mySide !== 'p1') || (!isP1Turn && mySide !== 'p2'));

        const p1Pct = Math.round((b.p1Hp / Math.max(1, b.p1MaxHp)) * 100);
        const p2Pct = Math.round((b.p2Hp / Math.max(1, b.p2MaxHp)) * 100);
        const hpCls = (pct) => pct > 50 ? 'hp-high' : (pct > 20 ? 'hp-mid' : 'hp-low');
        const activePoke = isP1Turn ? p1 : p2;
        const curEn = isP1Turn ? b.p1Energy : b.p2Energy;
        const canSpec = curEn >= SPECIAL_COST;
        const physMove = getMoveForType(activePoke.tipo_primario, 'physical');
        const specMove = getMoveForType(activePoke.tipo_primario, 'special');

        const baseUrl = location.origin + location.pathname;
        const inviteUrl = b.roomId
            ? `${baseUrl}?join=${encodeURIComponent(b.roomId)}&p1=${p1.id}&host=${encodeURIComponent(state.user.name)}&email=${encodeURIComponent(b.opponentEmail || '')}`
            : '';
        const mailtoHref = b.roomId
            ? `mailto:${encodeURIComponent(b.opponentEmail || '')}?subject=${encodeURIComponent('⚔️ Ti sfido su PokéChallenge Arena!')}&body=${encodeURIComponent(`Ciao!\n\nTi sfido a uno scontro Pokémon live!\nHo scelto ${p1.nome}.\n\nApri questo link per scegliere il tuo Pokémon e iniziare la battaglia:\n${inviteUrl}`)}`
            : '';

        const la = b.lastAttack;

        root.innerHTML = `
            ${consumeFlashHtml()}

            <div class="arena-mode-bar">
                <div class="arena-mode-badges">
                    ${isRemote
                        ? `<span class="arena-mode-pill remote">📧 Scontro Remoto · ${esc(b.opponentEmail || b.opponentName)}</span>`
                        : `<span class="arena-mode-pill cpu">🤖 Scontro vs ${esc(b.opponentName || 'CPU AI')}</span>`}
                </div>
                ${!isWaiting ? `<button type="button" class="dex-action-btn" onclick="replayCurrent3DIntro(${b.id})">🎬 Intro 3D</button>` : ''}
            </div>

            ${isRemote && inviteUrl ? `
            <div class="remote-invite-box ${isWaiting ? 'is-waiting' : 'is-connected'}">
                <div>
                    <strong>${isWaiting ? `⏳ In attesa che ${esc(b.opponentEmail || 'l\'avversario')} si colleghi...` : `✅ ${esc(b.opponentName)} è connesso allo scontro!`}</strong>
                    <div style="font-size:12px;color:#64748b;margin-top:2px;">Invia l'invito via email o condividi il link: funziona 24/7 da qualsiasi telefono!</div>
                </div>
                <input type="text" id="remote-invite-url-input" value="${esc(inviteUrl)}" readonly class="form-control" style="font-size:12px;">
                <div class="remote-invite-actions">
                    <a href="${mailtoHref}" class="dex-action-btn dex-action-primary">📧 Invia Email</a>
                    <button type="button" class="dex-action-btn" onclick="copyRemoteUrl()">📋 Copia Link</button>
                </div>
            </div>` : ''}

            <div class="arena-workspace">
                <div class="arena-stage-wrap">
                    ${la ? `
                    <div class="last-attack-banner ${la.is_crit ? 'crit-banner' : ''}">
                        <img src="${la.gif}" alt="${esc(la.move_name)}">
                        <div>
                            <strong>${esc(la.attacker_name)}</strong> usa <strong>${esc(la.move_name)}</strong> (<em>${esc(la.category)}</em>)
                            → <span style="color:#fca5a5;font-weight:800;">-${la.damage} HP</span>!
                            ${la.is_crit ? '<span class="crit-pill">💥 COLPO CRITICO x1.5</span>' : ''}
                            ${la.note ? `<div style="color:#fde68a;font-weight:600;font-size:12px;">${esc(la.note)}</div>` : ''}
                        </div>
                    </div>` : ''}

                    <div class="arena-matchup">
                        <!-- Card P1 -->
                        <article id="card-p1" class="poke-card type-${typeSlug(p1.tipo_primario)} ${isP1Turn ? 'is-turn' : ''} ${la && la.target === 'p1' ? 'battle-card-hit' : ''}">
                            ${la && la.target === 'p1' ? `<div class="battle-damage-badge ${la.is_crit ? 'crit' : ''}">${la.is_crit ? '💥 ' : ''}-${la.damage} HP</div>` : ''}
                            <div class="poke-card-top">
                                <h3 class="poke-card-name" style="cursor:pointer;" onclick="openPokemonSheet(${p1.id})">${esc(p1.nome)}</h3>
                                <span class="poke-turn-pill">${isP1Turn ? '⚡ Tuo turno' : 'Turno ' + b.turn}</span>
                            </div>
                            <div class="poke-type-row" style="justify-content:space-between;align-items:center;">
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <span class="poke-type-pill t-${typeSlug(p1.tipo_primario)}">${esc(p1.tipo_primario)}</span>
                                    ${p1.tipo_secondario ? `<span class="poke-type-pill t-${typeSlug(p1.tipo_secondario)}">${esc(p1.tipo_secondario)}</span>` : ''}
                                </div>
                                <button type="button" class="poke-sheet-trigger" onclick="openPokemonSheet(${p1.id})">📋 Scheda</button>
                            </div>
                            <div class="poke-sprite-stage" style="cursor:pointer;" onclick="openPokemonSheet(${p1.id})">
                                <img class="poke-sprite-img" src="${gifUrl(p1.id)}" onerror="this.onerror=null;this.src='${artUrl(p1.id)}';" alt="${esc(p1.nome)}">
                                <div id="fx-p1" class="battle-fx-overlay"><img id="fx-img-p1" src="" alt="FX"></div>
                            </div>
                            <div class="studio-bar-track"><div class="studio-bar-fill ${hpCls(p1Pct)}" style="width:${p1Pct}%;"></div><span class="studio-bar-label">HP ${b.p1Hp} / ${b.p1MaxHp}</span></div>
                            <div class="studio-bar-track"><div class="studio-bar-fill ${b.p1Energy >= SPECIAL_COST ? 'energy-on' : 'energy-off'}" style="width:${b.p1Energy}%;"></div><span class="studio-bar-label">⚡ Energia ${b.p1Energy}%</span></div>
                            <div class="poke-stats-grid">
                                <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val">${p1.attacco}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val">${p1.difesa}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val">${p1.sp_attacco}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val">${p1.velocita}</span></div>
                            </div>
                        </article>

                        <div class="arena-vs-badge">VS</div>

                        <!-- Card P2 -->
                        <article id="card-p2" class="poke-card type-${typeSlug(p2.tipo_primario)} ${!isP1Turn ? 'is-turn' : ''} ${la && la.target === 'p2' ? 'battle-card-hit' : ''}">
                            ${la && la.target === 'p2' ? `<div class="battle-damage-badge ${la.is_crit ? 'crit' : ''}">${la.is_crit ? '💥 ' : ''}-${la.damage} HP</div>` : ''}
                            <div class="poke-card-top">
                                <h3 class="poke-card-name" ${!isWaiting ? `style="cursor:pointer;" onclick="openPokemonSheet(${p2.id})"` : ''}>${isWaiting ? 'In attesa...' : esc(p2.nome)}</h3>
                                <span class="poke-turn-pill">${isWaiting ? '⏳ Invitato' : (!isP1Turn ? (isCpu ? '🤖 Turno CPU' : '⚡ Turno avversario') : esc(b.opponentName || 'CPU AI'))}</span>
                            </div>
                            <div class="poke-type-row" style="justify-content:space-between;align-items:center;">
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    ${!isWaiting ? `<span class="poke-type-pill t-${typeSlug(p2.tipo_primario)}">${esc(p2.tipo_primario)}</span>${p2.tipo_secondario ? `<span class="poke-type-pill t-${typeSlug(p2.tipo_secondario)}">${esc(p2.tipo_secondario)}</span>` : ''}` : ''}
                                </div>
                                ${!isWaiting ? `<button type="button" class="poke-sheet-trigger" onclick="openPokemonSheet(${p2.id})">📋 Scheda</button>` : ''}
                            </div>
                            <div class="poke-sprite-stage" ${!isWaiting ? `style="cursor:pointer;" onclick="openPokemonSheet(${p2.id})"` : ''}>
                                ${isWaiting
                                    ? '<div style="font-size:46px;opacity:0.4;">❓</div>'
                                    : `<img class="poke-sprite-img" src="${gifUrl(p2.id)}" onerror="this.onerror=null;this.src='${artUrl(p2.id)}';" alt="${esc(p2.nome)}">`}
                                <div id="fx-p2" class="battle-fx-overlay"><img id="fx-img-p2" src="" alt="FX"></div>
                            </div>
                            <div class="studio-bar-track"><div class="studio-bar-fill ${hpCls(p2Pct)}" style="width:${p2Pct}%;"></div><span class="studio-bar-label">HP ${b.p2Hp} / ${b.p2MaxHp}</span></div>
                            <div class="studio-bar-track"><div class="studio-bar-fill ${b.p2Energy >= SPECIAL_COST ? 'energy-on' : 'energy-off'}" style="width:${b.p2Energy}%;"></div><span class="studio-bar-label">⚡ Energia ${b.p2Energy}%</span></div>
                            <div class="poke-stats-grid">
                                <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val">${p2.attacco}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val">${p2.difesa}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val">${p2.sp_attacco}</span></div>
                                <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val">${p2.velocita}</span></div>
                            </div>
                        </article>
                    </div>

                    <!-- Move Dock / CPU AI / Remote Wait -->
                    ${isWaiting
                        ? `<div class="cpu-thinking-banner">⏳ Appena <strong>${esc(b.opponentEmail || 'l\'avversario')}</strong> apre il link di invito e sceglie il suo Pokémon, lo scontro inizia in diretta con l'Intro 3D!</div>`
                        : isCpuTurn
                        ? `<div class="cpu-thinking-banner">🤖 <strong>${esc(p2.nome)} (CPU)</strong> sta preparando la sua mossa...</div>`
                        : isRemoteWaitTurn
                        ? `<div class="cpu-thinking-banner">⏳ In attesa della mossa di <strong>${esc(activePoke.nome)}</strong> dal dispositivo remoto...</div>`
                        : `<div class="arena-move-dock">
                            <button type="button" class="move-btn move-btn-physical" onclick="triggerAttack(${b.id},'physical')">
                                <img class="move-btn-gif" src="${physMove.gif}" alt="Fisico">
                                <span class="move-btn-meta">
                                    <span class="move-btn-title">Attacco Fisico · ${esc(physMove.name)}</span>
                                    <span class="move-btn-sub">${esc(activePoke.nome)} · +${PHYSICAL_GAIN}% Energia ⚡</span>
                                </span>
                            </button>
                            ${canSpec ? `
                            <button type="button" class="move-btn move-btn-special" onclick="triggerAttack(${b.id},'special')">
                                <img class="move-btn-gif" src="${specMove.gif}" alt="Speciale">
                                <span class="move-btn-meta">
                                    <span class="move-btn-title">Attacco Speciale · ${esc(specMove.name)}</span>
                                    <span class="move-btn-sub">${esc(activePoke.nome)} · -${SPECIAL_COST}% Energia ⚡</span>
                                </span>
                            </button>` : `
                            <div class="move-btn move-btn-disabled" aria-disabled="true">
                                <img class="move-btn-gif" src="${specMove.gif}" alt="Bloccato">
                                <span class="move-btn-meta">
                                    <span class="move-btn-title">🔒 ${esc(specMove.name)}</span>
                                    <span class="move-btn-sub">Serve ${SPECIAL_COST}% Energia (hai ${curEn}%)</span>
                                </span>
                            </div>`}
                        </div>`}

                    <div class="arena-log-card">
                        <h4>📜 Diario di Battaglia</h4>
                        <ul class="arena-log-list">
                            ${(b.battleLog || []).slice().reverse().map((l) => `<li>${esc(l)}</li>`).join('')}
                        </ul>
                    </div>
                </div>

                <!-- Sidebar Storico -->
                <aside class="history-sidebar">
                    <h3>Storico Battaglie</h3>
                    ${state.battles.map((rb) => {
                        const done = rb.status === 'completed';
                        return `
                        <div class="history-item">
                            <div class="history-item-top">
                                <div class="history-item-names">${esc(rb.p1.nome)} vs ${esc(rb.p2 ? rb.p2.nome : '...')}</div>
                                <span class="history-status-pill ${done ? 'completed' : 'ongoing'}">${done ? 'Conclusa' : 'In corso'}</span>
                            </div>
                            <div class="history-item-bottom">
                                <div class="history-thumbs">
                                    <img src="${gifUrl(rb.p1.id)}" onerror="this.onerror=null;this.src='${artUrl(rb.p1.id)}';" style="cursor:pointer;" onclick="openPokemonSheet(${rb.p1.id})">
                                    ${rb.p2 ? `<img src="${gifUrl(rb.p2.id)}" onerror="this.onerror=null;this.src='${artUrl(rb.p2.id)}';" style="cursor:pointer;" onclick="openPokemonSheet(${rb.p2.id})">` : ''}
                                </div>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <button type="button" class="dex-action-btn" onclick="navigate('${done ? 'battle/result' : 'battle/play'}',{id:${rb.id}})">${done ? 'Risultato' : 'Continua'}</button>
                                    <button type="button" class="dex-action-btn dex-action-danger" onclick="deleteBattle(${rb.id})">🗑️</button>
                                </div>
                            </div>
                        </div>`;
                    }).join('')}
                </aside>
            </div>`;

        // Auto-play 3D Intro on fresh battle
        if (currentRoute.params.intro && !isWaiting) {
            currentRoute.params.intro = false;
            window.play3DIntro(b);
        }

        // Auto-play CPU turn
        if (isCpuTurn) {
            cpuTimer = setTimeout(() => {
                const prob = b.difficulty === 'expert' ? 85 : 60;
                const mv = (b.p2Energy >= SPECIAL_COST && (Math.random() * 100) <= prob) ? 'special' : 'physical';
                window.triggerAttack(b.id, mv);
            }, 1050);
        }
    }

    window.replayCurrent3DIntro = function (id) {
        const b = state.battles.find((x) => x.id === id);
        if (b) window.play3DIntro(b);
    };

    window.copyRemoteUrl = function () {
        const inp = document.getElementById('remote-invite-url-input');
        if (!inp) return;
        inp.select();
        inp.setSelectionRange(0, 99999);
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(inp.value).then(() => alert('Link di invito copiato! Invialo al tuo avversario.'));
        } else {
            document.execCommand('copy');
            alert('Link di invito copiato!');
        }
    };

    // 7. RISULTATO BATTAGLIA
    function renderBattleResult(root) {
        const b = state.battles.find((x) => x.id === Number(currentRoute.params.id)) || state.battles[0];
        if (!b) { navigate('dashboard', { tab: 'battles' }); return; }
        const win = b.winnerSide === 'p2' ? b.p2 : b.p1;
        const lose = b.winnerSide === 'p2' ? b.p1 : b.p2;

        root.innerHTML = `
            <div class="challenge-form">
                <h2>🏆 Battaglia Conclusa!</h2>
                <div style="margin-bottom:14px;padding:18px;background:#e8f5e9;border:2px solid #4caf50;border-radius:16px;text-align:center;">
                    <img src="${gifUrl(win.id)}" onerror="this.onerror=null;this.src='${artUrl(win.id)}';" alt="${esc(win.nome)}" style="max-height:112px;margin-bottom:10px;cursor:pointer;" onclick="openPokemonSheet(${win.id})">
                    <h3 style="color:#2e7d32;margin-bottom:6px;">🎉 Vincitore: ${esc(win.nome)}</h3>
                    <p style="margin:0;font-size:13px;">
                        <strong>Tipo:</strong> ${esc(win.tipo_primario)}${win.tipo_secondario ? ' / ' + esc(win.tipo_secondario) : ''}<br>
                        HP: <strong>${win.hp}</strong> · ATK: <strong>${win.attacco}</strong> · DEF: <strong>${win.difesa}</strong>
                    </p>
                    <button type="button" class="dex-action-btn" style="margin-top:10px;" onclick="openPokemonSheet(${win.id})">📋 Scheda Vincitore</button>
                </div>
                ${lose ? `<div style="margin-bottom:14px;padding:12px;background:#ffebee;border:2px solid #ef9a9a;border-radius:12px;text-align:center;color:#b71c1c;">💀 Sconfitto: <strong>${esc(lose.nome)}</strong></div>` : ''}
                <div class="arena-log-card" style="margin-bottom:16px;">
                    <h4>📜 Riepilogo Turni</h4>
                    <ul class="arena-log-list">${(b.battleLog || []).map((l) => `<li>${esc(l)}</li>`).join('')}</ul>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-primary" onclick="navigate('battle/create')">⚔️ Nuova Battaglia</button>
                    <button type="button" class="btn btn-secondary" onclick="navigate('dashboard',{tab:'battles'})">Torna allo Storico</button>
                </div>
            </div>`;
    }

    // 8. PROFILO UTENTE
    function renderProfile(root) {
        root.innerHTML = `
            <div class="challenge-form">
                ${consumeFlashHtml()}
                <h2>👤 Il Mio Profilo Allenatore</h2>
                <form id="profileForm" class="form">
                    <div class="form-group">
                        <label for="prof_name">Nome Allenatore</label>
                        <input type="text" id="prof_name" value="${esc(state.user.name)}" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="prof_email">Email</label>
                        <input type="email" id="prof_email" value="${esc(state.user.email)}" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Salva Modifiche</button>
                </form>
                <hr style="margin:24px 0;">
                <button type="button" class="btn btn-secondary" style="width:100%;" onclick="resetDemoData()">🔄 Ripristina Scontri Demo</button>
            </div>`;

        document.getElementById('profileForm').addEventListener('submit', (e) => {
            e.preventDefault();
            state.user.name = document.getElementById('prof_name').value.trim() || 'Marco Biondi';
            state.user.email = document.getElementById('prof_email').value.trim() || 'mabiondi82@gmail.com';
            saveState();
            showFlash('Profilo aggiornato!');
            render();
        });
    }

    window.resetDemoData = function () {
        if (!confirm('Vuoi ripristinare gli scontri e le challenge iniziali di esempio?')) return;
        const u = state.user;
        state = defaultState();
        state.user = u;
        saveState();
        showFlash('Dati iniziali ripristinati!');
        navigate('dashboard', { tab: 'battles' });
    };

    // ------------------------------------------------------------------------
    // Ricerca Pokédex Mondiale (SENZA #) + Scheda
    // ------------------------------------------------------------------------
    function bindWorldPicker(inputId, listId, hiddenId, previewId, nameHiddenId) {
        const input = document.getElementById(inputId);
        const listEl = document.getElementById(listId);
        const hiddenEl = document.getElementById(hiddenId);
        const nameEl = nameHiddenId ? document.getElementById(nameHiddenId) : null;
        const previewEl = document.getElementById(previewId);
        if (!input || !listEl || !hiddenEl) return;

        ensureWorldList();

        async function selectPoke(id, name) {
            hiddenEl.value = id;
            if (nameEl) nameEl.value = name;
            input.value = name;
            listEl.style.display = 'none';
            if (!previewEl) return;

            previewEl.innerHTML = `
                <div style="display:flex;align-items:center;gap:12px;">
                    <img src="${gifUrl(id)}" onerror="this.onerror=null;this.src='${artUrl(id)}';" alt="${esc(name)}" style="width:68px;height:68px;object-fit:contain;cursor:pointer;" onclick="openPokemonSheet(${id})">
                    <div style="flex:1;"><strong>✓ ${esc(name)}</strong><div style="font-size:12px;color:#64748b;">Caricamento statistiche...</div></div>
                </div>`;
            previewEl.style.display = 'block';

            try {
                const d = await fetchPokemonDetail(id);
                const tipo = d.tipo_primario + (d.tipo_secondario ? ' / ' + d.tipo_secondario : '');
                previewEl.innerHTML = `
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <img src="${d.gif}" onerror="this.onerror=null;this.src='${d.artwork}';" alt="${esc(d.nome)}" style="width:68px;height:68px;object-fit:contain;cursor:pointer;" onclick="openPokemonSheet(${d.id})">
                        <div style="flex:1;min-width:140px;">
                            <strong>✓ ${esc(d.nome)}</strong> — <em>${esc(tipo)}</em><br>
                            <span style="font-size:12px;">HP: <strong>${d.hp}</strong> · ATK: <strong>${d.attacco}</strong> · DEF: <strong>${d.difesa}</strong> · SP.ATK: <strong>${d.sp_attacco}</strong> · SPD: <strong>${d.velocita}</strong></span>
                        </div>
                        <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${d.id})">📋 Scheda</button>
                    </div>`;
            } catch (e) {}
        }

        input.addEventListener('input', async () => {
            const q = input.value.trim().toLowerCase();
            if (!q) {
                hiddenEl.value = '';
                if (nameEl) nameEl.value = '';
                listEl.style.display = 'none';
                if (previewEl) previewEl.style.display = 'none';
                return;
            }
            const all = await ensureWorldList();
            const matches = all.filter((p) => p.name.toLowerCase().includes(q)).slice(0, 20);
            if (!matches.length) {
                listEl.innerHTML = '<div style="padding:10px;color:#64748b;font-size:13px;">Nessun Pokémon trovato</div>';
                listEl.style.display = 'block';
                return;
            }
            listEl.innerHTML = matches.map((p) => `
                <div class="poke-search-row" data-id="${p.id}" data-name="${esc(p.name)}">
                    <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.fallback}';" alt="${esc(p.name)}" class="poke-search-gif">
                    <strong>${esc(p.name)}</strong>
                </div>`).join('');
            listEl.style.display = 'block';
            listEl.querySelectorAll('.poke-search-row').forEach((row) => {
                row.addEventListener('click', () => selectPoke(Number(row.dataset.id), row.dataset.name));
            });
        });
    }

    async function resolveTypedPoke(inputId, hiddenId, nameHiddenId) {
        const input = document.getElementById(inputId);
        const hidden = document.getElementById(hiddenId);
        const nameEl = nameHiddenId ? document.getElementById(nameHiddenId) : null;
        if (!input || !hidden || hidden.value || !input.value.trim()) return;
        const all = await ensureWorldList();
        const q = input.value.trim().toLowerCase();
        const found = all.find((p) => p.name.toLowerCase() === q) || all.find((p) => p.name.toLowerCase().includes(q));
        if (found) {
            hidden.value = found.id;
            if (nameEl) nameEl.value = found.name;
        }
    }

    // ------------------------------------------------------------------------
    // User Menu Dropdown + Global Modal Dismiss + PWA Init
    // ------------------------------------------------------------------------
    window.closeUserMenu = function () {
        const menu = document.getElementById('app-user-menu');
        const btn = document.getElementById('user-menu-btn');
        if (menu) menu.classList.remove('open');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    };

    function initChrome() {
        const menu = document.getElementById('app-user-menu');
        const btn = document.getElementById('user-menu-btn');
        if (btn && menu) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = menu.classList.toggle('open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
            document.addEventListener('click', (e) => {
                if (!menu.contains(e.target)) window.closeUserMenu();
            });
        }

        document.addEventListener('click', (e) => {
            if (e.target === document.getElementById('pokemon-sheet-modal')) window.closePokemonSheet();
            if (e.target === document.getElementById('battle-3d-intro')) window.close3DIntro();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { window.closePokemonSheet(); window.close3DIntro(); }
        });

        // Service Worker & PWA Install Banner
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('./sw.js').catch(() => {});
        }
        let deferredPrompt = null;
        const banner = document.getElementById('pwa-install-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const dismissBtn = document.getElementById('pwa-dismiss-btn');
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isDismissed = localStorage.getItem('poke_pwa_dismissed') === 'true';

        if (!isStandalone && !isDismissed && banner) {
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                banner.style.display = 'flex';
            });
            setTimeout(() => {
                if (!isStandalone && !isDismissed) banner.style.display = 'flex';
            }, 1200);
            installBtn?.addEventListener('click', async () => {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    await deferredPrompt.userChoice;
                    deferredPrompt = null;
                    banner.style.display = 'none';
                } else {
                    alert("Per installare PokéChallenge come App 24/7:\n\n• Desktop Chrome / Edge (Windows, Surface Pro 9, macOS): clicca l'icona di installazione nella barra degli indirizzi oppure apri il menu ⋮ → Salva e condividi → Installa pagina come app.\n• Android / Chrome: tocca ⋮ in alto a destra → 'Installa app' o 'Aggiungi a schermata Home'.\n• iPhone / Safari: tocca Condividi in basso → 'Aggiungi alla schermata Home'.");
                }
            });
            dismissBtn?.addEventListener('click', () => {
                banner.style.display = 'none';
                localStorage.setItem('poke_pwa_dismissed', 'true');
            });
        }
    }

    function initArenaParallax() {
        const screen = document.querySelector('.pokedex-screen');
        const main = document.querySelector('.studio-main');
        const topBar = document.querySelector('.studio-topbar');
        const bottomBar = document.querySelector('.mobile-app-bottom-bar');
        if (!screen) return;
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let rafId = null;
        let lastScrollTop = 0;

        function syncTopBarHeight() {
            if (topBar && topBar.offsetHeight > 0) {
                screen.style.setProperty('--topbar-h', topBar.offsetHeight + 'px');
            }
        }

        function setBarsHidden(hidden) {
            if (bottomBar) bottomBar.classList.toggle('is-hidden-on-scroll', hidden);
            if (topBar) {
                const menuOpen = !!topBar.querySelector('.user-menu.open');
                topBar.classList.toggle('is-hidden-on-scroll', hidden && !menuOpen);
            }
        }

        function updateOnScroll() {
            rafId = null;
            const mainMax = main ? Math.max(0, main.scrollHeight - main.clientHeight) : 0;
            const winMax = Math.max(0, (document.documentElement.scrollHeight || 0) - window.innerHeight);
            const useMain = mainMax >= winMax && mainMax > 20;
            const rawScrollTop = useMain ? main.scrollTop : (window.scrollY || document.documentElement.scrollTop || 0);
            const maxScroll = useMain ? mainMax : winMax;
            const scrollTop = Math.max(0, Math.min(rawScrollTop, maxScroll));

            screen.classList.toggle('is-scrolled', scrollTop > 4);

            // Auto-hide top bar (verso l'alto) e bottom bar (verso il basso) quando si scorre il contenuto
            const delta = scrollTop - lastScrollTop;
            if (maxScroll <= 20 || scrollTop <= 24) {
                setBarsHidden(false);
            } else if (delta > 8 && scrollTop > 36) {
                setBarsHidden(true);
            } else if (delta < -6) {
                setBarsHidden(false);
            }
            lastScrollTop = scrollTop;

            if (reducedMotion || maxScroll <= 20) {
                screen.style.setProperty('--bg-parallax-y', '0px');
                return;
            }
            const isMobile = window.innerWidth <= 1024;
            const maxShift = isMobile ? 72 : 52;
            const offset = -Math.min(maxShift, scrollTop * 0.24);
            screen.style.setProperty('--bg-parallax-y', offset.toFixed(1) + 'px');
        }

        function scheduleUpdate() {
            if (!rafId) rafId = requestAnimationFrame(updateOnScroll);
        }

        syncTopBarHeight();
        if (main) {
            main.addEventListener('scroll', scheduleUpdate, { passive: true });
            const mo = new MutationObserver(() => {
                syncTopBarHeight();
                if (main.scrollTop <= 24) {
                    setBarsHidden(false);
                    lastScrollTop = main.scrollTop;
                }
                scheduleUpdate();
            });
            mo.observe(main, { childList: true, subtree: true });
        }
        window.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('resize', () => { syncTopBarHeight(); scheduleUpdate(); }, { passive: true });
        updateOnScroll();
    }

    // ------------------------------------------------------------------------
    // Boot
    // ------------------------------------------------------------------------
    window.addEventListener('DOMContentLoaded', () => {
        initChrome();
        initArenaParallax();
        ensureWorldList();

        const qs = new URLSearchParams(window.location.search);
        if (qs.get('join')) {
            navigate('battle/join', {
                room: qs.get('join'),
                p1Id: qs.get('p1') || '6',
                host: qs.get('host') || 'Marco Biondi',
                email: qs.get('email') || ''
            }, true);
        } else {
            navigate('dashboard', { tab: 'battles' }, true);
        }
    });
})();
