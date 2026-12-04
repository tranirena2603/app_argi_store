<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Kiem tra hop le du lieu dau vao voi thong bao tieng Viet
 */
class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function validate(array $data, array $rules, array $labels = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? $field;
            $value = $data[$field] ?? null;
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', (string) $ruleString);

            foreach ($ruleList as $rule) {
                $rule = trim($rule);
                if ($rule === '') {
                    continue;
                }

                $param = null;
                if (strpos($rule, ':') !== false) {
                    [$ruleName, $param] = explode(':', $rule, 2);
                } else {
                    $ruleName = $rule;
                }

                if ($ruleName === 'nullable' && ($value === null || trim((string) $value) === '')) {
                    break;
                }

                if (!$this->applyRule($field, $label, $value, $ruleName, $param, $data)) {
                    break;
                }
            }
        }

        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $err) {
            return $err;
        }
        return null;
    }

    private function applyRule(string $field, string $label, $value, string $rule, ?string $param, array $data): bool
    {
        $strVal = $value === null ? '' : trim((string) $value);

        switch ($rule) {
            case 'required':
                if ($value === null || $strVal === '' || (is_array($value) && $value === [])) {
                    $this->errors[$field] = "{$label} không được để trống.";
                    return false;
                }
                break;

            case 'min':
                $min = (int) $param;
                if (mb_strlen($strVal, 'UTF-8') < $min) {
                    $this->errors[$field] = "{$label} phải có ít nhất {$min} ký tự.";
                    return false;
                }
                break;

            case 'max':
                $max = (int) $param;
                if (mb_strlen($strVal, 'UTF-8') > $max) {
                    $this->errors[$field] = "{$label} không được vượt quá {$max} ký tự.";
                    return false;
                }
                break;

            case 'email':
                if ($strVal !== '' && filter_var($strVal, FILTER_VALIDATE_EMAIL) === false) {
                    $this->errors[$field] = "{$label} không đúng định dạng email.";
                    return false;
                }
                break;

            case 'numeric':
                if ($strVal !== '' && !is_numeric($strVal)) {
                    $this->errors[$field] = "{$label} phải là số hợp lệ.";
                    return false;
                }
                break;

            case 'confirmed':
                $confirmVal = trim((string) ($data[$field . '_confirmation'] ?? ''));
                if ($strVal !== $confirmVal) {
                    $this->errors[$field] = "{$label} xác nhận không khớp.";
                    return false;
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if ($strVal !== '' && !in_array($strVal, $allowed, true)) {
                    $this->errors[$field] = "{$label} có giá trị không hợp lệ.";
                    return false;
                }
                break;
        }

        return true;
    }
}
