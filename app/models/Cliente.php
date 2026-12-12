<?php

class Cliente {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function listarTodos(): array {
        $sql = "SELECT
                    c.id,
                    c.nombre,
                    c.telefono,
                    c.notas,
                    c.creado_en,
                    COUNT(m.id) AS total_medidas
                FROM clientes c
                LEFT JOIN medidas_cliente m ON m.cliente_id = c.id
                GROUP BY c.id, c.nombre, c.telefono, c.notas, c.creado_en
                ORDER BY c.nombre ASC, c.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function crear(array $datos): int|false {
        $sql = "INSERT INTO clientes (nombre, telefono, notas)
                VALUES (:nombre, :telefono, :notas)
                RETURNING id";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':nombre'   => $datos['nombre'],
            ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            ':notas'    => $datos['notas'] !== '' ? $datos['notas'] : null
        ]);

        if (!$ok) {
            return false;
        }

        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : false;
    }

    public function obtenerPorId(int $id): array|false {
        $sql = "SELECT id, nombre, telefono, notas, creado_en
                FROM clientes
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function eliminarCliente(int $clienteId): bool {
        $this->db->beginTransaction();

        try {
            $stmtMedidas = $this->db->prepare(
                "DELETE FROM medidas_cliente WHERE cliente_id = :id"
            );
            $stmtMedidas->execute([':id' => $clienteId]);

            $stmtCliente = $this->db->prepare(
                "DELETE FROM clientes WHERE id = :id"
            );
            $stmtCliente->execute([':id' => $clienteId]);

            if ($stmtCliente->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerMedidas(int $clienteId): array {
        $sql = "SELECT id, cliente_id, nombre_medida, valor, unidad, actualizado_en
                FROM medidas_cliente
                WHERE cliente_id = :cliente_id
                ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cliente_id' => $clienteId]);
        return $stmt->fetchAll();
    }

    public function agregarMedidas(int $clienteId, array $medidas): bool {
        if (empty($medidas)) {
            return false;
        }

        $sql = "INSERT INTO medidas_cliente (cliente_id, nombre_medida, valor, unidad)
                VALUES (:cliente_id, :nombre_medida, :valor, :unidad)";

        $stmt = $this->db->prepare($sql);

        try {
            $this->db->beginTransaction();

            foreach ($medidas as $medida) {
                $stmt->execute([
                    ':cliente_id'    => $clienteId,
                    ':nombre_medida' => $medida['nombre_medida'],
                    ':valor'         => $medida['valor'],
                    ':unidad'        => $medida['unidad'] ?? 'cm'
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function eliminarMedida(int $medidaId, int $clienteId): bool {
        $sql = "DELETE FROM medidas_cliente
                WHERE id = :id AND cliente_id = :cliente_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'         => $medidaId,
            ':cliente_id' => $clienteId
        ]);
    }
}