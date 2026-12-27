<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CashTransactionModel extends Model
{
    protected string $table = 'cash_transactions';

    public function paginateByMonth(string $ym, int $page = 1, int $perPage = 10): array
    {
        return $this->paginate(
            'SELECT * FROM cash_transactions WHERE SUBSTR(tx_date, 1, 7) = :ym ORDER BY tx_date DESC, id DESC',
            'SELECT COUNT(*) AS total FROM cash_transactions WHERE SUBSTR(tx_date, 1, 7) = :ym',
            ['ym' => $ym],
            $page,
            $perPage
        );
    }
}
