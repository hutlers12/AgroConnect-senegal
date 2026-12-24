<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{Auth, Flash, PasswordPolicy, Response, Validator};
use App\Models\{DeliveryZone, Notification, User};
use App\Services\{ProductException, ProductPhotoService};

final class AccountController extends BuyerController
{
    public function notifications(): Response
    {
        $list = Notification::latestFor($this->userId(), 50);
        Notification::markAllRead($this->userId());
        return $this->view('buyer/notifications', ['title' => 'Notifications', 'notifications' => $list]);
    }

    public function profile(): Response
    {
        return $this->view('buyer/profile', ['title' => 'Mon profil', 'user' => Auth::user()]);
    }

    public function saveProfile(): Response
    {
        $v = Validator::make($this->request->post(), ['nom' => 'required|min:2|max:120'], ['nom' => 'Le nom']);
        if ($v->fails()) {
            Flash::withInput(['nom' => $this->request->postString('nom')]);
            Flash::withErrors($v->errors());
        } else {
            $photos = new ProductPhotoService();
            $old = User::find($this->userId())['photo'];
            try {
                $photo = $photos->store($this->request->file('photo'), 'profils');
                User::updateProfile($this->userId(), $v->validated()['nom'], $photo ?? $old);
                if ($photo !== null) {
                    $photos->delete($old);
                }
                Flash::add('success', 'Votre profil est à jour.');
            } catch (ProductException $e) {
                Flash::withInput(['nom' => $this->request->postString('nom')]);
                Flash::withErrors(['photo' => $e->getMessage()]);
            }
        }
        return $this->redirect('/acheteur/profil');
    }

    public function settings(): Response
    {
        return $this->view('buyer/settings', ['title' => 'Paramètres']);
    }

    public function savePassword(): Response
    {
        $v = Validator::make($this->request->post(), [
            'mot_de_passe_actuel'       => 'required|raw',
            'mot_de_passe'              => 'required|raw|min:8|maxbytes:72',
            'mot_de_passe_confirmation' => 'required|raw|same:mot_de_passe',
        ], [
            'mot_de_passe_actuel'       => 'Le mot de passe actuel',
            'mot_de_passe'              => 'Le nouveau mot de passe',
            'mot_de_passe_confirmation' => 'La confirmation',
        ]);
        $errors = $v->errors();
        $data = $v->validated();
        $user = User::find($this->userId());
        if (isset($data['mot_de_passe_actuel']) && !password_verify($data['mot_de_passe_actuel'], $user['mot_de_passe_hash'])) {
            $errors['mot_de_passe_actuel'] = 'Ce mot de passe est incorrect.';
        }
        if (isset($data['mot_de_passe']) && !isset($errors['mot_de_passe'])) {
            $weak = PasswordPolicy::check($data['mot_de_passe'], $user['telephone']);
            if ($weak !== null) {
                $errors['mot_de_passe'] = $weak;
            }
        }
        if ($errors) {
            Flash::withErrors($errors);
        } else {
            User::updatePasswordHash($this->userId(), password_hash($data['mot_de_passe'], PASSWORD_DEFAULT));
            Flash::add('success', 'Votre mot de passe est changé.');
        }
        return $this->redirect('/acheteur/parametres');
    }

    public function help(): Response
    {
        return $this->view('buyer/help', ['title' => 'Aide et support', 'zones' => DeliveryZone::active()]);
    }
}
