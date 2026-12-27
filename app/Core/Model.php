<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected PDO $db;
    protected string $table = '';

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Escapes LIKE wildcards (\, %, _) and clamps length to prevent wildcard query DoS.
     */
    protected function escapeLike(string $term, int $maxLen = 80): string
    {
        $trimmed = trim($term);
        if (function_exists('mb_substr')) {
            $trimmed = mb_substr($trimmed, 0, $maxLen, 'UTF-8');
        } else {
            $trimmed = substr($trimmed, 0, $maxLen);
        }
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $trimmed);
        return '%' . $escaped . '%';
    }

    public function paginate(string $baseSql, string $countSql, array $params = [], int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $totalRow = $this->fetchOne($countSql, $params);
        $total = (int)($totalRow['total'] ?? 0);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $safePage = min($page, $totalPages);
        $offset = ($safePage - 1) * $perPage;

        $stmt = $this->db->prepare("{$baseSql} LIMIT :__limit OFFSET :__offset");
        foreach ($params as $key => $val) {
            $paramName = str_starts_with((string)$key, ':') ? (string)$key : ':' . $key;
            $stmt->bindValue($paramName, $val);
        }
        $stmt->bindValue(':__limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':__offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'page'        => $safePage,
            'per_page'    => $perPage,
            'total_items' => $total,
            'total_pages' => $totalPages,
        ];
    }
}
