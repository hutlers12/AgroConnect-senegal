<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Database, Flash, HttpException, Response, Validator};
use App\Models\DeliveryZone;

final class ZonesController extends SpaceController
{
    private const RULES = ['nom' => 'required|min:2|max:80', 'tarif' => 'required|int|between:0,50000'];
    private const LABELS = ['nom' => 'Le nom de la zone', 'tarif' => 'Le tarif'];

    public function index(): Response
    {
        return $this->view('admin/zones', ['title' => 'Zones et tarifs', 'zones' => DeliveryZone::all()]);
    }

    public function store(): Response
    {
        $v = Validator::make($this->request->post(), self::RULES, self::LABELS);
        if ($v->fails()) {
            return $this->fail($v->errors());
        }
        $d = $v->validated();
        try {
            DeliveryZone::create($this->clean($d['nom']), (int) $d['tarif']);
            Flash::add('success', 'Zone « ' . $this->clean($d['nom']) . ' » ajoutée.');
        } catch (\PDOException $e) {
            if (!Database::isDuplicateKey($e)) {
                throw $e;
            }
            Flash::add('danger', 'Une zone porte déjà ce nom.');
        }
        return $this->redirect('/admin/zones');
    }

    /** Le nouveau tarif ne s'applique qu'aux futures commandes (le tarif est copié dans chaque checkout). */
    public function update(int $id): Response
    {
        $v = Validator::make($this->request->post(), self::RULES, self::LABELS);
        if ($v->fails()) {
            return $this->fail($v->errors());
        }
        $d = $v->validated();
        try {
            if (!DeliveryZone::update($id, $this->clean($d['nom']), (int) $d['tarif'])) {
                throw new HttpException(404);
            }
            Flash::add('success', 'Zone mise à jour.');
        } catch (\PDOException $e) {
            if (!Database::isDuplicateKey($e)) {
                throw $e;
            }
            Flash::add('danger', 'Une autre zone porte déjà ce nom.');
        }
        return $this->redirect('/admin/zones');
    }

    public function toggle(int $id): Response
    {
        $active = $this->request->postString('actif') === '1';
        if (!DeliveryZone::setActive($id, $active)) {
            throw new HttpException(404);
        }
        Flash::add('success', $active ? 'Zone activée.' : "Zone désactivée : elle n'est plus proposée aux acheteurs.");
        return $this->redirect('/admin/zones');
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    private function fail(array $errors): Response
    {
        Flash::add('danger', reset($errors));
        return $this->redirect('/admin/zones');
    }
}
