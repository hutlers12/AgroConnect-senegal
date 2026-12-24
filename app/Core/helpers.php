<?php
declare(strict_types=1);

use App\Core\{Config, Csrf, Flash};

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $v = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($v === false || $v === null) {
            return $default;
        }
        return match (strtolower((string) $v)) {
            'true'  => true,
            'false' => false,
            'null'  => null,
            default => $v,
        };
    }
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/** Échappement HTML : à utiliser sur TOUTE donnée affichée. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

/** URL d'un fichier de public/assets avec version (cache-busting). */
function asset(string $path): string
{
    $file = ROOT_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : '0';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function csrf_field(): string
{
    return Csrf::field();
}

function old(string $key, string $default = ''): string
{
    return Flash::old($key, $default);
}

function error(string $field): ?string
{
    return Flash::error($field);
}

/** Icône du fichier public/assets/icons.svg, décorative (ignorée par les lecteurs d'écran). */
function icon(string $name): string
{
    return '<svg class="agro-icon" aria-hidden="true"><use href="' . e(asset('icons.svg') . '#' . $name) . '"></use></svg>';
}

/** « 2026-12-14 » → « 14 déc. 2026 ». */
function format_date(string $date): string
{
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

/** 1200 → « 1 200 » (espace fine insécable). */
function format_int(int $n): string
{
    return number_format($n, 0, ',', "\u{202F}");
}

/** (40, 'caisse') → « 40 caisses » ; « kg » reste invariable. */
function format_quantity(int $n, string $unit): string
{
    return format_int($n) . ' ' . $unit . ($n > 1 && $unit !== 'kg' ? 's' : '');
}

/** 4.86 → « 4,9 ». */
function format_rating(mixed $note): string
{
    return number_format((float) $note, 1, ',', '');
}

/** 7500 → "7 500 F" (FCFA sans décimales, espace fine insécable). */
function format_fcfa(int $amount): string
{
    return number_format($amount, 0, ',', "\u{202F}") . ' F';
}

/** Champ de formulaire complet (étiquette, saisie, erreur). Tout est échappé. */
function form_field(string $name, string $label, string $type = 'text', array $attrs = []): string
{
    $err = error($name);
    $value = $type === 'password' ? '' : old($name);
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    return '<div class="mb-3"><label for="' . e($name) . '" class="form-label fw-semibold">' . e($label) . '</label>'
        . '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '"'
        . ' class="form-control form-control-lg' . ($err ? ' is-invalid' : '') . '"'
        . ' value="' . e($value) . '"' . $extra . '>'
        . ($err ? '<div class="invalid-feedback">' . e($err) . '</div>' : '')
        . '</div>';
}

/** Liste déroulante. @param list<string> $options */
function form_select(string $name, string $label, array $options, string $placeholder = 'Choisir…'): string
{
    $err = error($name);
    $current = old($name);
    $html = '<div class="mb-3"><label for="' . e($name) . '" class="form-label fw-semibold">' . e($label) . '</label>'
        . '<select id="' . e($name) . '" name="' . e($name) . '" class="form-select form-select-lg' . ($err ? ' is-invalid' : '') . '">'
        . '<option value="">' . e($placeholder) . '</option>';
    foreach ($options as $opt) {
        $html .= '<option value="' . e($opt) . '"' . ($opt === $current ? ' selected' : '') . '>' . e($opt) . '</option>';
    }
    return $html . '</select>'
        . ($err ? '<div class="invalid-feedback">' . e($err) . '</div>' : '')
        . '</div>';
}
