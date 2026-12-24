<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method:string,regex:string,handler:array,middleware:array,ints:array}> */
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    /** Paramètres : {nom} (texte) ou {id:int} (entier). */
    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $ints = [];
        $regex = preg_replace_callback('#\{(\w+)(?::(int))?\}#', function (array $m) use (&$ints): string {
            if (($m[2] ?? '') === 'int') {
                $ints[] = $m[1];
                return '(?P<' . $m[1] . '>[0-9]+)';
            }
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $path);

        $this->routes[] = [
            'method'     => $method,
            'regex'      => '#^' . $regex . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
            'ints'       => $ints,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = [];
            foreach ($m as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = in_array($key, $route['ints'], true) ? (int) $value : $value;
                }
            }
            return $this->run($route, $params, $request);
        }

        throw new HttpException($pathMatched ? 405 : 404);
    }

    private function run(array $route, array $params, Request $request): Response
    {
        $safe = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        if (!$safe && !in_array('nocsrf', $route['middleware'], true) && !Csrf::verify($request)) {
            throw new HttpException(419);
        }

        $early = Middleware::run($route['middleware'], $request);
        if ($early !== null) {
            return $early;
        }

        [$class, $action] = $route['handler'];
        $result = (new $class($request))->$action(...$params);

        return $result instanceof Response ? $result : new Response((string) $result);
    }
}
