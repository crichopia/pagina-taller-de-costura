<?php

// Consultas SQL para ingresos y gastos.

class Transaccion {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db =$db;
    }

    public function crear(array $datos): bool {$sql = "INSERT INTO transacciones (
                    tipo, descripcion, monto_original, moneda, tasa_cambio, monto_usd, fecha
                ) VALUES (
                    :tipo, :descripcion, :monto_original, :moneda, :tasa_cambio, :monto_usd, :fecha
                )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':tipo'           => $datos['tipo'],
            ':descripcion'    => $datos['descripcion'],
            ':monto_original' => $datos['monto_original'],
            ':moneda'         => $datos['moneda'],
            ':tasa_cambio'    => $datos['tasa_cambio'],
            ':monto_usd'      => $datos['monto_usd'],
            ':fecha'          => $datos['fecha']
        ]);
    }

    public function obtenerPorMes(int $mes, int $anio): array {$sql = "SELECT id, tipo, descripcion, monto_original, moneda, tasa_cambio, monto_usd, fecha
                FROM transacciones
                WHERE EXTRACT(MONTH FROM fecha) = :mes
                    AND EXTRACT(YEAR FROM fecha) = :anio
                ORDER BY fecha DESC, id DESC";

        $stmt =$this->db->prepare($sql);$stmt->execute([
            ':mes'  => $mes,
            ':anio' => $anio
        ]);

        return $stmt->fetchAll();
    }

    public function obtenerTotalesMes(int $mes, int $anio): array {$sql = "SELECT
                    COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto_usd ELSE 0 END), 0) AS total_ingresos_usd,
                    COALESCE(SUM(CASE WHEN tipo = 'gasto' THEN monto_usd ELSE 0 END), 0) AS total_gastos_usd
                FROM transacciones
                WHERE EXTRACT(MONTH FROM fecha) = :mes
                    AND EXTRACT(YEAR FROM fecha) = :anio";

        $stmt =$this->db->prepare($sql);$stmt->execute([
            ':mes'  => $mes,
            ':anio' => $anio
        ]);

        $totales =$stmt->fetch() ?: [
            'total_ingresos_usd' => 0,
            'total_gastos_usd'   => 0
        ];

        $ingresos = (float)$totales['total_ingresos_usd'];
        $gastos   = (float)$totales['total_gastos_usd'];

        return [
            'total_ingresos_usd' => $ingresos,
            'total_gastos_usd'   => $gastos,
            'balance_usd'        => $ingresos -$gastos
        ];
    }
}