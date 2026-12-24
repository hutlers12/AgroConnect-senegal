<?php
declare(strict_types=1);

return [
    // Régions proposées à l'inscription d'un producteur et dans le sélecteur de région.
    'regions' => array_keys((require __DIR__ . '/carte.php')['regions']),
];
