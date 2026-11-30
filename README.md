# Pokémon Challenge App

Applicazione web in PHP (architettura MVC custom, senza framework) che permette agli utenti di registrarsi, sfidarsi in challenge e scegliere i propri Pokémon per le battaglie. Include anche un set di API REST.

## Struttura del progetto

```
pokemon_prj-biondi/
├── api/                    # Controller delle API REST
│   ├── AuthApiController.php
│   ├── ChallengeApiController.php
│   └── PokemonApiController.php
├── app/                    # Logica applicativa
│   ├── Models/Battle.php
│   ├── PokemonService.php
│   └── functions.php       # Funzioni helper
├── config/database.php     # Configurazione database
├── Controllers/            # Controller web
│   ├── AuthController.php
│   ├── AuthHelpers.php
│   ├── ChallengeController.php
│   ├── DashboardController.php
│   ├── ForgotPasswordController.php
│   └── UserController.php
├── core/                   # Core MVC
│   ├── Database.php        # Connessione PDO (singleton)
│   └── Router.php          # Router
├── Models/                 # Model (User, Challenge)
├── Views/                  # Template PHP (layouts, login, dashboard, ...)
├── public/                 # Document root
│   ├── index.php           # Front controller
│   ├── .htaccess
│   └── assets/             # CSS, JS, immagini
├── tests/                  # Test di battaglia
├── database.sql            # Schema e dati di seed
├── users.json
├── challenges.json
└── composer.json
```

## Requisiti

- PHP 8.0 o superiore
- MySQL / MariaDB
- Composer
- Apache con `mod_rewrite` (oppure il server integrato di PHP)

## Installazione

1. **Installa le dipendenze**

   ```bash
   composer install
   ```

2. **Crea il database**

   Importa `database.sql` da phpMyAdmin oppure da terminale:

   ```bash
   mysql -u root < database.sql
   ```

   Lo script crea il database `challenge_app_mvc` con le tabelle `users`, `pokemons` e `challenges`, più alcuni dati di esempio.

   > Attenzione: lo script esegue `DROP TABLE` sulle tabelle esistenti.

3. **Configura la connessione**

   [config/database.php](config/database.php) legge i valori dalle variabili d'ambiente, con questi default:

   | Variabile  | Default             |
   |------------|---------------------|
   | `DB_HOST`  | `localhost`         |
   | `DB_NAME`  | `challenge_app_mvc` |
   | `DB_USER`  | `root`              |
   | `DB_PASS`  | *(vuota)*           |

4. **Avvia l'applicazione**

   Con il server integrato di PHP:

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

   Poi apri <http://127.0.0.1:8000/?url=login>.

   Con Apache, imposta `DocumentRoot` su `public/` e abilita `AllowOverride All`.

## Routing

Il front controller [public/index.php](public/index.php) legge la rotta dal parametro `url` (esempio: `?url=login`).

### Pagine web

| Metodo   | Rotta                                         | Descrizione                       |
|----------|-----------------------------------------------|-----------------------------------|
| GET/POST | `login`                                       | Login                             |
| GET/POST | `register`                                    | Registrazione                     |
| GET      | `logout`                                      | Logout                            |
| GET      | `auth/google`, `auth/github`                  | Login social                      |
| GET/POST | `forgot-password`                             | Recupero password                 |
| GET      | `dashboard` (o vuota)                         | Dashboard                         |
| GET/POST | `user/profile`                                | Profilo utente                    |
| GET/POST | `user/change-password`                        | Cambio password                   |
| GET      | `challenges/create`                           | Form nuova challenge              |
| POST     | `challenges/store`                            | Crea challenge                    |
| GET      | `challenges/show`                             | Dettaglio challenge               |
| POST     | `challenges/accept`                           | Accetta challenge                 |
| POST     | `challenges/pokemon`                          | Seleziona il Pokémon              |
| POST     | `challenges/delete`                           | Elimina challenge                 |

### API REST

| Metodo | Rotta                    | Descrizione                |
|--------|--------------------------|----------------------------|
| POST   | `api/auth/login`         | Login                      |
| POST   | `api/auth/register`      | Registrazione              |
| POST   | `api/auth/logout`        | Logout                     |
| GET    | `api/auth/me`            | Utente corrente            |
| GET    | `api/challenges`         | Elenco challenge           |
| GET    | `api/challenges/show`    | Dettaglio challenge        |
| POST   | `api/challenges/store`   | Crea challenge             |
| POST   | `api/challenges/accept`  | Accetta challenge          |
| POST   | `api/challenges/delete`  | Elimina challenge          |
| GET    | `api/pokemon/list`       | Elenco Pokémon             |
| GET    | `api/pokemon/detail`     | Dettaglio Pokémon          |

### Aggiungere una rotta

In `public/index.php`:

```php
$router->add('GET', 'percorso', 'NomeController@metodo');
```

## Sicurezza

- Le password sono salvate con `password_hash()`.
- Le query usano prepared statement PDO.
- L'output HTML va escapato con `htmlspecialchars()`.
- Valida sempre l'input dell'utente.
- Non committare credenziali: usa le variabili d'ambiente (`.env` è già nel `.gitignore`).

## Autore

Marco Biondi
