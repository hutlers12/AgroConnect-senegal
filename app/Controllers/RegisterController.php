<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Config, Flash, PasswordPolicy, Response, Validator};
use App\Services\{PhoneAlreadyUsedException, RegistrationService};

final class RegisterController extends Controller
{
    private const KEEP = ['nom', 'telephone', 'region', 'commune', 'village', 'cultures'];

    public function choice(): Response
    {
        return $this->view('auth/register_choice', ['title' => 'Créer un compte']);
    }

    public function showBuyer(): Response
    {
        return $this->view('auth/register_buyer', ['title' => 'Compte acheteur']);
    }

    public function showProducer(): Response
    {
        return $this->view('auth/register_producer', [
            'title' => 'Compte producteur',
            'regions' => Config::get('agro.regions', []),
        ]);
    }

    public function storeBuyer(): Response
    {
        if ($this->isBot()) {
            return $this->redirect('/');
        }
        [$data, $errors] = $this->validate(self::accountRules());
        if ($errors) {
            return $this->back('/inscription/acheteur', $errors);
        }

        try {
            $user = (new RegistrationService())->registerBuyer($data['nom'], $data['telephone'], $data['mot_de_passe']);
        } catch (PhoneAlreadyUsedException) {
            return $this->back('/inscription/acheteur', ['telephone' => self::PHONE_TAKEN]);
        }

        Auth::login($user);
        Flash::add('success', 'Bienvenue sur AgroConnect, ' . $user['nom'] . ' !');
        return $this->redirect(Auth::homePath());
    }

    public function storeProducer(): Response
    {
        if ($this->isBot()) {
            return $this->redirect('/');
        }
        $regions = (array) Config::get('agro.regions', []);
        [$data, $errors] = $this->validate(self::accountRules() + [
            'region'     => 'required|in:' . implode(',', $regions),
            'commune'  => 'required|min:2|max:80',
            'village'  => 'max:80',
            'cultures' => 'required|min:2|max:255',
        ]);
        if ($errors) {
            return $this->back('/inscription/producteur', $errors);
        }

        try {
            $user = (new RegistrationService())->registerProducer(
                $data['nom'], $data['telephone'], $data['mot_de_passe'],
                $data['region'], $data['commune'], $data['village'], $data['cultures']
            );
        } catch (PhoneAlreadyUsedException) {
            return $this->back('/inscription/producteur', ['telephone' => self::PHONE_TAKEN]);
        }

        Auth::login($user);
        Flash::add('success', 'Votre compte est créé, ' . $user['nom'] . ' !');
        Flash::add('info', "L'administrateur doit valider votre inscription avant que vous puissiez publier vos récoltes.");
        return $this->redirect(Auth::homePath());
    }

    private const PHONE_TAKEN = 'Ce numéro est déjà utilisé. Connectez-vous ou utilisez un autre numéro.';

    /** Règles communes aux deux types de compte. */
    private static function accountRules(): array
    {
        return [
            'nom'                       => 'required|min:2|max:120',
            'telephone'                 => 'required|phone',
            'mot_de_passe'              => 'required|raw|min:8|maxbytes:72',
            'mot_de_passe_confirmation' => 'required|raw|same:mot_de_passe',
        ];
    }

    private const LABELS = [
        'nom'                       => 'Le nom',
        'telephone'                 => 'Le téléphone',
        'mot_de_passe'              => 'Le mot de passe',
        'mot_de_passe_confirmation' => 'La confirmation',
        'region'                      => 'La région',
        'commune'                   => 'La commune',
        'village'                   => 'Le village',
        'cultures'                  => 'Les cultures',
    ];

    /** @return array{0: array<string,mixed>, 1: array<string,string>} données nettoyées + erreurs */
    private function validate(array $rules): array
    {
        $v = Validator::make($this->request->post(), $rules, self::LABELS);
        $errors = $v->errors();
        $data = $v->validated();

        if (isset($data['nom'])) {
            $data['nom'] = trim(preg_replace('/\s+/u', ' ', $data['nom']) ?? $data['nom']);
        }
        if (isset($data['telephone'], $data['mot_de_passe']) && !isset($errors['mot_de_passe'])) {
            $msg = PasswordPolicy::check($data['mot_de_passe'], $data['telephone']);
            if ($msg !== null) {
                $errors['mot_de_passe'] = $msg;
            }
        }
        return [$data, $errors];
    }

    private function back(string $to, array $errors): Response
    {
        $input = [];
        foreach (self::KEEP as $key) {
            $input[$key] = $this->request->postString($key);
        }
        Flash::withInput($input);
        Flash::withErrors($errors);
        return $this->redirect($to);
    }

    /** Champ piège invisible : un humain ne le remplit jamais. */
    private function isBot(): bool
    {
        return $this->request->postString('site_web') !== '';
    }
}
