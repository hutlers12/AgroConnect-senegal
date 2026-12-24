<?php
declare(strict_types=1);

// Point d'entrée unique : seul le dossier public/ est exposé par le serveur web.
define('ROOT_PATH', dirname(__DIR__));

require ROOT_PATH . '/vendor/autoload.php';

(new App\Core\App(ROOT_PATH))->run();
