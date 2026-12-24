<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Database, Flash, HttpException, Response, Validator};
use App\Models\DeliverySlot;

final class SlotsController extends SpaceController
{
    public function index(): Response
    {
        return $this->view('admin/slots', ['title' => 'Créneaux de livraison', 'slots' => DeliverySlot::all()]);
    }

    public function store(): Response
    {
        $v = Validator::make($this->request->post(), [
            'heure_debut' => 'required|time',
            'heure_fin'   => 'required|time',
        ], ['heure_debut' => "L'heure de début", 'heure_fin' => "L'heure de fin"]);

        if ($v->fails()) {
            Flash::add('danger', array_values($v->errors())[0]);
            return $this->redirect('/admin/creneaux');
        }
        $d = $v->validated();
        if ($d['heure_fin'] <= $d['heure_debut']) {   // "HH:MM" se compare correctement en texte
            Flash::add('danger', "L'heure de fin doit être après l'heure de début.");
            return $this->redirect('/admin/creneaux');
        }

        try {
            DeliverySlot::create($d['heure_debut'], $d['heure_fin']);
            Flash::add('success', 'Créneau « ' . DeliverySlot::label($d['heure_debut'], $d['heure_fin']) . ' » ajouté.');
        } catch (\PDOException $e) {
            if (!Database::isDuplicateKey($e)) {
                throw $e;
            }
            Flash::add('danger', 'Ce créneau existe déjà.');
        }
        return $this->redirect('/admin/creneaux');
    }

    public function toggle(int $id): Response
    {
        $active = $this->request->postString('actif') === '1';
        if (!DeliverySlot::setActive($id, $active)) {
            throw new HttpException(404);
        }
        Flash::add('success', $active ? 'Créneau activé.' : "Créneau désactivé : il n'est plus proposé aux acheteurs.");
        return $this->redirect('/admin/creneaux');
    }
}
