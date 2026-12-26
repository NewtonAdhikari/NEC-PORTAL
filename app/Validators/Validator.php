<?php
declare(strict_types=1);

namespace App\Validators;

/** Minimal, server-side form validation helper. */
final class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data) { $this->data = $data; }

    public function required(string $field, string $label): self
    {
        $v = trim((string) ($this->data[$field] ?? ''));
        if ($v === '') $this->errors[$field] = $label . ' is required.';
        return $this;
    }

    public function email(string $field, string $label, bool $nullable = false): self
    {
        $v = trim((string) ($this->data[$field] ?? ''));
        if ($v === '' && $nullable) return $this;
        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) $this->errors[$field] = $label . ' must be a valid email address.';
        return $this;
    }

    public function min(string $field, int $len, string $label): self
    {
        $v = (string) ($this->data[$field] ?? '');
        if ($v !== '' && mb_strlen($v) < $len) $this->errors[$field] = $label . ' must be at least ' . $len . ' characters.';
        return $this;
    }

    public function int(string $field, string $label, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): self
    {
        $v = $this->data[$field] ?? '';
        if ($v === '' || $v === null) return $this;
        if (filter_var($v, FILTER_VALIDATE_INT) === false || (int) $v < $min || (int) $v > $max) {
            $this->errors[$field] = $label . ' must be an integer between ' . $min . ' and ' . $max . '.';
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $v = (string) ($this->data[$field] ?? '');
        if ($v !== '' && !in_array($v, $allowed, true)) $this->errors[$field] = $label . ' has an invalid value.';
        return $this;
    }

    public function errors(): array { return $this->errors; }
    public function fails(): bool { return $this->errors !== []; }
}
