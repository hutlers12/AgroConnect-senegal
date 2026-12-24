<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{Flash, HttpException, Response};
use App\Models\{Message, Producer};
use App\Services\MessageService;

/** L'identifiant dans l'adresse est celui du producteur. */
final class MessagesController extends BuyerController
{
    public function index(): Response
    {
        return $this->view('messages/index', [
            'title' => 'Messages', 'base' => '/acheteur/messages', 'conversations' => Message::inboxOfBuyer($this->userId()),
            'empty' => 'Aucun message. Ouvrez un produit et choisissez « Écrire au producteur ».',
        ]);
    }

    public function show(int $id): Response
    {
        $producer = $this->producer($id);
        $messages = Message::between($this->userId(), $id);
        Message::markRead($this->userId(), $id, $this->userId());
        return $this->view('messages/show', [
            'title' => $producer['nom'], 'base' => '/acheteur/messages', 'id' => $id, 'me' => $this->userId(), 'messages' => $messages, 'canWrite' => true,
        ]);
    }

    public function send(int $id): Response
    {
        $this->producer($id);
        $error = (new MessageService())->send($this->userId(), $id, $this->userId(), $this->request->postString('texte'));
        if ($error !== null) {
            Flash::add('danger', $error);
            Flash::withInput(['texte' => $this->request->postString('texte')]);
        }
        return $this->redirect('/acheteur/messages/' . $id . '#fin');
    }

    private function producer(int $id): array
    {
        $producer = Producer::find($id);
        // Un producteur suspendu reste joignable par ses clients ; un compte jamais validé ne l'est pas.
        if ($producer === null || !in_array($producer['statut_validation'], ['valide', 'suspendu'], true)) {
            throw new HttpException(404);
        }
        return $producer;
    }
}
