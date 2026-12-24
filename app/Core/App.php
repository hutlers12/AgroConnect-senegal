<?php
declare(strict_types=1);

namespace App\Core;

use Dotenv\Dotenv;

final class App
{
    public function __construct(private string $root)
    {
    }

    public function run(): void
    {
        $debug = false;
        try {
            $this->boot();
            $debug = (bool) Config::get('app.debug');

            $request = Request::capture();
            if ($request->isTooLarge()) {
                throw new HttpException(413);
            }
            $router = new Router();
            (require $this->root . '/app/routes.php')($router);

            $response = $router->dispatch($request);
        } catch (HttpException $e) {
            $response = $this->errorResponse($e->status());
        } catch (\Throwable $e) {
            Logger::error($e->getMessage(), ['file' => $e->getFile() . ':' . $e->getLine()]);
            $response = $debug
                ? new Response("Erreur : " . $e->getMessage() . "\n" . $e->getTraceAsString(), 500, ['Content-Type' => 'text/plain; charset=utf-8'])
                : $this->errorResponse(500);
        }

        $response->send();
    }

    private function boot(): void
    {
        $dotenv = Dotenv::createImmutable($this->root);
        $dotenv->safeLoad();
        $dotenv->required(['DB_NAME', 'DB_USER']);

        Config::load($this->root . '/app/Config');
        date_default_timezone_set((string) Config::get('app.timezone'));

        // Les avertissements PHP deviennent des exceptions journalisées.
        ini_set('display_errors', '0');
        set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
            if (!(error_reporting() & $no)) {
                return false;
            }
            throw new \ErrorException($msg, 0, $no, $file, $line);
        });

        $this->sendSecurityHeaders();
        Session::start();
        Flash::boot();
    }

    private function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        if (Config::get('app.env') === 'production') {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private function errorResponse(int $status): Response
    {
        $messages = [
            403 => ['Accès refusé', "Vous n'avez pas le droit d'ouvrir cette page."],
            404 => ['Page introuvable', "Cette page n'existe pas ou a été déplacée."],
            405 => ['Action non autorisée', "Cette action n'est pas permise sur cette page."],
            413 => ['Envoi trop lourd', 'La photo est trop lourde. Revenez en arrière et choisissez-en une plus petite.'],
            419 => ['Session expirée', 'Rechargez la page puis réessayez.'],
            500 => ['Erreur du serveur', "Un problème est survenu de notre côté. Réessayez dans un instant."],
        ];
        [$title, $message] = $messages[$status] ?? $messages[500];

        try {
            $html = View::render('errors/error', compact('status', 'title', 'message'));
        } catch (\Throwable) {
            $html = "<h1>$status — $title</h1><p>$message</p>";
        }
        return new Response($html, $status);
    }
}
