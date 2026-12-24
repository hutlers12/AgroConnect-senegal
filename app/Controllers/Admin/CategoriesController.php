<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Database, Flash, HttpException, Response, Validator};
use App\Models\Category;

final class CategoriesController extends SpaceController
{
    private const RULES = ['nom' => 'required|min:2|max:60', 'ordre' => 'int|between:0,999'];
    private const LABELS = ['nom' => 'Le nom', 'ordre' => "L'ordre"];

    public function index(): Response
    {
        return $this->view('admin/categories', ['title' => 'Catégories', 'categories' => Category::all()]);
    }

    public function store(): Response
    {
        $v = Validator::make($this->request->post(), self::RULES, self::LABELS);
        if ($v->fails()) {
            return $this->fail($v->errors());
        }
        $d = $v->validated();
        try {
            Category::create($this->clean($d['nom']), (int) ($d['ordre'] ?? 0));
            Flash::add('success', 'Catégorie « ' . $this->clean($d['nom']) . ' » ajoutée.');
        } catch (\PDOException $e) {
            if (!Database::isDuplicateKey($e)) {
                throw $e;
            }
            Flash::add('danger', 'Une catégorie porte déjà ce nom.');
        }
        return $this->redirect('/admin/categories');
    }

    public function update(int $id): Response
    {
        $v = Validator::make($this->request->post(), self::RULES, self::LABELS);
        if ($v->fails()) {
            return $this->fail($v->errors());
        }
        $d = $v->validated();
        try {
            if (!Category::update($id, $this->clean($d['nom']), (int) ($d['ordre'] ?? 0))) {
                throw new HttpException(404);
            }
            Flash::add('success', 'Catégorie mise à jour.');
        } catch (\PDOException $e) {
            if (!Database::isDuplicateKey($e)) {
                throw $e;
            }
            Flash::add('danger', 'Une autre catégorie porte déjà ce nom.');
        }
        return $this->redirect('/admin/categories');
    }

    /** Activer ou désactiver (jamais de suppression : les produits existants gardent leur catégorie). */
    public function toggle(int $id): Response
    {
        $active = $this->request->postString('actif') === '1';
        if (!Category::setActive($id, $active)) {
            throw new HttpException(404);
        }
        Flash::add('success', $active ? 'Catégorie activée.' : 'Catégorie désactivée : elle n\'est plus proposée aux producteurs.');
        return $this->redirect('/admin/categories');
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    private function fail(array $errors): Response
    {
        Flash::add('danger', reset($errors));
        return $this->redirect('/admin/categories');
    }
}
