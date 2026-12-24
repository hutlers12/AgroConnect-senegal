<?php
declare(strict_types=1);

/**
 * Applique, dans l'ordre, les fichiers de database/migrations pas encore exécutés.
 *   php bin/migrate.php
 * La table `migrations` retient ce qui est déjà fait : relancer la commande est sans danger.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/vendor/autoload.php';

use App\Core\{Config, Database};

Dotenv\Dotenv::createImmutable(ROOT_PATH)->safeLoad();
Config::load(ROOT_PATH . '/app/Config');

try {
    Database::execute('CREATE TABLE IF NOT EXISTS migrations (
        nom VARCHAR(120) NOT NULL PRIMARY KEY,
        applique_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $done = array_column(Database::fetchAll('SELECT nom FROM migrations'), 'nom');

    $count = 0;
    foreach (glob(ROOT_PATH . '/database/migrations/*.sql') ?: [] as $file) {
        $name = basename($file);
        if (in_array($name, $done, true)) {
            continue;
        }
        // Une instruction se termine par « ; » en fin de ligne.
        foreach (preg_split('/;\s*$/m', (string) file_get_contents($file)) ?: [] as $sql) {
            if (trim((string) preg_replace('/^\s*--.*$/m', '', $sql)) !== '') {
                Database::pdo()->exec($sql);
            }
        }
        Database::execute('INSERT INTO migrations (nom) VALUES (:n)', ['n' => $name]);
        echo "Appliquée : $name\n";
        $count++;
    }
    echo $count === 0 ? "Base déjà à jour.\n" : "Terminé.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Échec : ' . $e->getMessage() . "\n");
    exit(1);
}
