-- Challenge App - Database Setup
-- Esegui questo file in phpMyAdmin oppure via CLI: mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS challenge_app_mvc DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE challenge_app_mvc;

DROP TABLE IF EXISTS battles;
DROP TABLE IF EXISTS challenges;
DROP TABLE IF EXISTS pokemons;
DROP TABLE IF EXISTS users;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    cognome VARCHAR(255) DEFAULT '',
    telefono VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pokemons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL UNIQUE,
    tipo_primario VARCHAR(50) NOT NULL,
    tipo_secondario VARCHAR(50),
    hp INT NOT NULL,
    attacco INT NOT NULL,
    difesa INT NOT NULL,
    sp_attacco INT NOT NULL,
    sp_difesa INT NOT NULL,
    velocita INT NOT NULL,
    descrizionr TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS challenges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    challenger_id INT NOT NULL,
    challenged_id INT NOT NULL,
    pokemon_challenger_id INT,
    pokemon_challenged_id INT,
    progress_challenger INT DEFAULT 0,
    progress_challenged INT DEFAULT 0,
    status ENUM('pending', 'accepted', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (challenger_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (challenged_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pokemon_challenger_id) REFERENCES pokemons(id) ON DELETE SET NULL,
    FOREIGN KEY (pokemon_challenged_id) REFERENCES pokemons(id) ON DELETE SET NULL,
    INDEX idx_challenger (challenger_id),
    INDEX idx_challenged (challenged_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Dati di seed (allineati ai file users.json / challenges.json esistenti)
-- Password in chiaro corrispondenti agli hash: 123456 / test123 / lagunaloire / lagunaloire
INSERT INTO users (id, email, password, name, cognome, telefono) VALUES
    (1, 'user@example.com', '$2y$10$DSjaA6LAWfDYKHK6cjPtWej3bkibxpBuaoMkTFG7Yr/3yErywFVSa', 'Mario', 'Rossi', ''),
    (2, 'test@test.com', '$2y$10$wXpO6VnqAvmb51nL/8rEt.WbGHEL421IVrPl7RE.cYenG.KwInHeC', 'Test', 'User', ''),
    (3, 'marco_biondi@studenti.itsdemos.it', '$2y$10$2KLpCEOrGVnYI7FXfYKrluwaxU3Y9p.q6sWWYer0y2mphVXhFfaT6', 'Marco', 'Biondi', ''),
    (4, 'mabiondi82@gmail.com', '$2y$10$ptaonsr7mTMX9WfJxSmKVOmM2k4tZ78OBuyYYnjmAwAS2.me0ENXW', 'Marco', 'Biondi', '')
ON DUPLICATE KEY UPDATE email = email;

-- Pokémon di seed (primissimi 10)
INSERT INTO pokemons (nome, tipo_primario, tipo_secondario, hp, attacco, difesa, sp_attacco, sp_difesa, velocita, descrizionr) VALUES
    ('Bulbsaur', 'Erba', 'Veleno', 45, 49, 49, 65, 65, 45, 'Pokémon seme. Ha un bulbo sulla schiena.'),
    ('Ivysaur', 'Erba', 'Veleno', 60, 62, 63, 80, 80, 60, 'Pokémon germoglio. Il bulbo è cresciuto.'),
    ('Venusaur', 'Erba', 'Veleno', 80, 82, 83, 100, 100, 80, 'Pokémon fiore. Ha un fiore sbocciato sulla schiena.'),
    ('Charmander', 'Fuoco', NULL, 39, 52, 43, 60, 50, 65, 'Pokémon lucertola. Ha una fiamma sulla coda.'),
    ('Charmeleon', 'Fuoco', NULL, 58, 64, 58, 80, 65, 80, 'Pokémon fuoco. Più grande e più potente.'),
    ('Charizard', 'Fuoco', 'Volante', 78, 84, 78, 109, 85, 100, 'Pokémon fuoco. Può volare e sputare fuoco.'),
    ('Squirtle', 'Acqua', NULL, 44, 48, 65, 50, 64, 43, 'Pokémon tartaruga. Ha un guscio sulla schiena.'),
    ('Wartortle', 'Acqua', NULL, 59, 63, 80, 65, 80, 58, 'Pokémon tartaruga. Più grande e più forte.'),
    ('Blastoise', 'Acqua', NULL, 79, 83, 100, 85, 105, 78, 'Pokémon tartaruga. Ha cannoni d''acqua sul guscio.'),
    ('Caterpie', 'Insetto', NULL, 45, 52, 43, 60, 50, 65, 'Pokémon bruco. Si muove lentamente.')
ON DUPLICATE KEY UPDATE nome = nome;

INSERT INTO challenges (id, title, description, challenger_id, challenged_id, pokemon_challenger_id, pokemon_challenged_id, progress_challenger, progress_challenged, status, created_at) VALUES
    (1, 'Challenge di Esempio', 'Questa è una challenge di esempio per mostrarti come funziona l''applicazione.', 1, 4, 1, 7, 50, 30, 'accepted', '2026-09-06 00:00:00'),
    (2, 'Un''altra Challenge', 'Ecco un''altra challenge di esempio per mostrarti l''interfaccia.', 4, 2, 4, 3, 75, 45, 'accepted', '2026-09-05 00:00:00')
ON DUPLICATE KEY UPDATE title = title;


-- Battles table (CPU & Server Admin/Guest Multiplayer)
CREATE TABLE IF NOT EXISTS battles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    challenger_id INT NOT NULL,
    challenged_id INT NOT NULL DEFAULT 0,
    pokemon_challenger_id INT,
    pokemon_challenged_id INT,
    turn INT DEFAULT 1,
    status ENUM('pending','waiting','ongoing','completed') DEFAULT 'ongoing',
    mode VARCHAR(20) NOT NULL DEFAULT 'cpu',
    difficulty VARCHAR(20) NOT NULL DEFAULT 'normal',
    admin_user_id INT NOT NULL DEFAULT 0,
    admin_email VARCHAR(255) DEFAULT '',
    admin_name VARCHAR(120) DEFAULT '',
    guest_user_id INT NULL DEFAULT NULL,
    guest_email VARCHAR(255) DEFAULT '',
    guest_name VARCHAR(120) DEFAULT '',
    invite_token VARCHAR(64) DEFAULT NULL,
    state_json LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_challenger (challenger_id),
    INDEX idx_challenged (challenged_id),
    INDEX idx_status (status),
    INDEX idx_invite_token (invite_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Internal In-App Email Client table (Admin -> Guest Battle Invites & PokéMail)
CREATE TABLE IF NOT EXISTS internal_emails (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_user_id INT NULL,
    sender_name VARCHAR(120) NOT NULL DEFAULT '',
    sender_email VARCHAR(255) NOT NULL DEFAULT '',
    recipient_user_id INT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    type ENUM('battle_invite','system','general') NOT NULL DEFAULT 'battle_invite',
    battle_id INT NULL,
    invite_token VARCHAR(64) NULL,
    invite_status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    deleted_by_sender TINYINT(1) NOT NULL DEFAULT 0,
    deleted_by_recipient TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_recipient_email (recipient_email),
    INDEX idx_sender_email (sender_email),
    INDEX idx_battle_id (battle_id),
    INDEX idx_invite_token (invite_token),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;
