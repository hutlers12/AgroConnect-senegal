<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $post,
        private array $server,
        private array $files = [],
    ) {
    }

    public static function capture(): self
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return self::make(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            is_string($uri) ? $uri : '/',
            $_POST,
            $_GET,
            $_SERVER,
            $_FILES
        );
    }

    /** Fabrique utilisée aussi par les tests. */
    public static function make(string $method, string $path, array $post = [], array $query = [], array $server = [], array $files = []): self
    {
        $path = '/' . trim(rawurldecode($path), '/');
        return new self(strtoupper($method), $path, $query, $post, $server, $files);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->query : ($this->query[$key] ?? $default);
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->post : ($this->post[$key] ?? $default);
    }

    /** Valeur GET garantie en texte ('' si absente ou si c'est un tableau). */
    public function queryString(string $key): string
    {
        $v = $this->query[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    /** Valeur POST garantie en texte ('' si absente ou si c'est un tableau). */
    public function postString(string $key): string
    {
        $v = $this->post[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    /** Fichier envoyé (entrée de $_FILES), ou null s'il est absent ou multiple. */
    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return is_array($f) && is_string($f['tmp_name'] ?? null) ? $f : null;
    }

    /** Vrai si PHP a jeté le formulaire parce qu'il dépasse post_max_size. */
    public function isTooLarge(): bool
    {
        return $this->method === 'POST' && $this->post === [] && $this->files === []
            && (int) ($this->server['CONTENT_LENGTH'] ?? 0) > 0
            && str_starts_with((string) ($this->server['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }
}
