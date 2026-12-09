<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validation. Rules: required, email, min:n, max:n, date, before:-18 years, in:a,b, numeric, phone, accepted, confirmed, password.
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules, private array $labels = [])
    {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data, $rules, $labels);
        $v->run();
        return $v;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleset) {
            $value = $this->data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $label = $this->labels[$field] ?? $field;
            foreach (explode('|', $ruleset) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name !== 'required' && $name !== 'accepted' && ($value === null || $value === '')) {
                    continue;
                }
                $error = match ($name) {
                    'required' => ($value === null || $value === '' || $value === []) ? "Le champ « $label » est obligatoire." : null,
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Adresse e-mail invalide.',
                    'min' => mb_strlen((string) $value) < (int) $arg ? "« $label » doit contenir au moins $arg caractères." : null,
                    'max' => mb_strlen((string) $value) > (int) $arg ? "« $label » ne doit pas dépasser $arg caractères." : null,
                    'numeric' => is_numeric($value) ? null : "« $label » doit être un nombre.",
                    'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "« $label » doit être un entier.",
                    'date' => $this->isDate((string) $value) ? null : "« $label » doit être une date valide.",
                    'adult' => $this->isDate((string) $value) && strtotime((string) $value) <= strtotime('-18 years') ? null : 'Le candidat doit être majeur.',
                    'in' => in_array((string) $value, explode(',', (string) $arg), true) ? null : "Valeur invalide pour « $label ».",
                    'phone' => preg_match('/^\+?[0-9 ]{8,20}$/', (string) $value) ? null : 'Numéro de téléphone invalide (format international recommandé).',
                    'accepted' => in_array($value, ['1', 'on', 'yes', true, 1], true) ? null : "Vous devez accepter : $label.",
                    'confirmed' => $value === ($this->data[$field . '_confirmation'] ?? null) ? null : 'La confirmation ne correspond pas.',
                    'password' => Auth::passwordIsStrong((string) $value) ? null : 'Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule et un chiffre.',
                    'name' => preg_match("/^[\p{L}\p{M}' .]{2,80}$/u", (string) $value) ? null : "« $label » contient des caractères non autorisés.",
                    default => null,
                };
                if ($error) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
        }
    }

    private function isDate(string $v): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        $out = [];
        foreach (array_keys($this->rules) as $f) {
            $v = $this->data[$f] ?? null;
            $out[$f] = is_string($v) ? trim($v) : $v;
        }
        return $out;
    }
}
