<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

/**
 * Validação simples. Regras: required, email, min:n, max:n, in:a,b, phone, password, array, integer.
 * Uso: $errors = Validator::make($data, ['email' => 'required|email|max:190'], ['email' => 'e-mail']);
 */
final class Validator
{
    public static function make(array $data, array $rules, array $labels = []): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $label = $labels[$field] ?? $field;
            $list  = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $empty = $value === null || $value === '' || $value === [];

            if ($empty && !in_array('required', $list, true)) {
                continue;
            }

            foreach ($list as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $text = is_scalar($value) ? (string) $value : '';

                $message = match ($name) {
                    'required' => $empty ? "Preencha o campo {$label}." : null,
                    'email'    => filter_var($text, FILTER_VALIDATE_EMAIL) ? null : "Indique um {$label} válido.",
                    'min'      => mb_strlen($text) >= (int) $param ? null : "O campo {$label} deve ter pelo menos {$param} caracteres.",
                    'max'      => mb_strlen($text) <= (int) $param ? null : "O campo {$label} não pode ter mais de {$param} caracteres.",
                    'in'       => in_array($text, explode(',', (string) $param), true) ? null : "Seleccione um valor válido para {$label}.",
                    'phone'    => preg_match('/^\+?[0-9\s-]{9,20}$/', $text) ? null : "Indique um {$label} válido (ex.: +244 923 000 000).",
                    'password' => (mb_strlen($text) >= 8 && preg_match('/[A-Za-z]/', $text) && preg_match('/\d/', $text))
                        ? null : "A {$label} deve ter pelo menos 8 caracteres, com letras e números.",
                    'array'    => is_array($value) ? null : "Seleccione pelo menos uma opção em {$label}.",
                    'integer'  => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "O campo {$label} deve ser um número inteiro.",
                    default    => throw new InvalidArgumentException("Regra de validação desconhecida: {$name}"),
                };

                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }

        return $errors;
    }
}
