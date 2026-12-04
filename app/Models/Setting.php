<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Setting: doc cau hinh he thong va thong tin cua hang
 */
class Setting extends Model
{
    protected string $table = 'settings';

    public function getAllMap(): array
    {
        $rows = $this->db->fetchAll('SELECT setting_key, setting_value FROM settings');
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public function getValue(string $key, $default = null)
    {
        $val = $this->db->fetchColumn(
            'SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1',
            ['key' => $key]
        );

        return ($val === false || $val === null) ? $default : $val;
    }

    public function getStore(int $storeId = 1): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM stores WHERE id = :id LIMIT 1',
            ['id' => $storeId]
        );
    }
}
