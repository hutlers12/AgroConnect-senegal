<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Response, Session, Validator};
use App\Models\User;
use App\Services\LoginThrottle;

final class AuthController extends Controller
{
    /** Hash factice : on vérifie toujours un mot de passe, même si le numéro est inconnu (temps constant). */
    private const DUMMY_HASH = '$2y$10$VaxEKCL0IoLssZ4zl2F9DOSOos6yad/s2YQCFrwN4agMYc.jAlh7a';

    public function showLogin(): Response
    {
        return $this->view('auth/login', ['title' => 'Connexion']);
    }

    public function login(): Response
    {
        $v = Validator::make($this->request->post(), [
            'telephone'    => 'required|phone',
            'mot_de_passe' => 'required|raw',
        ], [
            'telephone'    => 'Le téléphone',
            'mot_de_passe' => 'Le mot de passe',
        ]);

        $typedPhone = $this->request->postString('telephone');

        if ($v->fails()) {
            Flash::withInput(['telephone' => $typedPhone]);
            Flash::withErrors($v->errors());
            return $this->redirect('/connexion');
        }

        $data = $v->validated();
        $phone = $data['telephone'];
        $ip = $this->request->ip();
        $throttle = new LoginThrottle();

        if ($throttle->isBlocked($phone, $ip)) {
            Flash::add('danger', 'Trop de tentatives. Réessayez dans 15 minutes.');
            Flash::withInput(['telephone' => $typedPhone]);
            return $this->redirect('/connexion');
        }

        $user = User::findByPhone($phone);
        $passwordOk = password_verify($data['mot_de_passe'], $user['mot_de_passe_hash'] ?? self::DUMMY_HASH);

        if ($user === null || !$passwordOk) {
            $throttle->hit($phone, $ip);
            Flash::add('danger', 'Téléphone ou mot de passe incorrect.');
            Flash::withInput(['telephone' => $typedPhone]);
            return $this->redirect('/connexion');
        }

        if ($user['statut'] !== 'actif') {
            Flash::add('danger', "Votre compte est suspendu. Contactez l'administrateur.");
            return $this->redirect('/connexion');
        }

        $throttle->clear($phone, $ip);
        if (password_needs_rehash($user['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            User::updatePasswordHash((int) $user['id'], password_hash($data['mot_de_passe'], PASSWORD_DEFAULT));
        }

        Auth::login($user);

        $intended = Session::pull('_intended');
        $safe = is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//');
        return $this->redirect($safe ? $intended : Auth::homePath());
    }

    public function logout(): Response
    {
        Auth::logout();
        Flash::add('success', 'Vous êtes déconnecté. À bientôt !');
        return $this->redirect('/');
    }
}
