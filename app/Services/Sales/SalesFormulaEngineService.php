<?php

namespace App\Services\Sales;

/**
 * Safe arithmetic evaluator for quotation formulas.
 * Administrators supply expressions. PHP eval() is never used.
 * PHP 7.4 compatible.
 */
class SalesFormulaEngineService
{
    /** @var string[] */
    protected $functions = array('abs', 'min', 'max', 'round', 'ceil', 'floor', 'sqrt');

    /**
     * @param array<string,float|int|string> $variables
     * @param array<string,string> $units
     * @return array{value:float,unit:?string}
     */
    public function evaluateDetailed($expression, array $variables, array $units = array())
    {
        $expression = trim((string) $expression);
        if ($expression === '') {
            throw new \InvalidArgumentException('Formula expression is empty.');
        }
        if (strlen($expression) > 2000) {
            throw new \InvalidArgumentException('Formula expression is too long.');
        }
        $tokens = $this->tokenize($expression);
        if (count($tokens) > 500) {
            throw new \InvalidArgumentException('Formula expression is too complex.');
        }
        $state = array(
            'tokens' => $tokens,
            'pos' => 0,
            'variables' => $this->numericMap($variables),
            'units' => $units,
        );
        $result = $this->parseExpression($state);
        if ($state['pos'] < count($state['tokens'])) {
            throw new \InvalidArgumentException('Unexpected token in formula.');
        }
        if (!is_finite($result['value'])) {
            throw new \InvalidArgumentException('Formula result is not a finite number.');
        }
        return $result;
    }

    /**
     * @param array<string,float|int|string> $variables
     */
    public function evaluate($expression, array $variables, array $units = array())
    {
        $result = $this->evaluateDetailed($expression, $variables, $units);
        return (float) $result['value'];
    }

    /**
     * Run a formula set in dependency order.
     * Each formula: code, output, expression, version, unit, and optional input units.
     *
     * @param array<int,array<string,mixed>> $formulas
     * @param array<string,float|int|string> $inputs
     * @return array{outputs:array<string,float>,units:array<string,string>,steps:array<int,array<string,mixed>>,versions:array<string,int>}
     */
    public function run(array $formulas, array $inputs, array $inputUnits = array())
    {
        $nodes = array();
        foreach ($formulas as $formula) {
            if (!is_array($formula)) {
                throw new \InvalidArgumentException('Formula definition is invalid.');
            }
            $output = $this->ident((string) ($formula['output'] ?? $formula['code'] ?? ''));
            $code = trim((string) ($formula['code'] ?? $output));
            if ($code === '') {
                throw new \InvalidArgumentException('Formula code is required.');
            }
            if (isset($nodes[$output])) {
                throw new \InvalidArgumentException('Duplicate formula output: ' . $output);
            }
            $expression = (string) ($formula['expression'] ?? '');
            $deps = $this->dependencies($expression);
            $nodes[$output] = array(
                'code' => $code,
                'output' => $output,
                'expression' => $expression,
                'version' => (int) ($formula['version'] ?? $formula['version_no'] ?? 1),
                'unit' => trim((string) ($formula['unit'] ?? $formula['output_unit'] ?? '')),
                'deps' => $deps,
            );
        }

        $order = $this->order($nodes);
        $values = $this->numericMap($inputs);
        $units = $inputUnits;
        $steps = array();
        $versions = array();
        foreach ($order as $output) {
            $node = $nodes[$output];
            $detailed = $this->evaluateDetailed($node['expression'], $values, $units);
            if ($node['unit'] !== '') {
                if ($detailed['unit'] !== null && $detailed['unit'] !== '' && $detailed['unit'] !== $node['unit']) {
                    throw new \InvalidArgumentException(
                        'Formula ' . $node['code'] . ' declared unit ' . $node['unit'] . ' but the expression produced ' . $detailed['unit'] . '.'
                    );
                }
                $detailed['unit'] = $node['unit'];
            }
            $values[$output] = (float) $detailed['value'];
            if ($detailed['unit'] !== null && $detailed['unit'] !== '') {
                $units[$output] = (string) $detailed['unit'];
            }
            $versions[$node['code']] = $node['version'];
            $steps[] = array(
                'code' => $node['code'],
                'output' => $output,
                'expression' => $node['expression'],
                'version' => $node['version'],
                'value' => (float) $detailed['value'],
                'unit' => $detailed['unit'] ?: '',
            );
        }

        $outputs = array();
        foreach ($nodes as $output => $node) {
            $outputs[$output] = (float) $values[$output];
        }
        return array(
            'outputs' => $outputs,
            'units' => $units,
            'steps' => $steps,
            'versions' => $versions,
        );
    }

    /**
     * @return string[]
     */
    public function dependencies($expression)
    {
        $deps = array();
        try {
            $tokens = $this->tokenize((string) $expression);
        } catch (\InvalidArgumentException $e) {
            return array();
        }
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if ($tokens[$i]['type'] !== 'ident') {
                continue;
            }
            $name = $tokens[$i]['value'];
            $next = ($i + 1 < $count) ? $tokens[$i + 1]['type'] : '';
            if ($next === 'lparen') {
                continue;
            }
            $deps[$name] = $name;
        }
        return array_values($deps);
    }

    /**
     * @param array<string,array<string,mixed>> $nodes
     * @return string[]
     */
    protected function order(array $nodes)
    {
        $incoming = array();
        $graph = array();
        foreach ($nodes as $output => $node) {
            $incoming[$output] = 0;
            $graph[$output] = array();
        }
        foreach ($nodes as $output => $node) {
            foreach ($node['deps'] as $dep) {
                if (!isset($nodes[$dep])) {
                    continue;
                }
                $graph[$dep][] = $output;
                $incoming[$output]++;
            }
        }
        $ready = array();
        foreach ($incoming as $output => $count) {
            if ($count === 0) {
                $ready[] = $output;
            }
        }
        $sorted = array();
        while ($ready) {
            $current = array_shift($ready);
            $sorted[] = $current;
            foreach ($graph[$current] as $next) {
                $incoming[$next]--;
                if ($incoming[$next] === 0) {
                    $ready[] = $next;
                }
            }
        }
        if (count($sorted) !== count($nodes)) {
            throw new \InvalidArgumentException('Formula dependencies contain a cycle.');
        }
        return $sorted;
    }

    /**
     * @return array<int,array{type:string,value:string}>
     */
    protected function tokenize($expression)
    {
        $tokens = array();
        $length = strlen($expression);
        $i = 0;
        while ($i < $length) {
            $ch = $expression[$i];
            if ($ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r") {
                $i++;
                continue;
            }
            if (strpos('+-*/%(),', $ch) !== false) {
                $map = array(
                    '+' => 'plus', '-' => 'minus', '*' => 'star', '/' => 'slash',
                    '%' => 'percent', '(' => 'lparen', ')' => 'rparen', ',' => 'comma',
                );
                $tokens[] = array('type' => $map[$ch], 'value' => $ch);
                $i++;
                continue;
            }
            if (($ch >= '0' && $ch <= '9') || $ch === '.') {
                $start = $i;
                $dot = $ch === '.';
                $i++;
                while ($i < $length) {
                    $n = $expression[$i];
                    if ($n >= '0' && $n <= '9') {
                        $i++;
                        continue;
                    }
                    if ($n === '.' && !$dot) {
                        $dot = true;
                        $i++;
                        continue;
                    }
                    break;
                }
                $number = substr($expression, $start, $i - $start);
                if (!is_numeric($number)) {
                    throw new \InvalidArgumentException('Invalid number in formula.');
                }
                $tokens[] = array('type' => 'number', 'value' => $number);
                continue;
            }
            if (($ch >= 'A' && $ch <= 'Z') || ($ch >= 'a' && $ch <= 'z') || $ch === '_') {
                $start = $i;
                $i++;
                while ($i < $length) {
                    $n = $expression[$i];
                    if (($n >= 'A' && $n <= 'Z') || ($n >= 'a' && $n <= 'z') || ($n >= '0' && $n <= '9') || $n === '_') {
                        $i++;
                        continue;
                    }
                    break;
                }
                $tokens[] = array('type' => 'ident', 'value' => substr($expression, $start, $i - $start));
                continue;
            }
            throw new \InvalidArgumentException('Unsupported character in formula.');
        }
        return $tokens;
    }

    /**
     * @param array<string,mixed> $state
     * @return array{value:float,unit:?string}
     */
    protected function parseExpression(array &$state)
    {
        $left = $this->parseTerm($state);
        while ($this->is($state, 'plus') || $this->is($state, 'minus')) {
            $op = $this->take($state);
            $right = $this->parseTerm($state);
            $left = $this->combine($left, $right, $op['type']);
        }
        return $left;
    }

    /**
     * @param array<string,mixed> $state
     * @return array{value:float,unit:?string}
     */
    protected function parseTerm(array &$state)
    {
        $left = $this->parseFactor($state);
        while ($this->is($state, 'star') || $this->is($state, 'slash') || $this->is($state, 'percent')) {
            $op = $this->take($state);
            $right = $this->parseFactor($state);
            $left = $this->combine($left, $right, $op['type']);
        }
        return $left;
    }

    /**
     * @param array<string,mixed> $state
     * @return array{value:float,unit:?string}
     */
    protected function parseFactor(array &$state)
    {
        if ($this->is($state, 'plus') || $this->is($state, 'minus')) {
            $op = $this->take($state);
            $value = $this->parseFactor($state);
            if ($op['type'] === 'minus') {
                $value['value'] = -1 * (float) $value['value'];
            }
            return $value;
        }
        return $this->parsePrimary($state);
    }

    /**
     * @param array<string,mixed> $state
     * @return array{value:float,unit:?string}
     */
    protected function parsePrimary(array &$state)
    {
        if ($this->is($state, 'number')) {
            $token = $this->take($state);
            return array('value' => (float) $token['value'], 'unit' => null);
        }
        if ($this->is($state, 'ident')) {
            $token = $this->take($state);
            $name = strtolower($token['value']);
            if ($this->is($state, 'lparen')) {
                return $this->call($state, $name);
            }
            $original = $token['value'];
            if (!array_key_exists($original, $state['variables']) && !array_key_exists($name, $state['variables'])) {
                throw new \InvalidArgumentException('Unknown formula variable: ' . $original);
            }
            $key = array_key_exists($original, $state['variables']) ? $original : $name;
            $unit = isset($state['units'][$key]) ? (string) $state['units'][$key] : null;
            if ($unit === '') {
                $unit = null;
            }
            return array('value' => (float) $state['variables'][$key], 'unit' => $unit);
        }
        if ($this->is($state, 'lparen')) {
            $this->take($state);
            $value = $this->parseExpression($state);
            if (!$this->is($state, 'rparen')) {
                throw new \InvalidArgumentException('Formula is missing a closing parenthesis.');
            }
            $this->take($state);
            return $value;
        }
        throw new \InvalidArgumentException('Formula is incomplete.');
    }

    /**
     * @param array<string,mixed> $state
     * @return array{value:float,unit:?string}
     */
    protected function call(array &$state, $name)
    {
        if (!in_array($name, $this->functions, true)) {
            throw new \InvalidArgumentException('Function is not allowed: ' . $name);
        }
        $this->take($state);
        $args = array();
        if (!$this->is($state, 'rparen')) {
            $args[] = $this->parseExpression($state);
            while ($this->is($state, 'comma')) {
                $this->take($state);
                $args[] = $this->parseExpression($state);
            }
        }
        if (!$this->is($state, 'rparen')) {
            throw new \InvalidArgumentException('Function call is missing a closing parenthesis.');
        }
        $this->take($state);
        return $this->applyFunction($name, $args);
    }

    /**
     * @param array<int,array{value:float,unit:?string}> $args
     * @return array{value:float,unit:?string}
     */
    protected function applyFunction($name, array $args)
    {
        $count = count($args);
        if ($name === 'min' || $name === 'max') {
            if ($count < 1) {
                throw new \InvalidArgumentException($name . ' requires a value.');
            }
            $unit = $args[0]['unit'];
            $best = (float) $args[0]['value'];
            foreach ($args as $arg) {
                $this->assertSameUnit($unit, $arg['unit'], $name);
                $best = $name === 'min' ? min($best, (float) $arg['value']) : max($best, (float) $arg['value']);
                if ($unit === null && $arg['unit'] !== null) {
                    $unit = $arg['unit'];
                }
            }
            return array('value' => $best, 'unit' => $unit);
        }
        if ($count < 1) {
            throw new \InvalidArgumentException($name . ' requires a value.');
        }
        $value = (float) $args[0]['value'];
        $unit = $args[0]['unit'];
        if ($name === 'abs') {
            return array('value' => abs($value), 'unit' => $unit);
        }
        if ($name === 'sqrt') {
            if ($value < 0) {
                throw new \InvalidArgumentException('Square root of a negative number is not allowed.');
            }
            return array('value' => sqrt($value), 'unit' => null);
        }
        if ($name === 'ceil') {
            return array('value' => ceil($value), 'unit' => $unit);
        }
        if ($name === 'floor') {
            return array('value' => floor($value), 'unit' => $unit);
        }
        $digits = 0;
        if ($count > 1) {
            $digits = (int) round((float) $args[1]['value']);
        }
        if ($digits < 0 || $digits > 6) {
            throw new \InvalidArgumentException('round() digits must be between 0 and 6.');
        }
        return array('value' => round($value, $digits, PHP_ROUND_HALF_UP), 'unit' => $unit);
    }

    /**
     * @param array{value:float,unit:?string} $left
     * @param array{value:float,unit:?string} $right
     * @return array{value:float,unit:?string}
     */
    protected function combine(array $left, array $right, $op)
    {
        $a = (float) $left['value'];
        $b = (float) $right['value'];
        if ($op === 'plus' || $op === 'minus') {
            $this->assertSameUnit($left['unit'], $right['unit'], $op === 'plus' ? 'addition' : 'subtraction');
            $unit = $left['unit'] !== null ? $left['unit'] : $right['unit'];
            $value = $op === 'plus' ? ($a + $b) : ($a - $b);
            return array('value' => $value, 'unit' => $unit);
        }
        if ($op === 'star') {
            return array('value' => $a * $b, 'unit' => $this->combineRate($left['unit'], $right['unit'], 'multiply'));
        }
        if (abs($b) < 1.0e-12) {
            throw new \InvalidArgumentException('Division by zero in formula.');
        }
        if ($op === 'percent') {
            $this->assertSameUnit($left['unit'], $right['unit'], 'modulo');
            $unit = $left['unit'] !== null ? $left['unit'] : $right['unit'];
            return array('value' => fmod($a, $b), 'unit' => $unit);
        }
        return array('value' => $a / $b, 'unit' => $this->combineRate($left['unit'], $right['unit'], 'divide'));
    }

    /**
     * Currency rates must match the quantity unit. Geometry keeps its previous behaviour.
     * No mm-to-m or hour-to-machine-hour conversion is applied.
     *
     * @param string|null $left
     * @param string|null $right
     * @return string|null
     */
    public function assertCompatibleRate($rateUnit, $quantityUnit)
    {
        $this->combineRate($rateUnit, $quantityUnit, 'multiply');
    }

    /**
     * @param string|null $left
     * @param string|null $right
     * @return string|null
     */
    protected function combineRate($left, $right, $op)
    {
        $a = $this->ratePart($left);
        $b = $this->ratePart($right);
        if (!$a['money'] && !$b['money']) {
            return null;
        }
        if ($a['money'] && $b['money']) {
            throw new \InvalidArgumentException('Two currency rates cannot be combined. Conversion is not applied.');
        }
        $rate = $a['money'] ? $a : $b;
        $other = $a['money'] ? $b : $a;
        if ($op === 'divide' && $other['money']) {
            throw new \InvalidArgumentException('Dividing by a currency rate is not supported.');
        }
        if ($rate['per'] === '') {
            return 'INR';
        }
        if ($other['per'] === '') {
            return $rate['per'] === '' ? 'INR' : 'INR/' . $rate['per'];
        }
        if ($other['per'] !== $rate['per']) {
            throw new \InvalidArgumentException('Unit mismatch: rate is INR/' . $rate['per'] . ' and the quantity is ' . $other['per'] . '. Conversion is not applied.');
        }
        return 'INR';
    }

    /**
     * @param string|null $unit
     * @return array{money:bool,per:string}
     */
    protected function ratePart($unit)
    {
        $raw = strtolower(trim((string) $unit));
        if ($raw === '') {
            return array('money' => false, 'per' => '');
        }
        $money = strpos($raw, 'inr') !== false || strpos($raw, '₹') !== false || strpos($raw, 'rs') !== false;
        if (!$money) {
            return array('money' => false, 'per' => $raw);
        }
        $per = str_replace(array('₹', 'rs.', 'rs', 'inr', 'per', ' '), '', $raw);
        $per = ltrim($per, '/');
        return array('money' => true, 'per' => $per);
    }

    protected function assertSameUnit($left, $right, $where)
    {
        if ($left === null || $left === '' || $right === null || $right === '') {
            return;
        }
        if ((string) $left !== (string) $right) {
            throw new \InvalidArgumentException('Unit mismatch in ' . $where . ': ' . $left . ' and ' . $right . '.');
        }
    }

    /**
     * @param array<string,mixed> $state
     */
    protected function is(array $state, $type)
    {
        if ($state['pos'] >= count($state['tokens'])) {
            return false;
        }
        return $state['tokens'][$state['pos']]['type'] === $type;
    }

    /**
     * @param array<string,mixed> $state
     * @return array{type:string,value:string}
     */
    protected function take(array &$state)
    {
        if ($state['pos'] >= count($state['tokens'])) {
            throw new \InvalidArgumentException('Formula ended unexpectedly.');
        }
        $token = $state['tokens'][$state['pos']];
        $state['pos']++;
        return $token;
    }

    protected function ident($name)
    {
        $name = trim((string) $name);
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Formula output name is invalid.');
        }
        return $name;
    }

    /**
     * @param array<string,mixed> $variables
     * @return array<string,float>
     */
    protected function numericMap(array $variables)
    {
        $out = array();
        foreach ($variables as $key => $value) {
            if (is_array($value) || is_object($value)) {
                throw new \InvalidArgumentException('Formula variable ' . $key . ' must be numeric.');
            }
            if ($value === '' || $value === null) {
                throw new \InvalidArgumentException('Formula variable ' . $key . ' is missing.');
            }
            if (!is_numeric($value)) {
                throw new \InvalidArgumentException('Formula variable ' . $key . ' must be numeric.');
            }
            $out[(string) $key] = (float) $value;
        }
        return $out;
    }
}
