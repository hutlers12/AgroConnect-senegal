<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Controllers\SpaceController;
use App\Core\{Auth, Response, Session};

abstract class BuyerController extends SpaceController
{
    protected function userId(): int
    {
        return (int) Auth::id();
    }

    /** Région choisie dans la barre du haut ('' = tout le Sénégal). */
    protected function region(): string
    {
        return (string) Session::get('region', '');
    }

    /** Revient à la page d'où vient le formulaire, seulement dans l'espace acheteur. */
    protected function back(string $default): Response
    {
        $to = $this->request->postString('retour');
        return $this->redirect(preg_match('#^/acheteur(?:[/?][^\r\n\\\\]*)?$#', $to) === 1 ? $to : $default);
    }
}
