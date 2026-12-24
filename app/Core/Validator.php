<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Règles : required, raw (ne pas trimmer), min:n, max:n, maxbytes:n, time, date, maxdate:x, int, between:a,b,
 * in:a,b,c, phone (normalise le numéro), same:autre_champ.
 * Un champ vide non « required » est accepté et vaut null.
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];
    /** @var array<string,mixed> */
    private array $clean = [];

    private function __construct(private array $data, private array $rules, private array $labels)
    {
        $this->run();
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string,string> premier message d'erreur par champ */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string,mixed> valeurs nettoyées (téléphone normalisé, entiers castés) */
    public function validated(): array
    {
        return $this->clean;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $spec) {
            $rules = explode('|', $spec);
            $label = $this->labels[$field] ?? $field;
            $value = $this->data[$field] ?? null;

            if (is_string($value) && !in_array('raw', $rules, true)) {
                $value = trim($value);
            }
            if ($value === '' || $value === []) {
                $value = null;
            }
            if (is_array($value)) {            // ex. nom[]=x : refusé, jamais converti en texte
                $this->errors[$field] = $label . " n'est pas valide.";
                continue;
            }

            if ($value === null) {
                if (in_array('required', $rules, true)) {
                    $this->errors[$field] = $label . ' est obligatoire.';
                } else {
                    $this->clean[$field] = null;
                }
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->apply($name, $arg, $value, $label);
                if ($error !== null) {
                    $this->errors[$field] = $error;
                    continue 2;
                }
            }
            $this->clean[$field] = $value;
        }
    }

    private function apply(string $name, ?string $arg, mixed &$value, string $label): ?string
    {
        switch ($name) {
            case 'min':
                return mb_strlen((string) $value) < (int) $arg
                    ? "$label doit contenir au moins $arg caractères." : null;
            case 'max':
                return mb_strlen((string) $value) > (int) $arg
                    ? "$label doit contenir au plus $arg caractères." : null;
            case 'time':         // HH:MM, comme <input type="time">
                return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value) === 1
                    ? null : "$label doit être une heure valide (ex. 08:00).";
            case 'date':         // AAAA-MM-JJ, comme <input type="date">
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                return $d !== false && $d->format('Y-m-d') === $value
                    ? null : "$label n'est pas valide.";
            case 'maxdate':      // limite relative à aujourd'hui, ex. maxdate:+1 year
                return (string) $value > date('Y-m-d', (int) strtotime((string) $arg))
                    ? "$label est trop éloignée." : null;
            case 'maxbytes':     // bcrypt ignore tout au-delà de 72 octets
                return strlen((string) $value) > (int) $arg
                    ? "$label est trop long." : null;
            case 'int':
                $i = filter_var($value, FILTER_VALIDATE_INT);
                if ($i === false) {
                    return "$label doit être un nombre entier.";
                }
                $value = $i;
                return null;
            case 'between':
                [$a, $b] = array_map('intval', explode(',', (string) $arg));
                return ((int) $value < $a || (int) $value > $b)
                    ? "$label doit être compris entre $a et $b." : null;
            case 'in':
                return in_array((string) $value, explode(',', (string) $arg), true)
                    ? null : "$label n'est pas valide.";
            case 'phone':
                $n = Phone::normalize((string) $value);
                if ($n === null) {
                    return 'Numéro de téléphone invalide. Exemple : 77 123 45 67.';
                }
                $value = $n;
                return null;
            case 'same':
                return ($this->data[$arg] ?? null) === $value
                    ? null : "$label ne correspond pas.";
            default:
                return null; // required, raw : traités plus haut
        }
    }
}
