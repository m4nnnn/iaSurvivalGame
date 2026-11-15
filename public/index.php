<?php

session_start();
require_once __DIR__ . '/../vendor/autoload.php';

use App\GameManager;
use Twig\Loader\FilesystemLoader;
use Twig\Environment;

$loader = new FilesystemLoader(__DIR__ . '/../templates');
$twig = new Environment($loader, [
    'cache' => false, 
    'debug' => true,
]);

// instantiation of the game manager
$gameManager = new GameManager();

// post request gestion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;

    if ($action === 'start_game') {

        $gameId = $gameManager->startNewGame();
        $_SESSION['game_id'] = $gameId;

        // avoid reload on f5
        header('Location: index.php');
        exit;
    }

    if (isset($_SESSION['game_id']) && $action) {
        // game action
        $gameManager->processAction((int)$_SESSION['game_id'], $action);

        header('Location: index.php');
        exit;
    }
}

// gestion (GET)
$game = null;
$logs = [];

if (isset($_SESSION['game_id'])) {
    $game = $gameManager->getGame((int)$_SESSION['game_id']);
    

    if ($game) {
        $logs = $gameManager->getLogs((int)$_SESSION['game_id'], 6);
    } else {

        unset($_SESSION['game_id']);
    }
}

// twig view render
echo $twig->render('game.html.twig', [
    'game' => $game,
    'logs' => $logs
]);