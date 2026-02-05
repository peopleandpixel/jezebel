<?php

namespace Jezebel\Infrastructure\Validation;

class ValidationService implements ValidatorInterface
{
    private array $errors = [];

    public function validate(array $data, array $rules): array
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($ruleList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramString] = explode(':', $rule, 2);
                    $params = explode(',', $paramString);
                }

                $methodName = 'validate' . ucfirst($rule);
                if (method_exists($this, $methodName)) {
                    $error = $this->$methodName($field, $value, $params, $data);
                    if ($error) {
                        $this->errors[$field][] = $error;
                    }
                }
            }
        }

        return $this->errors;
    }

    private function validateRequired(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return "The $field field is required.";
        }
        return null;
    }

    private function validateNumeric(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        if (!is_numeric($value)) {
            return "The $field field must be numeric.";
        }
        return null;
    }

    private function validateInteger(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return "The $field field must be an integer.";
        }
        return null;
    }

    private function validateMin(string $field, mixed $value, array $params): ?string
    {
        if ($value === null || $value === '') return null;
        $min = (int)($params[0] ?? 0);
        if (is_numeric($value) && $value < $min) {
            return "The $field field must be at least $min.";
        }
        if (is_string($value) && strlen($value) < $min) {
            return "The $field field must be at least $min characters.";
        }
        return null;
    }

    private function validateMax(string $field, mixed $value, array $params): ?string
    {
        if ($value === null || $value === '') return null;
        $max = (int)($params[0] ?? 0);
        if (is_numeric($value) && $value > $max) {
            return "The $field field may not be greater than $max.";
        }
        if (is_string($value) && strlen($value) > $max) {
            return "The $field field may not be greater than $max characters.";
        }
        return null;
    }

    private function validateRegex(string $field, mixed $value, array $params): ?string
    {
        if ($value === null || $value === '') return null;
        $pattern = $params[0] ?? '';
        if (!preg_match($pattern, (string)$value)) {
            return "The $field field format is invalid.";
        }
        return null;
    }

    private function validateEmail(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return "The $field field must be a valid email address.";
        }
        return null;
    }

    private function validateIn(string $field, mixed $value, array $params): ?string
    {
        if ($value === null || $value === '') return null;
        if (!in_array((string)$value, $params)) {
            return "The selected $field is invalid.";
        }
        return null;
    }
}
