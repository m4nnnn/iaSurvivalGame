<?php

namespace App;

use PDO;

class GameManager
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function startNewGame(): int
    {
        $sql = "INSERT INTO games (current_day, health, energy, food, materials, shelter, status) 
                VALUES (1, 100, 100, 3, 0, 100, 'in_progress')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        $gameId = (int)$this->db->lastInsertId();
        $this->addLog($gameId, 1, 'game_start', "Jour 1 : L'IA a pris le contrôle. La survie commence.");

        return $gameId;
    }

    public function getGame(int $gameId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM games WHERE id_game = ?");
        $stmt->execute([$gameId]);
        $game = $stmt->fetch(PDO::FETCH_ASSOC);

        return $game ?: null;
    }

    public function getLogs(int $gameId, int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM game_logs WHERE id_game = ? ORDER BY id_log DESC LIMIT ?"
        );
        $stmt->bindValue(1, $gameId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function processAction(int $gameId, string $action): void
    {
        $game = $this->getGame($gameId);
        if (!$game || $game['status'] !== 'in_progress') {
            return;
        }

        $health = (int)$game['health'];
        $energy = (int)$game['energy'];
        $food = (int)$game['food'];
        $materials = (int)$game['materials'];
        $shelter = (int)$game['shelter'];
        $day = (int)$game['current_day'];
        $status = 'in_progress';
        $message = '';

        switch ($action) {
            case 'search_food':
                if ($energy < 20) {
                    $message = "Énergie insuffisante pour explorer (20 requis). Vous devez vous reposer.";
                } else {
                    $energy = max(0, $energy - 20);
                    $gain = rand(1, 3);
                    $food += $gain;

                    if (rand(1, 4) === 1) {
                        $damage = 15;
                        $health = max(0, $health - $damage);
                        $message = "Attaque de patrouille robotique (-{$damage} PV) ! Vous ramenez tout de même {$gain} ration(s).";
                    } else {
                        $message = "Exploration réussie : vous rapportez {$gain} ration(s) de nourriture.";
                    }
                }
                break;

            case 'gather_materials':
                if ($energy < 20) {
                    $message = "Énergie insuffisante pour découper des métaux (20 requis). Reposez-vous.";
                } else {
                    $energy = max(0, $energy - 20);
                    $gain = rand(1, 2);
                    $materials += $gain;
                    $message = "Fouille de carcasses industrielles : +{$gain} unité(s) de matériaux.";
                }
                break;

            case 'repair_shelter':
                if ($energy < 15) {
                    $message = "Épuisement trop prononcé pour bricoler l'abri (15 énergie requise).";
                } elseif ($materials < 2) {
                    $message = "Ressources insuffisantes : il vous faut au moins 2 matériaux pour barricader.";
                } else {
                    $energy = max(0, $energy - 15);
                    $materials -= 2;
                    $shelter = min(100, $shelter + 30);
                    $message = "Structures consolidées et signaux brouillés (+30% Abri).";
                }
                break;

            case 'rest':
                $day += 1;
                $energy = 100;

                //hunger
                if ($food >= 1) {
                    $food -= 1;
                    $message = "Nuit passée. Vous avez consommé 1 ration. Énergie totalement restaurée.";
                } else {
                    $health = max(0, $health - 20);
                    $message = "Nuit sans ration : les effets de la famine se font sentir (-20 PV).";
                }

                // shelter 
                $shelter = max(0, $shelter - 15);
                if ($shelter === 0) {
                    $health = max(0, $health - 15);
                    $message .= " L'abri est éventré : radiations et drones vous infligent -15 PV supplémentaires.";
                }
                break;

            default:
                $message = "Ordre non valide.";
                break;
        }

        // update game state
        if ($health <= 0) {
            $health = 0;
            $status = 'defeat';
            $message .= " Vos signes vitaux se sont éteints. Les machines ont gagné.";
        } elseif ($day > 30) {
            $status = 'victory';
            $message = "30 jours écoulés ! Le convoi de la résistance vous évacue de la zone rouge. Victoire !";
        }

        $updateSql = "UPDATE games 
                        SET current_day = ?, health = ?, energy = ?, food = ?, materials = ?, shelter = ?, status = ? 
                        WHERE id_game = ?";
        $stmt = $this->db->prepare($updateSql);
        $stmt->execute([$day, $health, $energy, $food, $materials, $shelter, $status, $gameId]);

        $this->addLog($gameId, $day, $action, $message);
    }

    private function addLog(int $gameId, int $day, string $actionType, string $message): void
    {
        $sql = "INSERT INTO game_logs (id_game, day_number, action_type, message) 
                VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$gameId, $day, $actionType, $message]);
    }
}