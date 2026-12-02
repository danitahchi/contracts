<?php
declare(strict_types=1);

/**
 * Server-side input validation. Empty optional values become NULL.
 * Usage: $v = new Validator($_POST); $v->string('name', 'Name', 50, true)->date('dob', 'Date of birth');
 *        if ($v->ok()) save($v->data);
 */
final class Validator
{
    public array $data = [];
    public array $errors = [];

    public function __construct(private readonly array $input)
    {
    }

    public function raw(string $key): string
    {
        $v = $this->input[$key] ?? '';
        return is_array($v) ? '' : trim(str_replace("\0", '', (string)$v));
    }

    public function error(string $key, string $message): self
    {
        $this->errors[$key] ??= $message;
        return $this;
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }

    public function string(string $key, string $label, int $max, bool $required = false): self
    {
        $v = $this->raw($key);
        $this->data[$key] = $v === '' ? null : $v;
        if ($v === '') {
            return $required ? $this->error($key, "$label is required.") : $this;
        }
        if (mb_strlen($v) > $max) {
            $this->error($key, "$label must be at most $max characters.");
        }
        return $this;
    }

    public function text(string $key, string $label, bool $required = false): self
    {
        $v = str_replace("\r\n", "\n", $this->raw($key));
        $this->data[$key] = $v === '' ? null : $v;
        if ($v === '' && $required) {
            $this->error($key, "$label is required.");
        } elseif (strlen($v) > 65535) {
            $this->error($key, "$label is too long.");
        }
        return $this;
    }

    public function int(string $key, string $label, int $min = -2147483648, int $max = 2147483647, bool $required = false): self
    {
        $v = $this->raw($key);
        $this->data[$key] = null;
        if ($v === '') {
            return $required ? $this->error($key, "$label is required.") : $this;
        }
        if (!preg_match('/^-?\d+$/', $v)) {
            return $this->error($key, "$label must be a whole number.");
        }
        $n = (int)$v;
        if ($n < $min || $n > $max || (string)$n !== ltrim($v, '+')) {
            return $this->error($key, "$label must be between $min and $max.");
        }
        $this->data[$key] = $n;
        return $this;
    }

    public function number(string $key, string $label, float $min, float $max, bool $required = false): self
    {
        $v = str_replace(',', '.', $this->raw($key));
        $this->data[$key] = null;
        if ($v === '') {
            return $required ? $this->error($key, "$label is required.") : $this;
        }
        if (!is_numeric($v)) {
            return $this->error($key, "$label must be a number.");
        }
        if ((float)$v < $min || (float)$v > $max) {
            return $this->error($key, "$label must be between $min and $max.");
        }
        $this->data[$key] = (float)$v;
        return $this;
    }

    public function date(string $key, string $label, bool $required = false): self
    {
        $v = $this->raw($key);
        $this->data[$key] = null;
        if ($v === '') {
            return $required ? $this->error($key, "$label is required.") : $this;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v || (int)$d->format('Y') < 1900 || (int)$d->format('Y') > 2200) {
            return $this->error($key, "$label is not a valid date.");
        }
        $this->data[$key] = $v;
        return $this;
    }

    /** Accepts HTML datetime-local values (Y-m-d\TH:i) and stores Y-m-d H:i:s. */
    public function datetime(string $key, string $label, bool $required = false): self
    {
        $v = str_replace('T', ' ', $this->raw($key));
        $this->data[$key] = null;
        if ($v === '') {
            return $required ? $this->error($key, "$label is required.") : $this;
        }
        foreach (['Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'] as $fmt) {
            $d = DateTime::createFromFormat('!' . $fmt, $v);
            if ($d && $d->format($fmt) === $v) {
                $this->data[$key] = $d->format('Y-m-d H:i:s');
                return $this;
            }
        }
        return $this->error($key, "$label is not a valid date and time.");
    }

    public function bool(string $key): self
    {
        $this->data[$key] = !empty($this->input[$key]) ? 1 : 0;
        return $this;
    }

    /** Integer code that must exist in a lookup (code_*) table. */
    public function lookup(string $key, string $label, string $table, bool $required = false): self
    {
        $this->int($key, $label, 1, 2147483647, $required);
        if (!isset($this->errors[$key]) && $this->data[$key] !== null && !lookup_exists($table, $this->data[$key])) {
            $this->error($key, "Select a valid $label.");
        }
        return $this;
    }

    /** Date $later must not be before $earlier. */
    public function notBefore(string $later, string $earlier, string $message): self
    {
        if (!isset($this->errors[$later], $this->errors[$earlier])
            && !empty($this->data[$later]) && !empty($this->data[$earlier])
            && $this->data[$later] < $this->data[$earlier]) {
            $this->error($later, $message);
        }
        return $this;
    }
}
