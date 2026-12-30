<?php

namespace App\Support;

use RuntimeException;

/**
 * Pure-PHP arithmetic expression evaluator without eval().
 *
 * Supports numeric literals, +, -, *, /, unary +/-, parentheses, and
 * explicit {variable} substitutions supplied by the caller.
 */
final class SafeFormulaEvaluator
{
    /** @var array<int, array{type: string, value: string}> */
    private array $tokens = [];

    private int $pos = 0;

    /**
     * Evaluate an arithmetic expression safely.
     *
     * Returns 0.0 for empty, invalid, or unsafe expressions, as well as
     * division by zero or non-finite results.
     *
     * @param  array<string, int|float|string|null>  $variables
     */
    public static function evaluate(string $expression, array $variables = []): float
    {
        $expr = trim($expression);

        if ($expr === '') {
            return 0.0;
        }

        // Substitute only explicitly provided {key} placeholders.
        $expr = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function (array $matches) use ($variables): string {
            $key = $matches[1];

            if (! array_key_exists($key, $variables)) {
                return $matches[0];
            }

            $value = $variables[$key];

            if (! is_numeric($value)) {
                return '0';
            }

            return self::formatNumber((float) $value);
        }, $expr) ?? '';

        // Strictly reject any character outside digits, decimal point, whitespace, operators, and parentheses.
        if ($expr === '' || preg_match('/[^0-9+\-*\/().\s]/', $expr) === 1) {
            return 0.0;
        }

        try {
            $evaluator = new self;
            $evaluator->tokens = $evaluator->tokenize($expr);
            $evaluator->pos = 0;

            if ($evaluator->tokens === []) {
                return 0.0;
            }

            $result = $evaluator->parseExpression();

            if ($evaluator->pos !== count($evaluator->tokens)) {
                return 0.0;
            }

            return is_finite($result) ? $result : 0.0;
        } catch (RuntimeException) {
            return 0.0;
        }
    }

    private static function formatNumber(float $value): string
    {
        if (! is_finite($value)) {
            return '0';
        }

        $formatted = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');

        return ($formatted === '' || $formatted === '-0') ? '0' : $formatted;
    }

    /**
     * @return array<int, array{type: string, value: string}>
     */
    private function tokenize(string $expr): array
    {
        $tokens = [];
        $length = strlen($expr);
        $i = 0;

        while ($i < $length) {
            $char = $expr[$i];

            if (ctype_space($char)) {
                $i++;

                continue;
            }

            if (ctype_digit($char) || $char === '.') {
                $start = $i;
                $hasDot = false;

                while ($i < $length && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                    if ($expr[$i] === '.') {
                        if ($hasDot) {
                            throw new RuntimeException('Invalid number literal.');
                        }
                        $hasDot = true;
                    }
                    $i++;
                }

                $number = substr($expr, $start, $i - $start);

                if ($number === '.' || ! is_numeric($number)) {
                    throw new RuntimeException('Invalid number literal.');
                }

                $tokens[] = ['type' => 'NUMBER', 'value' => $number];

                continue;
            }

            if (in_array($char, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = ['type' => $char, 'value' => $char];
                $i++;

                continue;
            }

            throw new RuntimeException('Unexpected character.');
        }

        return $tokens;
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function consume(): array
    {
        $token = $this->tokens[$this->pos] ?? null;

        if ($token === null) {
            throw new RuntimeException('Unexpected end of expression.');
        }

        $this->pos++;

        return $token;
    }

    private function parseExpression(): float
    {
        $value = $this->parseTerm();

        while (($token = $this->peek()) !== null && in_array($token['type'], ['+', '-'], true)) {
            $this->consume();
            $rhs = $this->parseTerm();
            $value = $token['type'] === '+' ? $value + $rhs : $value - $rhs;
        }

        return $value;
    }

    private function parseTerm(): float
    {
        $value = $this->parseFactor();

        while (($token = $this->peek()) !== null && in_array($token['type'], ['*', '/'], true)) {
            $this->consume();
            $rhs = $this->parseFactor();

            if ($token['type'] === '/') {
                if ($rhs == 0.0) {
                    throw new RuntimeException('Division by zero.');
                }
                $value /= $rhs;
            } else {
                $value *= $rhs;
            }
        }

        return $value;
    }

    private function parseFactor(): float
    {
        $token = $this->peek();

        if ($token === null) {
            throw new RuntimeException('Unexpected end of expression.');
        }

        if ($token['type'] === '+') {
            $this->consume();

            return $this->parseFactor();
        }

        if ($token['type'] === '-') {
            $this->consume();

            return -$this->parseFactor();
        }

        if ($token['type'] === 'NUMBER') {
            $this->consume();

            return (float) $token['value'];
        }

        if ($token['type'] === '(') {
            $this->consume();
            $value = $this->parseExpression();
            $closing = $this->consume();

            if ($closing['type'] !== ')') {
                throw new RuntimeException('Unbalanced parentheses.');
            }

            return $value;
        }

        throw new RuntimeException('Unexpected token.');
    }
}
