<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #10b981;
            --brand-dark: #0f172a;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #cbd5e1;
            --bg-surface: #f8fafc;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--text-primary);
            background: #ffffff;
            font-size: 10pt;
            line-height: 1.5;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .no-print-toolbar {
            background: #0f172a;
            color: #ffffff;
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .btn-print {
            background: var(--brand-primary);
            color: #ffffff;
            border: none;
            padding: 0.5rem 1.25rem;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .invoice-box {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: #ffffff;
            border: 1px solid var(--border-color);
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--brand-dark);
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .company-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--brand-dark);
        }

        .invoice-badge {
            text-align: right;
        }
        .invoice-badge h2 {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--brand-primary);
            letter-spacing: 0.5px;
        }

        .parties-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 1.5rem;
            font-size: 9pt;
        }

        .party-box {
            background: var(--bg-surface);
            padding: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
        }
        .party-box h4 {
            font-size: 9pt;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 0.35rem;
        }

        .terms-summary {
            background: #f1f5f9;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 8.5pt;
            margin-bottom: 1.5rem;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
            font-size: 9pt;
        }

        table.items-table th {
            background: var(--brand-dark);
            color: #ffffff;
            text-align: left;
            padding: 8px 10px;
            font-size: 8.5pt;
            text-transform: uppercase;
        }

        table.items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 2rem;
        }
        .totals-table {
            width: 320px;
            font-size: 9.5pt;
        }
        .totals-table tr td {
            padding: 4px 8px;
        }

        .contract-clauses {
            border-top: 1px solid var(--border-color);
            padding-top: 1rem;
            margin-bottom: 2rem;
            font-size: 8pt;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-top: 2rem;
            page-break-inside: avoid;
        }
        .sig-block {
            border-top: 1px solid var(--brand-dark);
            padding-top: 0.5rem;
            text-align: center;
            font-size: 8.5pt;
        }

        @media print {
            .no-print-toolbar { display: none !important; }
            .invoice-box {
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-toolbar">
        <div><strong>THE EXPORT</strong> • Official Proforma Invoice & Sales Contract</div>
        <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
    </div>

    <div class="invoice-box">
        
        <!-- Header -->
        <div class="invoice-header">
            <div>
                <h1 class="company-title"><?= e($order['supplier_name']) ?></h1>
                <div style="font-size: 8.5pt; color: var(--text-secondary); margin-top: 3px;">
                    <?= e($order['supplier_address'] ?? 'Industrial Export Zone') ?><br>
                    <?= e($order['supplier_city'] ?? '') ?>, <?= e($order['supplier_country']) ?> • Tax ID: <?= e($order['supplier_tax'] ?? 'TR-TAX-VERIFIED') ?>
                </div>
            </div>
            <div class="invoice-badge">
                <h2>PROFORMA INVOICE</h2>
                <div style="font-size: 9pt; font-weight: 700; color: var(--brand-dark);">
                    No: <?= e($order['order_number']) ?>
                </div>
                <div style="font-size: 8pt; color: var(--text-secondary);">
                    Date: <?= date('F d, Y', strtotime($order['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- Parties -->
        <div class="parties-grid">
            <div class="party-box">
                <h4>SELLER / EXPORTER:</h4>
                <strong style="font-size: 10pt;"><?= e($order['supplier_name']) ?></strong><br>
                <?= e($order['supplier_address'] ?? '') ?><br>
                <?= e($order['supplier_city'] ?? '') ?>, <?= e($order['supplier_country']) ?>
            </div>
            <div class="party-box">
                <h4>BUYER / IMPORTER:</h4>
                <strong style="font-size: 10pt;"><?= e($order['buyer_name']) ?></strong><br>
                Destination Country: <strong><?= e($order['destination_country']) ?></strong><br>
                Port of Discharge: <strong><?= e($order['destination_port'] ?: 'Designated Port') ?></strong>
            </div>
        </div>

        <!-- Terms Summary -->
        <div class="terms-summary">
            <div><strong>Incoterm:</strong> <?= e($order['incoterm']) ?> (Incoterms 2020)</div>
            <div><strong>Payment Terms:</strong> <?= str_replace('_', ' ', strtoupper(e($order['payment_terms']))) ?></div>
            <div><strong>Currency:</strong> <?= e($order['currency']) ?></div>
            <div><strong>Destination:</strong> <?= e($order['destination_country']) ?></div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 45%;">Description of Merchandise</th>
                    <th style="width: 15%;">HS Code</th>
                    <th style="width: 15%; text-align: right;">Quantity</th>
                    <th style="width: 10%; text-align: right;">Unit Price</th>
                    <th style="width: 10%; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $it): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td>
                            <strong><?= e($it['title']) ?></strong>
                            <?php if ($it['sku']): ?>
                                <span style="font-size: 7.5pt; color: var(--text-secondary); display: block;">SKU: <?= e($it['sku']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($it['hs_code'] ?: '6109.10') ?></td>
                        <td style="text-align: right;"><?= number_format($it['quantity']) ?> <?= e($it['unit']) ?></td>
                        <td style="text-align: right;">$<?= number_format((float)$it['unit_price'], 2) ?></td>
                        <td style="text-align: right;"><strong>$<?= number_format((float)$it['total_price'], 2) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <td>Subtotal (<?= e($order['currency']) ?>):</td>
                    <td style="text-align: right;"><strong>$<?= number_format((float)$order['total_amount'], 2) ?></strong></td>
                </tr>
                <tr>
                    <td>Freight & Insurance:</td>
                    <td style="text-align: right;"><?= in_array($order['incoterm'], ['CIF', 'DDP', 'CFR']) ? 'Included' : 'As per agreement' ?></td>
                </tr>
                <tr style="border-top: 2px solid var(--brand-dark); font-size: 11pt;">
                    <td><strong>TOTAL (<?= e($order['currency']) ?>):</strong></td>
                    <td style="text-align: right;"><strong style="color: var(--brand-primary);">$<?= number_format((float)$order['total_amount'], 2) ?></strong></td>
                </tr>
            </table>
        </div>

        <!-- Milestones Table -->
        <div style="margin-bottom: 1.5rem; background: var(--bg-surface); padding: 1rem; border-radius: 6px;">
            <strong style="font-size: 8.5pt; text-transform: uppercase; color: var(--text-secondary); display: block; margin-bottom: 0.5rem;">
                Payment Schedule & Escrow Milestones:
            </strong>
            <div style="font-size: 8.5pt;">
                <?php foreach ($milestones as $m): ?>
                    <div style="display: flex; justify-content: space-between; padding: 2px 0;">
                        <span>• <?= e($m['title']) ?> (<?= (float)$m['percentage'] ?>%)</span>
                        <strong><?= e($m['currency']) ?> $<?= number_format((float)$m['amount'], 2) ?> [<?= ucfirst(e($m['status'])) ?>]</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Banking Information -->
        <div style="background: #f8fafc; border: 1px solid var(--border-color); padding: 1rem; border-radius: 6px; font-size: 8.5pt; margin-bottom: 1.5rem;">
            <strong style="font-size: 8.5pt; text-transform: uppercase; color: var(--text-secondary); display: block; margin-bottom: 0.25rem;">
                Beneficiary Banking Wire Details:
            </strong>
            <div>Beneficiary Name: <strong><?= e($order['supplier_name']) ?></strong></div>
            <div>Bank Name: <strong>International Trade Bank A.Ş.</strong></div>
            <div>IBAN: <strong>TR33 0006 1005 1982 7364 5500 01</strong> • SWIFT / BIC: <strong>TCZBTR2AXXX</strong></div>
        </div>

        <!-- Contract Clauses -->
        <div class="contract-clauses">
            <strong>Standard Export Conditions:</strong> Merchandise remains the legal property of the Seller until full payment is received. Quality inspections conform to ISO / AQL 2.5 standards prior to loading. Any dispute arising out of this contract shall be settled amicably or under the Rules of Arbitration of the International Chamber of Commerce (ICC).
        </div>

        <!-- Signatures -->
        <div class="signature-grid">
            <div class="sig-block">
                For and on behalf of Seller:<br>
                <strong><?= e($order['supplier_name']) ?></strong><br>
                <div style="height: 30px;"></div>
                Authorized Commercial Officer
            </div>
            <div class="sig-block">
                Confirmed and Accepted by Buyer:<br>
                <strong><?= e($order['buyer_name']) ?></strong><br>
                <div style="height: 30px;"></div>
                Authorized Purchasing Signatory
            </div>
        </div>

    </div>

</body>
</html>
