<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class AdminUserModel extends Model
{
    protected string $table = 'admin_users';

    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM admin_users WHERE username = :u AND is_active = 1 LIMIT 1',
            ['u' => trim($username)]
        );
    }
}
