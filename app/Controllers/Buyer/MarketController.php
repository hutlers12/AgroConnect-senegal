<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{HttpException, Response, Session};
use App\Models\{Category, Favorite, Producer, Product};

final class MarketController extends BuyerController
{
    public function index(): Response
    {
        $r = $this->request;
        $filters = [
            'q'          => mb_substr(trim($r->queryString('q')), 0, 80),
            'categorie'  => (int) $r->queryString('categorie'),
            'producteur' => (int) $r->queryString('producteur'),
            'region'     => $this->knownRegion($r->queryString('region')) ?: $this->region(),
            'promo'      => $r->queryString('promo') === '1',
            'bio'        => $r->queryString('bio') === '1',
        ];
        $sort = $r->queryString('tri') === 'prix' ? 'prix' : 'recent';
        return $this->view('buyer/market', [
            'title'      => 'Marché',
            'filters'    => $filters,
            'sort'       => $sort,
            'products'   => Product::search($filters, $sort),
            'categories' => Category::choices(),
            'favorites'  => Favorite::ids($this->userId()),
            'producer'   => $filters['producteur'] > 0 ? Producer::find($filters['producteur']) : null,
        ]);
    }

    public function show(int $id): Response
    {
        $product = Product::findVisible($id) ?? throw new HttpException(404);
        Product::recordView($this->userId(), $id);
        return $this->view('buyer/product', [
            'title'     => $product['nom'],
            'product'   => $product,
            'favorites' => Favorite::ids($this->userId()),
        ]);
    }

    public function producers(): Response
    {
        return $this->view('buyer/producers', [
            'title'     => 'Producteurs',
            'producers' => Producer::ranking(),
            'regions'   => Producer::countByRegion(),
        ]);
    }

    /** Région choisie dans la barre du haut, gardée pendant la session. */
    public function chooseRegion(): Response
    {
        $region = $this->knownRegion($this->request->postString('region'));
        $region === '' ? Session::forget('region') : Session::set('region', $region);
        return $this->back('/acheteur/marche');
    }

    private function knownRegion(string $name): string
    {
        return in_array($name, (array) config('agro.regions'), true) ? $name : '';
    }

    public function favorites(): Response
    {
        return $this->view('buyer/favorites', [
            'title'     => 'Mes favoris',
            'products'  => Product::favoritesOf($this->userId()),
            'favorites' => Favorite::ids($this->userId()),
        ]);
    }

    public function toggleFavorite(int $id): Response
    {
        if ($this->request->postString('favori') === '1') {
            Product::findVisible($id) ?? throw new HttpException(404);
            Favorite::add($this->userId(), $id);
        } else {
            Favorite::remove($this->userId(), $id);
        }
        return $this->back('/acheteur/favoris');
    }
}
