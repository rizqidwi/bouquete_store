<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ProductModel extends Model
{
    protected string $table = 'products';

    public function allActive(): array
    {
        return $this->fetchAll('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC');
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM products ORDER BY id ASC');
    }

    public function findByCode(string $code): ?array
    {
        return $this->fetchOne('SELECT * FROM products WHERE code = :code', ['code' => $code]);
    }
}
