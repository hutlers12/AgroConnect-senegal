<?php
declare(strict_types=1);

namespace Tests;

use App\Core\{HttpException, Request, Response, Router};
use PHPUnit\Framework\TestCase;

final class FakeController
{
    public function __construct(public Request $request)
    {
    }

    public function home(): string
    {
        return 'home';
    }

    public function show(int $id): Response
    {
        return new Response('id=' . $id . ' type=' . gettype($id));
    }

    public function slug(string $slug): string
    {
        return 'slug=' . $slug;
    }
}

final class RouterTest extends TestCase
{
    private function router(): Router
    {
        $r = new Router();
        $r->get('/', [FakeController::class, 'home']);
        $r->get('/produits/{id:int}', [FakeController::class, 'show']);
        $r->get('/zones/{slug}', [FakeController::class, 'slug']);
        $r->post('/commander', [FakeController::class, 'home'], ['nocsrf']);
        return $r;
    }

    public function testRootRoute(): void
    {
        $res = $this->router()->dispatch(Request::make('GET', '/'));
        $this->assertSame(200, $res->status());
        $this->assertSame('home', $res->body());
    }

    public function testIntParameterIsCastToInt(): void
    {
        $res = $this->router()->dispatch(Request::make('GET', '/produits/42'));
        $this->assertSame('id=42 type=integer', $res->body());
    }

    public function testNonNumericIdIsNotFound(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router()->dispatch(Request::make('GET', '/produits/abc'));
    }

    public function testStringParameter(): void
    {
        $res = $this->router()->dispatch(Request::make('GET', '/zones/sacre-coeur'));
        $this->assertSame('slug=sacre-coeur', $res->body());
    }

    public function testWrongMethodIs405(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(405);
        $this->router()->dispatch(Request::make('GET', '/commander'));
    }

    public function testUnknownPathIs404(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router()->dispatch(Request::make('GET', '/inconnu'));
    }

    public function testHeadIsServedAsGet(): void
    {
        $res = $this->router()->dispatch(Request::make('HEAD', '/'));
        $this->assertSame(200, $res->status());
    }

    public function testTrailingSlashIsIgnored(): void
    {
        $res = $this->router()->dispatch(Request::make('GET', '/zones/dakar/'));
        $this->assertSame('slug=dakar', $res->body());
    }
}
