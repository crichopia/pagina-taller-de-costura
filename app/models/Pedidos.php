<?php

class Pedido {
    private PDO $db;

// Dentro de la clase Pedido:
    public const TIPOS_VALIDOS = ['costura', 'taza', 'resina', 'dtf'];
    public const ESTADOS_VALIDOS = ['pendiente', 'en_proceso', 'listo', 'entregado', 'cancelado'];

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function obtenerClientesSelect(): array {
        $sql = "SELECT id, nombre, telefono
                FROM clientes
                ORDER BY nombre ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function listar(?string $estadoFiltro = null): array {
        if ($estadoFiltro !== null && in_array($estadoFiltro, self::ESTADOS_VALIDOS, true)) {
            $sql = "SELECT
                    p.id,
                    p.cliente_id,
                    COALESCE(c.nombre, p.nombre_cliente) AS nombre_cliente,
                    p.tipo_pedido,
                    p.detalles,
                    p.fecha_entrega,
                    p.estado,
                    p.moneda,
                    p.tasa_cambio,
                    p.monto_total,
                    p.monto_abonado,
                    (p.monto_total - p.monto_abonado) AS saldo_pendiente
                FROM pedidos p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                    WHERE p.estado = :estado
                    ORDER BY p.fecha_entrega ASC, p.id DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':estado' => $estadoFiltro]);
            return $stmt->fetchAll();
        }

        $sql = "SELECT
                    p.id,
                    p.cliente_id,
                    COALESCE(c.nombre, p.nombre_cliente) AS nombre_cliente,
                    p.tipo_pedido,
                    p.detalles,
                    p.fecha_entrega,
                    p.estado,
                    p.moneda,
                    p.tasa_cambio,
                    p.monto_total,
                    p.monto_abonado,
                    (p.monto_total - p.monto_abonado) AS saldo_pendiente
                FROM pedidos p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                ORDER BY p.fecha_entrega ASC, p.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function crear(array $datos): bool {
        $sql = "INSERT INTO pedidos (
                    cliente_id, nombre_cliente, tipo_pedido, detalles, fecha_entrega, estado,
                    moneda, tasa_cambio, monto_total, monto_abonado
                ) VALUES (
                    :cliente_id, :nombre_cliente, :tipo_pedido, :detalles, :fecha_entrega, :estado,
                    :moneda, :tasa_cambio, :monto_total, :monto_abonado
                )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':cliente_id'     => $datos['cliente_id'],
            ':nombre_cliente' => $datos['nombre_cliente'],
            ':tipo_pedido'    => $datos['tipo_pedido'],
            ':detalles'       => $datos['detalles'],
            ':fecha_entrega'  => $datos['fecha_entrega'],
            ':estado'         => $datos['estado'],
            ':moneda'         => $datos['moneda'],
            ':tasa_cambio'    => $datos['tasa_cambio'],
            ':monto_total'    => $datos['monto_total'],
            ':monto_abonado'  => $datos['monto_abonado']
        ]);
    }

    public function actualizarControl(int $id, string $estado, float $montoAbonado): bool {
        $sql = "UPDATE pedidos
                SET estado = :estado,
                    monto_abonado = :monto_abonado
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id'            => $id,
            ':estado'        => $estado,
            ':monto_abonado' => $montoAbonado
        ]);
    }

    public function obtenerMontoTotal(int $id): ?float {
        $sql = "SELECT monto_total FROM pedidos WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $valor = $stmt->fetchColumn();

        return $valor !== false ? (float) $valor : null;
    }

    public function eliminar(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM pedidos WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}