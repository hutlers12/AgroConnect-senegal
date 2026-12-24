<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Request, Response, View};

abstract class Controller
{
    protected string $layout = 'layouts/main';

    public function __construct(protected Request $request)
    {
    }

    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return new Response(View::render($template, $data, $this->layout), $status);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }
}
