<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Auth, Flash, HttpException, Response};
use App\Models\Producer;
use App\Services\{ModerationException, ProducerModerationService};

final class ProducersController extends SpaceController
{
    private const VIEWS = ['en_attente', 'valide', 'refuse', 'suspendu', 'tous'];

    public function index(): Response
    {
        $q = mb_substr(trim($this->request->queryString('q')), 0, 80);
        $vue = $this->currentView($this->request->queryString('statut'));

        return $this->view('admin/producers', [
            'title'     => 'Producteurs',
            'producers' => Producer::listForAdmin($vue, $q),
            'counts'    => Producer::countsByStatus(),
            'vue'       => $vue,
            'q'         => $q,
        ]);
    }

    public function valider(int $id): Response
    {
        return $this->act($id, 'valider');
    }

    public function refuser(int $id): Response
    {
        return $this->act($id, 'refuser');
    }

    public function suspendre(int $id): Response
    {
        return $this->act($id, 'suspendre');
    }

    private function act(int $id, string $action): Response
    {
        $vue = $this->currentView($this->request->postString('vue'));
        if (Producer::find($id) === null) {
            throw new HttpException(404);
        }

        $motif = trim($this->request->postString('motif'));
        if (mb_strlen($motif) > 255) {
            Flash::add('danger', 'Le motif est trop long (255 caractères maximum).');
            return $this->redirect('/admin/producteurs?statut=' . $vue);
        }

        try {
            $producer = (new ProducerModerationService())->apply($id, $action, (int) Auth::id(), $motif);
            $nom = $producer['nom'];
            Flash::add('success', match ($action) {
                'valider'   => "$nom est validé. Il peut maintenant publier ses récoltes.",
                'refuser'   => "L'inscription de $nom est refusée.",
                'suspendre' => "$nom est suspendu.",
            });
        } catch (ModerationException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect('/admin/producteurs?statut=' . $vue);
    }

    private function currentView(string $value): string
    {
        return in_array($value, self::VIEWS, true) ? $value : 'en_attente';
    }
}
