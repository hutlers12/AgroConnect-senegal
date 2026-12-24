<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Core\{Auth, Flash, HttpException, Response, Validator};
use App\Models\{Category, Product, Setting};
use App\Services\{ProductException, ProductService};

final class ProductsController extends ProducerController
{
    private const FIELDS = ['nom', 'categorie_id', 'quantite_disponible', 'unite', 'prix_unitaire', 'prix_barre', 'date_disponibilite', 'description', 'bio'];
    private const LIST_URL = '/producteur/produits';

    public function index(): Response
    {
        $producer = $this->producer();
        $counts = Product::countsForProducer((int) $producer['id']);
        $filter = $this->request->queryString('etat');
        $filter = isset($counts[$filter]) ? $filter : 'tous';
        return $this->view('producer/products', [
            'title'    => 'Mes produits',
            'products' => Product::forProducer((int) $producer['id'], $filter),
            'counts'   => $counts,
            'filter'   => $filter,
            'canEdit'  => $producer['statut_validation'] === 'valide',
        ]);
    }

    public function create(): Response
    {
        return $this->form('Publier une récolte', '/producteur/publier', null);
    }

    public function store(): Response
    {
        [$data, $errors] = $this->validate(null);
        if (!$errors) {
            try {
                (new ProductService())->publish((int) $this->producer()['id'], (int) Auth::id(), $data, $this->request->file('photo'));
                Flash::add('success', '« ' . $data['nom'] . ' » est en ligne. Les acheteurs peuvent le voir.');
                return $this->redirect(self::LIST_URL);
            } catch (ProductException $e) {
                $errors = [$e->field => $e->getMessage()];
            }
        }
        return $this->back('/producteur/publier', $errors);
    }

    public function edit(int $id): Response
    {
        return $this->form('Modifier le produit', self::LIST_URL . '/' . $id, $this->find($id));
    }

    public function update(int $id): Response
    {
        $product = $this->find($id);
        $url = self::LIST_URL . '/' . $id;
        [$data, $errors] = $this->validate($product);
        if (!$errors) {
            try {
                (new ProductService())->update($id, (int) $this->producer()['id'], (int) Auth::id(), $data, $this->request->file('photo'));
                Flash::add('success', '« ' . $data['nom'] . ' » est à jour.');
                return $this->redirect(self::LIST_URL);
            } catch (ProductException $e) {
                if ($e->field === '') {
                    Flash::add('danger', $e->getMessage());
                    return $this->redirect(self::LIST_URL);
                }
                $errors = [$e->field => $e->getMessage()];
            }
        }
        return $this->back($url, $errors);
    }

    public function toggle(int $id): Response
    {
        $online = $this->request->postString('en_ligne') === '1';
        return $this->act(
            fn (ProductService $s, int $producerId, int $userId) => $s->setOnline($id, $producerId, $userId, $online),
            $online ? 'Le produit est de nouveau en ligne.' : 'Le produit est hors ligne : les acheteurs ne le voient plus.'
        );
    }

    public function delete(int $id): Response
    {
        return $this->act(
            fn (ProductService $s, int $producerId, int $userId) => $s->delete($id, $producerId, $userId),
            'Le produit est supprimé.'
        );
    }

    private function act(callable $action, string $success): Response
    {
        try {
            $action(new ProductService(), (int) $this->producer()['id'], (int) Auth::id());
            Flash::add('success', $success);
        } catch (ProductException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect(self::LIST_URL);
    }

    private function find(int $id): array
    {
        return Product::findForProducer($id, (int) $this->producer()['id']) ?? throw new HttpException(404);
    }

    private function form(string $title, string $action, ?array $product): Response
    {
        return $this->view('producer/product_form', [
            'title'      => $title,
            'action'     => $action,
            'product'    => $product,
            'categories' => Category::choices($product === null ? null : (int) $product['categorie_id']),
            'commission' => Setting::commissionRate(),
        ]);
    }

    /** @return array{0: array<string,mixed>, 1: array<string,string>} */
    private function validate(?array $product): array
    {
        $current = $product === null ? null : (int) $product['categorie_id'];
        $ids = implode(',', array_column(Category::choices($current), 'id'));
        $minQuantity = $product === null ? 1 : 0;   // 0 = épuisé, seulement pour un produit déjà publié
        $v = Validator::make($this->request->post(), [
            'nom'                 => 'required|min:2|max:120',
            'categorie_id'        => 'required|in:' . $ids,
            'quantite_disponible' => "required|int|between:$minQuantity,1000000",
            'unite'               => 'required|in:' . implode(',', Product::UNITS),
            'prix_unitaire'       => 'required|int|between:1,1000000',
            'prix_barre'          => 'int|between:1,1000000',
            'bio'                 => 'in:1',
            'date_disponibilite'  => 'required|date|maxdate:+1 year',
            'description'         => 'max:1000',
            'stock_vu'            => 'int',
        ], [
            'nom'                 => 'Le nom du produit',
            'categorie_id'        => 'La catégorie',
            'quantite_disponible' => 'La quantité',
            'unite'               => "L'unité",
            'prix_unitaire'       => 'Le prix',
            'prix_barre'          => "Le prix avant promotion",
            'bio'                 => 'Le choix « bio »',
            'date_disponibilite'  => 'La date',
            'description'         => 'La description',
            'stock_vu'            => 'Le stock',
        ]);
        $data = $v->validated();
        $errors = $v->errors();
        if (isset($data['prix_barre'], $data['prix_unitaire']) && $data['prix_barre'] <= $data['prix_unitaire']) {
            $errors['prix_barre'] = 'Le prix avant promotion doit être plus élevé que le prix de vente.';
        }
        return [$data, $errors];
    }

    private function back(string $to, array $errors): Response
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $this->request->postString($field);
        }
        if (!isset($errors['photo']) && ($this->request->file('photo')['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $errors['photo'] = 'Reprenez la photo : elle doit être ajoutée à nouveau après une erreur.';
        }
        Flash::withInput($input);
        Flash::withErrors($errors);
        return $this->redirect($to);
    }
}
