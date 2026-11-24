<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Rfq extends Model
{
    protected string $table = 'rfqs';

    public function getOpenPool(array $filters = []): array
    {
        $clauses = ["r.status = 'published'", "r.access_type = 'public_pool'", "r.expires_at >= CURDATE()"];
        $params = [];

        if (!empty($filters['q'])) {
            $clauses[] = "(r.title LIKE ? OR r.technical_specifications LIKE ?)";
            $q = '%' . trim($filters['q']) . '%';
            array_push($params, $q, $q);
        }

        if (!empty($filters['category_id'])) {
            $clauses[] = "r.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        if (!empty($filters['incoterm'])) {
            $clauses[] = "r.incoterm = ?";
            $params[] = $filters['incoterm'];
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT r.*, c.name as company_name, c.country_code as buyer_country, c.verification_badge,
                       cat.name as category_name, cat.sector,
                       (SELECT COUNT(*) FROM quotations q WHERE q.rfq_id = r.id) as quote_count
                FROM {$this->table} r
                INNER JOIN companies c ON c.id = r.company_id
                INNER JOIN categories cat ON cat.id = r.category_id
                WHERE {$whereSql}
                ORDER BY r.id DESC";

        $results = Database::fetchAll($sql, $params);

        // Apply confidentiality mask
        foreach ($results as &$r) {
            if ($r['is_confidential']) {
                $r['display_company_name'] = 'Confidential Enterprise Buyer (' . $r['destination_country'] . ')';
                $r['is_masked'] = true;
            } else {
                $r['display_company_name'] = $r['company_name'];
                $r['is_masked'] = false;
            }
        }

        return $results;
    }

    public function findBySlugWithQuotes(string $slug): ?array
    {
        $rfq = Database::fetchOne(
            "SELECT r.*, c.name as company_name, c.country_code as buyer_country, c.city as buyer_city,
                    c.verification_status, c.verification_badge,
                    cat.name as category_name, cat.sector,
                    u.first_name as buyer_contact_name
             FROM {$this->table} r
             INNER JOIN companies c ON c.id = r.company_id
             INNER JOIN categories cat ON cat.id = r.category_id
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.slug = ?",
            [$slug]
        );

        if (!$rfq) {
            return null;
        }

        if ($rfq['is_confidential']) {
            $rfq['display_company_name'] = 'Confidential Verified Buyer (' . $rfq['destination_country'] . ')';
            $rfq['is_masked'] = true;
        } else {
            $rfq['display_company_name'] = $rfq['company_name'];
            $rfq['is_masked'] = false;
        }

        $rfq['quotations'] = (new Quotation())->getForRfq((int)$rfq['id']);
        return $rfq;
    }

    public function getForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT r.*, cat.name as category_name,
                    (SELECT COUNT(*) FROM quotations q WHERE q.rfq_id = r.id) as quote_count
             FROM {$this->table} r
             INNER JOIN categories cat ON cat.id = r.category_id
             WHERE r.company_id = ?
             ORDER BY r.id DESC",
            [$companyId]
        );
    }

    public function createSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $original = $slug;
        $i = 1;

        while (Database::fetchOne("SELECT id FROM {$this->table} WHERE slug = ?", [$slug])) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
