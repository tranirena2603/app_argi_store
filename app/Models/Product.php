<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\Upload;
use RuntimeException;

/**
 * Model Product: san pham vat tu nong nghiep, da don vi tinh, hoat chat, lich su gia va hinh anh
 */
class Product extends Model
{
    protected string $table = 'products';

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where[] = '(p.sku LIKE :q1 OR p.barcode LIKE :q2 OR p.name LIKE :q3 OR p.active_ingredient LIKE :q4 OR p.brand LIKE :q5)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
            $params['q5'] = $kw;
        }

        if (!empty($filters['category_id'])) {
            $catId = (int) $filters['category_id'];
            $where[] = '(p.category_id = :cat_id OR c.parent_id = :cat_parent_id)';
            $params['cat_id'] = $catId;
            $params['cat_parent_id'] = $catId;
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'p.status = :status';
            $params['status'] = $status;
        }

        $havingSql = '';
        if (!empty($filters['low_stock'])) {
            $havingSql = 'HAVING p.min_stock_level > 0 AND COALESCE(SUM(ws.quantity), 0) <= p.min_stock_level';
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM (
                        SELECT p.id
                        FROM products p
                        INNER JOIN product_categories c ON c.id = p.category_id
                        LEFT JOIN warehouse_stocks ws ON ws.product_id = p.id
                        WHERE {$whereSql}
                        GROUP BY p.id, p.min_stock_level
                        {$havingSql}
                     ) sub";

        $total = (int) $this->db->fetchColumn($countSql, $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT p.*,
                       c.name AS category_name,
                       u.name AS base_unit_name,
                       COALESCE(SUM(ws.quantity), 0) AS total_stock,
                       (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image,
                       (SELECT COUNT(*) FROM product_units pu WHERE pu.product_id = p.id AND pu.is_active = 1) AS unit_count
                FROM products p
                INNER JOIN product_categories c ON c.id = p.category_id
                INNER JOIN units u ON u.id = p.base_unit_id
                LEFT JOIN warehouse_stocks ws ON ws.product_id = p.id
                WHERE {$whereSql}
                GROUP BY p.id, c.name, u.name
                {$havingSql}
                ORDER BY p.status ASC, p.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $items = $this->db->fetchAll($sql, $params);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT p.*,
                       c.name AS category_name,
                       u.name AS base_unit_name,
                       u.code AS base_unit_code,
                       cr.full_name AS created_by_name
                FROM products p
                INNER JOIN product_categories c ON c.id = p.category_id
                INNER JOIN units u ON u.id = p.base_unit_id
                LEFT JOIN users cr ON cr.id = p.created_by
                WHERE p.id = :id
                LIMIT 1';

        $product = $this->db->fetchOne($sql, ['id' => $id]);
        if ($product === null) {
            return null;
        }

        $product['units'] = $this->db->fetchAll(
            'SELECT pu.*, u.code AS unit_code, u.name AS unit_name
             FROM product_units pu
             INNER JOIN units u ON u.id = pu.unit_id
             WHERE pu.product_id = :product_id
             ORDER BY pu.is_base_unit DESC, pu.conversion_rate ASC, pu.id ASC',
            ['product_id' => $id]
        );

        $product['images'] = $this->db->fetchAll(
            'SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order ASC, id ASC',
            ['product_id' => $id]
        );

        $product['price_history'] = $this->db->fetchAll(
            'SELECT pp.*, us.full_name AS changed_by_name, u.name AS unit_name
             FROM product_prices pp
             LEFT JOIN users us ON us.id = pp.changed_by
             LEFT JOIN product_units pu ON pu.id = pp.product_unit_id
             LEFT JOIN units u ON u.id = pu.unit_id
             WHERE pp.product_id = :product_id
             ORDER BY pp.effective_from DESC, pp.id DESC
             LIMIT 30',
            ['product_id' => $id]
        );

        $product['stocks'] = $this->db->fetchAll(
            'SELECT ws.quantity, w.name AS warehouse_name, w.code AS warehouse_code,
                    pb.batch_code, pb.manufacture_date, pb.expiry_date, pb.cost_price
             FROM warehouse_stocks ws
             INNER JOIN warehouses w ON w.id = ws.warehouse_id
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.product_id = :product_id AND ws.quantity > 0
             ORDER BY CASE WHEN pb.expiry_date IS NULL THEN 1 ELSE 0 END, pb.expiry_date ASC',
            ['product_id' => $id]
        );

        $product['total_stock'] = array_sum(array_map(static fn(array $s): float => (float) $s['quantity'], $product['stocks']));

        return $product;
    }

    public function existsBySku(string $sku, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE sku = :sku';
        $params = ['sku' => $sku];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function existsByBarcode(string $barcode, ?int $ignoreProductId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE barcode = :barcode';
        $params = ['barcode' => $barcode];
        if ($ignoreProductId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreProductId;
        }
        if ((int) $this->db->fetchColumn($sql, $params) > 0) {
            return true;
        }

        $sqlPu = 'SELECT COUNT(*) FROM product_units WHERE barcode = :barcode';
        $paramsPu = ['barcode' => $barcode];
        if ($ignoreProductId !== null) {
            $sqlPu .= ' AND product_id <> :product_id';
            $paramsPu['product_id'] = $ignoreProductId;
        }
        return (int) $this->db->fetchColumn($sqlPu, $paramsPu) > 0;
    }

    public function createProduct(array $data, array $extraUnits, ?array $imageFile, int $userId): int
    {
        return (int) $this->db->transaction(function () use ($data, $extraUnits, $imageFile, $userId): int {
            $productId = $this->insert($data);

            $baseUnitId = (int) $data['base_unit_id'];
            $hasDefaultPurchase = false;
            $hasDefaultSale = false;

            foreach ($extraUnits as $eu) {
                if (!empty($eu['is_default_purchase'])) {
                    $hasDefaultPurchase = true;
                }
                if (!empty($eu['is_default_sale'])) {
                    $hasDefaultSale = true;
                }
            }

            $this->db->execute(
                'INSERT INTO product_units (product_id, unit_id, conversion_rate, barcode, sale_price, is_base_unit, is_default_purchase, is_default_sale, is_active)
                 VALUES (:product_id, :unit_id, 1.0000, :barcode, :sale_price, 1, :is_default_purchase, :is_default_sale, 1)',
                [
                    'product_id' => $productId,
                    'unit_id' => $baseUnitId,
                    'barcode' => $data['barcode'],
                    'sale_price' => $data['retail_price'],
                    'is_default_purchase' => $hasDefaultPurchase ? 0 : 1,
                    'is_default_sale' => $hasDefaultSale ? 0 : 1,
                ]
            );

            $usedUnitIds = [$baseUnitId];
            foreach ($extraUnits as $eu) {
                $uId = (int) ($eu['unit_id'] ?? 0);
                $rate = (float) ($eu['conversion_rate'] ?? 0);
                if ($uId <= 0 || $rate <= 0 || in_array($uId, $usedUnitIds, true)) {
                    continue;
                }
                $usedUnitIds[] = $uId;

                $uBarcode = trim((string) ($eu['barcode'] ?? ''));
                $this->db->execute(
                    'INSERT INTO product_units (product_id, unit_id, conversion_rate, barcode, sale_price, is_base_unit, is_default_purchase, is_default_sale, is_active)
                     VALUES (:product_id, :unit_id, :conversion_rate, :barcode, :sale_price, 0, :is_default_purchase, :is_default_sale, 1)',
                    [
                        'product_id' => $productId,
                        'unit_id' => $uId,
                        'conversion_rate' => $rate,
                        'barcode' => $uBarcode !== '' ? $uBarcode : null,
                        'sale_price' => (float) ($eu['sale_price'] ?? 0),
                        'is_default_purchase' => !empty($eu['is_default_purchase']) ? 1 : 0,
                        'is_default_sale' => !empty($eu['is_default_sale']) ? 1 : 0,
                    ]
                );
            }

            if ((float) $data['cost_price'] > 0) {
                $this->recordPriceChange($productId, null, 'cost', 0.00, (float) $data['cost_price'], 'Khởi tạo giá nhập ban đầu', $userId);
            }
            if ((float) $data['retail_price'] > 0) {
                $this->recordPriceChange($productId, null, 'retail', 0.00, (float) $data['retail_price'], 'Khởi tạo giá bán ban đầu', $userId);
            }

            if ($imageFile !== null && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $imagePath = Upload::uploadImage($imageFile, 'products');
                $this->db->execute(
                    'INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (:product_id, :image_path, 1, 0)',
                    ['product_id' => $productId, 'image_path' => $imagePath]
                );
            }

            AuditLogger::log('create', 'products', $productId, null, $data, $userId);
            return $productId;
        });
    }

    public function updateProduct(int $id, array $data, array $extraUnits, ?array $imageFile, int $userId, string $priceReason = ''): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new RuntimeException('Không tìm thấy sản phẩm cần cập nhật.');
        }

        $reason = trim($priceReason) !== '' ? trim($priceReason) : 'Cập nhật thông tin sản phẩm';

        $this->db->transaction(function () use ($id, $existing, $data, $extraUnits, $imageFile, $userId, $reason): void {
            if ((float) $existing['cost_price'] !== (float) $data['cost_price']) {
                $this->recordPriceChange($id, null, 'cost', (float) $existing['cost_price'], (float) $data['cost_price'], $reason, $userId);
            }
            if ((float) $existing['retail_price'] !== (float) $data['retail_price']) {
                $this->recordPriceChange($id, null, 'retail', (float) $existing['retail_price'], (float) $data['retail_price'], $reason, $userId);
            }

            $this->updateById($id, $data);

            // Dong bo don vi co ban trong product_units
            $baseUnitId = (int) $data['base_unit_id'];
            $hasDefaultPurchase = false;
            $hasDefaultSale = false;
            foreach ($extraUnits as $eu) {
                if (!empty($eu['is_default_purchase'])) {
                    $hasDefaultPurchase = true;
                }
                if (!empty($eu['is_default_sale'])) {
                    $hasDefaultSale = true;
                }
            }

            $existingUnits = $this->db->fetchAll('SELECT * FROM product_units WHERE product_id = :pid', ['pid' => $id]);
            $existingByUnitId = [];
            foreach ($existingUnits as $row) {
                $existingByUnitId[(int) $row['unit_id']] = $row;
            }

            // Reset co is_base_unit truoc khi gan lai
            $this->db->execute('UPDATE product_units SET is_base_unit = 0 WHERE product_id = :pid', ['pid' => $id]);

            if (isset($existingByUnitId[$baseUnitId])) {
                $this->db->execute(
                    'UPDATE product_units
                     SET conversion_rate = 1.0000, barcode = :barcode, sale_price = :sale_price,
                         is_base_unit = 1, is_default_purchase = :def_p, is_default_sale = :def_s, is_active = 1
                     WHERE id = :id',
                    [
                        'barcode' => $data['barcode'],
                        'sale_price' => $data['retail_price'],
                        'def_p' => $hasDefaultPurchase ? 0 : 1,
                        'def_s' => $hasDefaultSale ? 0 : 1,
                        'id' => (int) $existingByUnitId[$baseUnitId]['id'],
                    ]
                );
            } else {
                $this->db->execute(
                    'INSERT INTO product_units (product_id, unit_id, conversion_rate, barcode, sale_price, is_base_unit, is_default_purchase, is_default_sale, is_active)
                     VALUES (:product_id, :unit_id, 1.0000, :barcode, :sale_price, 1, :def_p, :def_s, 1)',
                    [
                        'product_id' => $id,
                        'unit_id' => $baseUnitId,
                        'barcode' => $data['barcode'],
                        'sale_price' => $data['retail_price'],
                        'def_p' => $hasDefaultPurchase ? 0 : 1,
                        'def_s' => $hasDefaultSale ? 0 : 1,
                    ]
                );
            }

            $keptUnitIds = [$baseUnitId];
            foreach ($extraUnits as $eu) {
                $uId = (int) ($eu['unit_id'] ?? 0);
                $rate = (float) ($eu['conversion_rate'] ?? 0);
                if ($uId <= 0 || $rate <= 0 || in_array($uId, $keptUnitIds, true)) {
                    continue;
                }
                $keptUnitIds[] = $uId;

                $uBarcode = trim((string) ($eu['barcode'] ?? ''));
                $salePrice = (float) ($eu['sale_price'] ?? 0);
                $defP = !empty($eu['is_default_purchase']) ? 1 : 0;
                $defS = !empty($eu['is_default_sale']) ? 1 : 0;

                if (isset($existingByUnitId[$uId])) {
                    $puRow = $existingByUnitId[$uId];
                    $puId = (int) $puRow['id'];
                    if ((float) $puRow['sale_price'] !== $salePrice) {
                        $this->recordPriceChange($id, $puId, 'retail', (float) $puRow['sale_price'], $salePrice, $reason, $userId);
                    }
                    $this->db->execute(
                        'UPDATE product_units
                         SET conversion_rate = :rate, barcode = :barcode, sale_price = :sale_price,
                             is_base_unit = 0, is_default_purchase = :def_p, is_default_sale = :def_s, is_active = 1
                         WHERE id = :id',
                        [
                            'rate' => $rate,
                            'barcode' => $uBarcode !== '' ? $uBarcode : null,
                            'sale_price' => $salePrice,
                            'def_p' => $defP,
                            'def_s' => $defS,
                            'id' => $puId,
                        ]
                    );
                } else {
                    $this->db->execute(
                        'INSERT INTO product_units (product_id, unit_id, conversion_rate, barcode, sale_price, is_base_unit, is_default_purchase, is_default_sale, is_active)
                         VALUES (:product_id, :unit_id, :rate, :barcode, :sale_price, 0, :def_p, :def_s, 1)',
                        [
                            'product_id' => $id,
                            'unit_id' => $uId,
                            'rate' => $rate,
                            'barcode' => $uBarcode !== '' ? $uBarcode : null,
                            'sale_price' => $salePrice,
                            'def_p' => $defP,
                            'def_s' => $defS,
                        ]
                    );
                }
            }

            // Ngung kich hoat cac DVT phu da bi go bo
            foreach ($existingByUnitId as $uId => $puRow) {
                if (!in_array($uId, $keptUnitIds, true)) {
                    $this->db->execute('DELETE FROM product_units WHERE id = :id', ['id' => (int) $puRow['id']]);
                }
            }

            if ($imageFile !== null && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $imagePath = Upload::uploadImage($imageFile, 'products');
                $hasPrimary = (int) $this->db->fetchColumn(
                    'SELECT COUNT(*) FROM product_images WHERE product_id = :pid AND is_primary = 1',
                    ['pid' => $id]
                ) > 0;
                $this->db->execute(
                    'INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (:pid, :path, :primary, 0)',
                    ['pid' => $id, 'path' => $imagePath, 'primary' => $hasPrimary ? 0 : 1]
                );
            }

            AuditLogger::log('update', 'products', $id, $existing, $data, $userId);
        });
    }

    public function deleteImage(int $productId, int $imageId): void
    {
        $img = $this->db->fetchOne(
            'SELECT * FROM product_images WHERE id = :id AND product_id = :pid LIMIT 1',
            ['id' => $imageId, 'pid' => $productId]
        );
        if ($img === null) {
            return;
        }

        $this->db->execute('DELETE FROM product_images WHERE id = :id', ['id' => $imageId]);
        Upload::deleteFile($img['image_path']);

        if ((int) $img['is_primary'] === 1) {
            $nextId = $this->db->fetchColumn(
                'SELECT id FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC LIMIT 1',
                ['pid' => $productId]
            );
            if ($nextId) {
                $this->db->execute('UPDATE product_images SET is_primary = 1 WHERE id = :id', ['id' => (int) $nextId]);
            }
        }
    }

    private function recordPriceChange(
        int $productId,
        ?int $productUnitId,
        string $priceType,
        float $oldPrice,
        float $newPrice,
        string $reason,
        int $userId
    ): void {
        $this->db->execute(
            'INSERT INTO product_prices (product_id, product_unit_id, price_type, old_price, new_price, reason, changed_by)
             VALUES (:product_id, :product_unit_id, :price_type, :old_price, :new_price, :reason, :changed_by)',
            [
                'product_id' => $productId,
                'product_unit_id' => $productUnitId,
                'price_type' => $priceType,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'reason' => $reason,
                'changed_by' => $userId,
            ]
        );
    }
}
