<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Shipment extends Model
{
    protected string $table = 'shipments';

    public function generateShipmentNumber(): string
    {
        $year = date('Y');
        $random = strtoupper(bin2hex(random_bytes(3)));
        return "SHP-{$year}-{$random}";
    }

    public function createShipment(array $data): int
    {
        if (empty($data['shipment_number'])) {
            $data['shipment_number'] = $this->generateShipmentNumber();
        }

        Database::execute(
            "INSERT INTO {$this->table} (
                order_id, shipment_number, transport_mode, carrier_name, vessel_name, voyage_number,
                container_number, seal_number, booking_reference, tracking_number,
                port_of_loading, port_of_discharge, departure_date, arrival_date,
                bill_of_lading_number, documents, status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['order_id'],
                $data['shipment_number'],
                $data['transport_mode'] ?? 'sea_fcl',
                $data['carrier_name'],
                $data['vessel_name'] ?? null,
                $data['voyage_number'] ?? null,
                $data['container_number'] ?? null,
                $data['seal_number'] ?? null,
                $data['booking_reference'] ?? null,
                $data['tracking_number'] ?? null,
                $data['port_of_loading'],
                $data['port_of_discharge'],
                $data['departure_date'] ?? null,
                $data['arrival_date'] ?? null,
                $data['bill_of_lading_number'] ?? null,
                isset($data['documents']) ? (is_array($data['documents']) ? json_encode($data['documents']) : $data['documents']) : null,
                $data['status'] ?? 'booking_confirmed',
                $data['notes'] ?? null
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function getByOrder(int $orderId): array
    {
        $rows = Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE order_id = ? ORDER BY id DESC",
            [$orderId]
        );

        foreach ($rows as &$r) {
            $r['documents'] = !empty($r['documents']) ? json_decode($r['documents'], true) : [];
        }

        return $rows;
    }

    public function findById(int $id): ?array
    {
        $row = Database::fetchOne(
            "SELECT s.*, o.order_number, o.currency, o.total_amount,
                    buyer.name as buyer_name, supplier.name as supplier_name
             FROM {$this->table} s
             INNER JOIN orders o ON o.id = s.order_id
             INNER JOIN companies buyer ON buyer.id = o.buyer_company_id
             INNER JOIN companies supplier ON supplier.id = o.supplier_company_id
             WHERE s.id = ?",
            [$id]
        );

        if ($row && !empty($row['documents'])) {
            $row['documents'] = json_decode($row['documents'], true);
        }

        return $row ?: null;
    }

    public function updateStatus(int $id, string $status, ?string $actualArrival = null): bool
    {
        $sql = "UPDATE {$this->table} SET `status` = ?";
        $params = [$status];

        if ($status === 'delivered' || !empty($actualArrival)) {
            $sql .= ", `actual_arrival_date` = ?";
            $params[] = $actualArrival ?: date('Y-m-d');
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        return Database::execute($sql, $params);
    }

    public function findByContainerOrBl(string $query): ?array
    {
        $clean = trim($query);
        $row = Database::fetchOne(
            "SELECT s.*, o.order_number, o.incoterm,
                    buyer.name as buyer_name, buyer.country_code as buyer_country,
                    supplier.name as supplier_name, supplier.country_code as supplier_country
             FROM {$this->table} s
             INNER JOIN orders o ON o.id = s.order_id
             INNER JOIN companies buyer ON buyer.id = o.buyer_company_id
             INNER JOIN companies supplier ON supplier.id = o.supplier_company_id
             WHERE s.container_number = ? OR s.bill_of_lading_number = ? OR s.tracking_number = ? OR s.shipment_number = ?",
            [$clean, $clean, $clean, $clean]
        );

        if ($row && !empty($row['documents'])) {
            $row['documents'] = json_decode($row['documents'], true);
        }

        return $row ?: null;
    }
}
