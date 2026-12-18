<?php

declare(strict_types=1);

namespace Bungalows\Models;

use PDO;
use RuntimeException;

abstract class BaseModel
{
    protected string $table;
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if (!isset($this->table) || $this->table === '') {
            throw new RuntimeException('Le nom de la table du modèle est obligatoire.');
        }

        $this->pdo = $pdo ?? \Flight::app()->get('db');
        if (!$this->pdo instanceof PDO) {
            throw new RuntimeException('La connexion PDO n\'est pas disponible.');
        }
    }

    public function getAll(string $orderBy = 'id', string $direction = 'ASC'): array
    {
        $this->assertColumn($orderBy);
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $statement = $this->pdo->prepare(
            "SELECT * FROM \"{$this->table}\" ORDER BY \"{$orderBy}\" {$direction}"
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findAll(string $orderBy = 'id', string $direction = 'ASC'): array
    {
        return $this->getAll($orderBy, $direction);
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM \"{$this->table}\" WHERE \"id\" = :id"
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function getById(int $id): ?array
    {
        return $this->find($id);
    }

    public function findBy(string $column, mixed $value): array
    {
        $this->assertColumn($column);

        $statement = $this->pdo->prepare(
            "SELECT * FROM \"{$this->table}\" WHERE \"{$column}\" = :value"
        );
        $statement->execute(['value' => $value]);

        return $statement->fetchAll();
    }

    public function findOneBy(string $column, mixed $value): ?array
    {
        $rows = $this->findBy($column, $value);
        return $rows[0] ?? null;
    }

    public function create(array $data): int
    {
        $data = $this->filterColumns($data);
        if ($data === []) {
            throw new RuntimeException('Aucune donnée valide à insérer.');
        }

        $columns = array_keys($data);
        $quotedColumns = array_map(static fn(string $column): string => "\"{$column}\"", $columns);
        $placeholders = array_map(static fn(string $column): string => ":{$column}", $columns);

        $statement = $this->pdo->prepare(
            'INSERT INTO "' . $this->table . '" (' . implode(', ', $quotedColumns) . ')'
            . ' VALUES (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->filterColumns($data);
        unset($data['id']);
        if ($data === []) {
            throw new RuntimeException('Aucune donnée valide à mettre à jour.');
        }

        $assignments = [];
        foreach (array_keys($data) as $column) {
            $assignments[] = "\"{$column}\" = :{$column}";
        }
        $data['id'] = $id;

        $statement = $this->pdo->prepare(
            'UPDATE "' . $this->table . '" SET ' . implode(', ', $assignments)
            . ' WHERE "id" = :id'
        );

        return $statement->execute($data);
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare(
            "DELETE FROM \"{$this->table}\" WHERE \"id\" = :id"
        );

        return $statement->execute(['id' => $id]);
    }

    protected function filterColumns(array $data): array
    {
        $columns = $this->getColumns();
        $filtered = [];

        foreach ($data as $column => $value) {
            if (!is_string($column) || !in_array($column, $columns, true)) {
                continue;
            }
            $filtered[$column] = $value;
        }

        return $filtered;
    }

    protected function assertColumn(string $column): void
    {
        if (!in_array($column, $this->getColumns(), true)) {
            throw new RuntimeException("Colonne inconnue '{$column}' pour la table {$this->table}.");
        }
    }

    protected function getColumns(): array
    {
        $statement = $this->pdo->query("PRAGMA table_info(\"{$this->table}\")");
        $columns = [];

        foreach ($statement->fetchAll() as $column) {
            $columns[] = $column['name'];
        }

        return $columns;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }
}
