DROP TABLE IF EXISTS `game_logs`;
DROP TABLE IF EXISTS `games`;

CREATE TABLE `games` (
    `id_game` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `current_day` INT NOT NULL DEFAULT 1,
    `health` INT NOT NULL DEFAULT 100,
    `energy` INT NOT NULL DEFAULT 100,
    `food` INT NOT NULL DEFAULT 3,
    `materials` INT NOT NULL DEFAULT 0,
    `shelter` INT NOT NULL DEFAULT 100,
    `status` ENUM('in_progress', 'victory', 'defeat') NOT NULL DEFAULT 'in_progress',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_game`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `game_logs` (
    `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_game` INT UNSIGNED NOT NULL,
    `day_number` INT NOT NULL,
    `action_type` VARCHAR(50) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_log`),
    KEY `fk_game_logs_games_idx` (`id_game`),
    CONSTRAINT `fk_game_logs_games` FOREIGN KEY (`id_game`) REFERENCES `games` (`id_game`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;