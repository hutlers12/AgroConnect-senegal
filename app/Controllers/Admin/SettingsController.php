<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Auth, Flash, Logger, Response, Validator};
use App\Models\Setting;

final class SettingsController extends SpaceController
{
    /** clé => [étiquette, minimum, maximum, unité, aide, valeur par défaut] */
    private const FIELDS = [
        'taux_commission'     => ['Commission', 0, 30, '%', 'Prise sur les produits, jamais sur la livraison. Les commandes déjà passées gardent leur taux.', 8],
        'reservation_minutes' => ['Temps pour payer', 5, 60, 'minutes', "Le stock est réservé pendant ce temps, puis il redevient disponible.", 15],
        'livraison_jours_max' => ['Jours de livraison proposés', 1, 14, 'jours', "Nombre de jours au choix de l'acheteur, à partir de demain.", 3],
    ];

    public function index(): Response
    {
        $values = [];
        foreach (self::FIELDS as $key => $f) {
            $values[$key] = $key === 'taux_commission' ? (Setting::commissionRate() ?? $f[5]) : Setting::int($key, $f[5]);
        }
        return $this->view('admin/settings', ['title' => 'Réglages', 'fields' => self::FIELDS, 'values' => $values]);
    }

    public function save(): Response
    {
        $rules = $labels = [];
        foreach (self::FIELDS as $key => [$label, $min, $max]) {
            $rules[$key] = "required|int|between:$min,$max";
            $labels[$key] = '« ' . $label . ' »';
        }
        $v = Validator::make($this->request->post(), $rules, $labels);
        if ($v->fails()) {
            Flash::withErrors($v->errors());
            Flash::withInput(array_map(fn (string $k): string => $this->request->postString($k), array_combine(array_keys($rules), array_keys($rules))));
        } else {
            foreach ($v->validated() as $key => $value) {
                Setting::set($key, (string) $value);
            }
            Logger::info('reglages', ['admin' => Auth::id()] + $v->validated());
            Flash::add('success', 'Réglages enregistrés. Ils valent pour les prochaines commandes.');
        }
        return $this->redirect('/admin/reglages');
    }
}
