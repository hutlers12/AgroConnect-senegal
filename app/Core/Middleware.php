<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Producer;

/**
 * Middlewares déclarés dans routes.php :
 *   guest              réservé aux visiteurs non connectés
 *   auth               connecté et compte actif
 *   role:a,b           connecté avec l'un des rôles (403 sinon)
 *   producteur_valide  producteur dont le compte a été validé par l'admin (à placer après role:producteur)
 *   nocsrf             désactive la vérification CSRF (callbacks des opérateurs de paiement)
 */
final class Middleware
{
    /** @param list<string> $list */
    public static function run(array $list, Request $request): ?Response
    {
        foreach ($list as $spec) {
            [$name, $arg] = array_pad(explode(':', $spec, 2), 2, null);

            switch ($name) {
                case 'guest':
                    if (Auth::check()) {
                        return Response::redirect(Auth::homePath());
                    }
                    break;

                case 'auth':
                case 'role':
                    if (!Auth::check() || !Auth::refresh()) {
                        if ($request->method() === 'GET') {
                            Session::set('_intended', $request->path());
                        }
                        Flash::add('warning', 'Veuillez vous connecter pour continuer.');
                        return Response::redirect('/connexion');
                    }
                    if ($name === 'role' && !Auth::hasRole(...explode(',', (string) $arg))) {
                        throw new HttpException(403);
                    }
                    break;

                case 'producteur_valide':
                    $producer = Producer::findByUserId((int) Auth::id());
                    if ($producer === null || $producer['statut_validation'] !== 'valide') {
                        Flash::add('warning', "Votre compte producteur doit d'abord être validé par l'administrateur.");
                        return Response::redirect('/producteur');
                    }
                    break;
            }
        }
        return null;
    }
}
