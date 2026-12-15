<?php

if (!defined('ACCESO_PERMITIDO') || ACCESO_PERMITIDO !== true) {
    http_response_code(403);
    exit('Acceso directo no permitido.');
}

class CalculadoraFinanciera
{
    private float $montoBase;
    private float $tasaAnual;
    private int $plazoMeses;

    public function __construct(float $monto, float $tasa, int $plazo)
    {
        if (!is_finite($monto) || !is_finite($tasa)
            || $monto <= 0 || $tasa <= 0 || $plazo <= 0) {
            throw new InvalidArgumentException('El monto, la tasa y el plazo deben ser mayores que cero y finitos.');
        }

        $this->montoBase = $monto;
        $this->tasaAnual = $tasa;
        $this->plazoMeses = $plazo;
    }

    public function getMontoBase(): float
    {
        return $this->montoBase;
    }

    public function getTasaAnual(): float
    {
        return $this->tasaAnual;
    }

    public function getPlazoMeses(): int
    {
        return $this->plazoMeses;
    }

    public function calcularCuotaMensual(): float
    {
        return $this->calcularCuotaParaPlazo($this->plazoMeses);
    }

    private function calcularCuotaParaPlazo(int $plazo): float
    {
        $tasaMensual = $this->tasaAnual / 1200;

        // Monto * r / (1 - (1 + r)^(-n)), equivalente a la formula francesa.
        // log1p y expm1 conservan precision cuando la tasa mensual es pequena.
        $denominador = -expm1(-$plazo * log1p($tasaMensual));
        $cuota = $denominador === 0.0
            ? $this->montoBase / $plazo
            : $this->montoBase * ($tasaMensual / $denominador);

        if (!is_finite($cuota)) {
            throw new OverflowException('La cuota excede el rango numerico permitido.');
        }

        return $cuota;
    }

    public function __call(string $name, array $arguments): float
    {
        if ($name !== 'calcularInteresTotal') {
            throw new BadMethodCallException("El metodo '$name' no existe en CalculadoraFinanciera.");
        }

        if (count($arguments) > 1) {
            throw new InvalidArgumentException('calcularInteresTotal admite como maximo un argumento.');
        }

        $mesesExtra = count($arguments) === 0 ? 0 : array_values($arguments)[0];
        if (!is_int($mesesExtra) || $mesesExtra < 0
            || $mesesExtra > PHP_INT_MAX - $this->plazoMeses) {
            throw new InvalidArgumentException('Los meses extra deben ser un entero no negativo dentro del rango permitido.');
        }

        $plazoEfectivo = $this->plazoMeses + $mesesExtra;
        $cuota = $this->calcularCuotaParaPlazo($plazoEfectivo);
        $interesTotal = $cuota * $plazoEfectivo - $this->montoBase;

        if (!is_finite($interesTotal)) {
            throw new OverflowException('El interes total excede el rango numerico permitido.');
        }

        return $interesTotal;
    }
}
