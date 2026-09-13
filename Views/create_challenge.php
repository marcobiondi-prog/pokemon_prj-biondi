<?php $title = 'Crea Challenge - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <div class="dex-topbar">
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
            </div>

            <h2>Crea una Nuova Challenge</h2>

            <form method="POST" action="?url=challenges/store" class="form">
                <div class="form-group">
                    <label for="title">Titolo</label>
                    <input type="text" id="title" name="title" required class="form-control" placeholder="Es. Chi è il più veloce?">
                </div>

                <div class="form-group">
                    <label for="description">Descrizione</label>
                    <textarea id="description" name="description" required class="form-control" rows="6" placeholder="Descrivi la tua challenge..."></textarea>
                </div>

                <div class="form-group">
                    <label for="pokemon_challenger">🔴 Scegli il tuo Pokémon</label>
                    <input type="text" id="pokemon_search_challenger" placeholder="Cerca un pokémon..." class="form-control" style="margin-bottom: 8px;">
                    <div id="pokemon_list_challenger" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"></div>
                    <input type="hidden" id="pokemon_challenger" name="pokemon_challenger_id">
                    <div id="pokemon_selected_challenger" style="margin-top: 8px; padding: 8px; background: #ffe0e0; border-radius: 4px; display: none;"></div>
                </div>

                <div class="form-group">
                    <label for="challenged_id">Chi vuoi sfidare?</label>
                    <select id="challenged_id" name="challenged_id" required class="form-control" onchange="updateOpponentInfo()">
                        <option value="">Seleziona un avversario</option>
                        <?php foreach ($opponents as $opponent): ?>
                            <option value="<?php echo (int) $opponent['id']; ?>" data-opponent='<?php echo json_encode($opponent); ?>'>
                                <?php echo htmlspecialchars($opponent['name'] . ' ' . $opponent['cognome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pokemon_challenged">🔵 Pokémon dell'avversario (opzionale)</label>
                    <input type="text" id="pokemon_search_challenged" placeholder="Cerca un pokémon..." class="form-control" style="margin-bottom: 8px;">
                    <div id="pokemon_list_challenged" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px;"></div>
                    <input type="hidden" id="pokemon_challenged" name="pokemon_challenged_id">
                    <div id="pokemon_selected_challenged" style="margin-top: 8px; padding: 8px; background: #e0e8ff; border-radius: 4px; display: none;"></div>
                    <p style="font-size: 12px; color: #666; margin-top: 4px;">💡 Suggerisci un pokémon all'avversario (può modificarlo quando accetta)</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Crea Challenge</button>
                    <a href="/pokemon/lan_challenge-/public/" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        let pokemonCache = [];
        let selectedPokemonChallenger = null;
        let selectedPokemonChallenged = null;

        // Carica lista pokemon
        async function loadPokemonList() {
            try {
                const response = await fetch('/pokemon/lan_challenge-/public/api/pokemon/list');
                const data = await response.json();
                pokemonCache = data.pokemons;
                displayPokemonList('challenger');
            } catch (error) {
                console.error('Errore nel caricamento dei pokemon:', error);
                document.getElementById('pokemon_list_challenger').innerHTML = '<p style="color: red;">Errore nel caricamento dei pokemon</p>';
            }
        }

        // Mostra lista pokemon con ricerca
        function displayPokemonList(type) {
            const searchId = `pokemon_search_${type}`;
            const listId = `pokemon_list_${type}`;

            const searchText = document.getElementById(searchId).value.toLowerCase();
            const container = document.getElementById(listId);

            const filtered = pokemonCache.filter(p => p.name.toLowerCase().includes(searchText));

            container.innerHTML = filtered.map(pokemon => `
                <div style="padding: 8px; cursor: pointer; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 8px;" onclick="selectPokemon(${pokemon.id}, '${pokemon.name}', '${pokemon.image}', '${type}')">
                    <img src="${pokemon.image}" alt="${pokemon.name}" style="width: 40px; height: 40px;">
                    <span>${pokemon.name}</span>
                </div>
            `).join('');
        }

        // Seleziona pokemon
        function selectPokemon(id, name, image, type) {
            if (type === 'challenger') {
                selectedPokemonChallenger = { id, name, image };
                document.getElementById('pokemon_challenger').value = id;

                const selectedDiv = document.getElementById('pokemon_selected_challenger');
                selectedDiv.innerHTML = `
                    <strong>✓ Selezionato:</strong> <br>
                    <img src="${image}" alt="${name}" style="width: 60px; height: 60px; margin: 8px 0;">
                    <p><strong>${name}</strong></p>
                `;
                selectedDiv.style.display = 'block';
                document.getElementById('pokemon_list_challenger').style.display = 'none';
            } else {
                selectedPokemonChallenged = { id, name, image };
                document.getElementById('pokemon_challenged').value = id;

                const selectedDiv = document.getElementById('pokemon_selected_challenged');
                selectedDiv.innerHTML = `
                    <strong>✓ Suggerito:</strong> <br>
                    <img src="${image}" alt="${name}" style="width: 60px; height: 60px; margin: 8px 0;">
                    <p><strong>${name}</strong></p>
                `;
                selectedDiv.style.display = 'block';
                document.getElementById('pokemon_list_challenged').style.display = 'none';
            }
        }

        // Event listener per la ricerca challenger
        document.getElementById('pokemon_search_challenger').addEventListener('input', function() {
            displayPokemonList('challenger');
        });
        document.getElementById('pokemon_search_challenger').addEventListener('focus', function() {
            document.getElementById('pokemon_list_challenger').style.display = selectedPokemonChallenger ? 'none' : 'block';
        });

        // Event listener per la ricerca challenged
        document.getElementById('pokemon_search_challenged').addEventListener('input', function() {
            displayPokemonList('challenged');
        });
        document.getElementById('pokemon_search_challenged').addEventListener('focus', function() {
            document.getElementById('pokemon_list_challenged').style.display = selectedPokemonChallenged ? 'none' : 'block';
        });

        function updateOpponentInfo() {
            // Funzione per aggiornare le info dell'avversario
            // Attualmente non fa nulla, ma può essere estesa
        }

        // Carica pokemon al caricamento della pagina
        window.addEventListener('load', loadPokemonList);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
