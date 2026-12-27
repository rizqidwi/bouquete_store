<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class StoreSetupModel extends Model
{
    protected string $table = 'store_settings';

    public function getSetup(): array
    {
        return $this->fetchOne('SELECT * FROM store_settings WHERE id = 1') ?? [];
    }

    public function getDpTiers(): array
    {
        return $this->fetchAll('SELECT * FROM dp_tiers ORDER BY sort_order ASC, min_total ASC');
    }

    public function saveSetup(array $data): void
    {
        $this->execute(
            'UPDATE store_settings SET
                store_name = :store_name,
                tagline = :tagline,
                address = :address,
                whatsapp_number = :whatsapp_number,
                open_hours = :open_hours,
                theme_primary_hex = :theme_primary_hex,
                theme_bg_hex = :theme_bg_hex,
                theme_card_hex = :theme_card_hex,
                theme_auto_card = :theme_auto_card,
                paper_width_mm = :paper_width_mm,
                receipt_footer = :receipt_footer,
                show_logo_on_receipt = :show_logo_on_receipt
             WHERE id = 1',
            [
                'store_name'           => $data['store_name'] ?? 'Bloom & Craft Atelier',
                'tagline'              => $data['tagline'] ?? '',
                'address'              => $data['address'] ?? '',
                'whatsapp_number'      => $data['whatsapp_number'] ?? '',
                'open_hours'           => $data['open_hours'] ?? '',
                'theme_primary_hex'    => $data['theme_primary_hex'] ?? '#B05063',
                'theme_bg_hex'         => $data['theme_bg_hex'] ?? '#FAF7F2',
                'theme_card_hex'       => $data['theme_card_hex'] ?? '#FFFDFB',
                'theme_auto_card'      => !empty($data['theme_auto_card']) ? 1 : 0,
                'paper_width_mm'       => (int)($data['paper_width_mm'] ?? 58),
                'receipt_footer'       => $data['receipt_footer'] ?? '',
                'show_logo_on_receipt' => !empty($data['show_logo_on_receipt']) ? 1 : 0,
            ]
        );
    }
}
