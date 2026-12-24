<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Core\{Auth, Flash, HttpException, Response};
use App\Models\Message;
use App\Services\MessageService;

/** L'identifiant dans l'adresse est celui de l'acheteur. */
final class MessagesController extends ProducerController
{
    public function index(): Response
    {
        return $this->view('messages/index', [
            'title' => 'Messages', 'base' => '/producteur/messages',
            'conversations' => Message::inboxOfProducer((int) $this->producer()['id'], (int) Auth::id()),
            'empty' => 'Aucun message. Les questions des acheteurs arriveront ici.',
        ]);
    }

    public function show(int $id): Response
    {
        $producer = $this->producer();
        $producerId = (int) $producer['id'];
        $buyer = Message::contactOfProducer($producerId, $id) ?? throw new HttpException(404);
        $messages = Message::between($id, $producerId);
        Message::markRead($id, $producerId, (int) Auth::id());
        return $this->view('messages/show', [
            'title' => $buyer['nom'], 'base' => '/producteur/messages', 'id' => $id, 'me' => (int) Auth::id(), 'messages' => $messages,
            'canWrite' => $producer['statut_validation'] === 'valide',
        ]);
    }

    public function send(int $id): Response
    {
        $producerId = (int) $this->producer()['id'];
        Message::contactOfProducer($producerId, $id) ?? throw new HttpException(404);
        $error = (new MessageService())->send($id, $producerId, (int) Auth::id(), $this->request->postString('texte'));
        if ($error !== null) {
            Flash::add('danger', $error);
            Flash::withInput(['texte' => $this->request->postString('texte')]);
        }
        return $this->redirect('/producteur/messages/' . $id . '#fin');
    }
}
