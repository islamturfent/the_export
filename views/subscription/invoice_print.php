<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'COMMERCIAL TAX INVOICE') ?></title>
    <style>
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 40px;
            font-size: 14px;
            line-height: 1.5;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            border: 1px solid #e2e8f0;
            padding: 40px;
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0c2340;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            color: #0c2340;
            margin: 0;
        }
        .brand-subtitle {
            font-size: 11px;
            color: #f68b1f;
            font-weight: 700;
            text-transform: uppercase;
        }
        .invoice-number {
            font-size: 20px;
            font-weight: 800;
            color: #0c2340;
            text-align: right;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 30px;
        }
        .meta-table td {
            vertical-align: top;
            width: 50%;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th {
            background: #f8fafc;
            border-bottom: 2px solid #cbd5e1;
            padding: 10px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            color: #475569;
        }
        .items-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-table {
            width: 320px;
            margin-left: auto;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .totals-table td {
            padding: 8px 10px;
        }
        .bank-details {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px 20px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-weight: 800;
            font-size: 12px;
            text-transform: uppercase;
        }
        .status-paid {
            background: #eafaf1;
            color: #27ae60;
            border: 1px solid #27ae60;
        }
        .status-pending {
            background: #fef5ec;
            color: #f68b1f;
            border: 1px solid #f68b1f;
        }
        @media print {
            body { padding: 0; }
            .invoice-box { border: none; padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="max-width: 800px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;">
        <button onclick="window.print()" style="background: #0c2340; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 700; cursor: pointer;">
            🖨 Print / Save as PDF
        </button>
        <button onclick="window.close()" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">
            Close Window
        </button>
    </div>

    <div class="invoice-box">
        <div class="header">
            <div>
                <h1 class="brand-title">THE EXPORT</h1>
                <div class="brand-subtitle">COMMERCIAL TAX INVOICE • European & Global B2B Platform</div>
                <div style="font-size: 11px; color: #64748b; margin-top: 5px;">
                    The Export B2B Gateway Inc.<br>
                    Commercial Register ID: DE-839201948 • VAT: EU372019482<br>
                    London / Frankfurt / Istanbul Sourcing Hub
                </div>
            </div>
            <div>
                <h2 class="invoice-number"><?= htmlspecialchars($invoice['invoice_number']) ?></h2>
                <div style="text-align: right; margin-top: 5px;">
                    <span class="status-badge <?= $invoice['status'] === 'paid' ? 'status-paid' : 'status-pending' ?>">
                        <?= strtoupper($invoice['status']) ?>
                    </span>
                </div>
                <div style="text-align: right; font-size: 12px; color: #64748b; margin-top: 5px;">
                    Date Issued: <strong><?= date('d M Y', strtotime($invoice['issued_date'])) ?></strong><br>
                    <?php if ($invoice['paid_date']): ?>
                        Date Settled: <strong><?= date('d M Y', strtotime($invoice['paid_date'])) ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <table class="meta-table">
            <tr>
                <td>
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">
                        Billed To (Client Enterprise):
                    </div>
                    <strong style="font-size: 15px; color: #0c2340;"><?= htmlspecialchars($invoice['company_name']) ?></strong><br>
                    <?= htmlspecialchars($invoice['company_address'] ?? 'Official Commercial Address on Record') ?><br>
                    Country: <strong><?= htmlspecialchars($invoice['company_country'] ?? 'GLOBAL') ?></strong><br>
                    Tax / VAT ID: <?= htmlspecialchars($invoice['company_tax'] ?? 'Unspecified') ?>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">
                        Payment Method:
                    </div>
                    <strong><?= strtoupper(str_replace('_', ' ', $invoice['payment_method'])) ?></strong><br>
                    Currency: <strong><?= htmlspecialchars($invoice['currency']) ?></strong><br>
                    Terms: Immediate / Auto-Renewing
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Billing Cycle</th>
                    <th>Unit Price</th>
                    <th style="text-align: right;">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($invoice['plan_name']) ?></strong><br>
                        <small style="color: #64748b;">Full exporter verified membership directory privileges & digital catalog slots.</small>
                    </td>
                    <td style="text-transform: capitalize;"><?= htmlspecialchars($invoice['billing_cycle']) ?></td>
                    <td>$<?= number_format((float)$invoice['amount'], 2) ?></td>
                    <td style="text-align: right; font-weight: 700;">$<?= number_format((float)$invoice['amount'], 2) ?></td>
                </tr>
            </tbody>
        </table>

        <table class="totals-table">
            <tr>
                <td style="color: #64748b;">Subtotal:</td>
                <td style="text-align: right; font-weight: 700;">$<?= number_format((float)$invoice['amount'], 2) ?></td>
            </tr>
            <tr>
                <td style="color: #64748b;">VAT / Sales Tax (0% Export Reverse Charge):</td>
                <td style="text-align: right; font-weight: 700;">$0.00</td>
            </tr>
            <tr style="border-top: 2px solid #0c2340; font-size: 16px;">
                <td><strong>Total Balance Due:</strong></td>
                <td style="text-align: right; font-weight: 800; color: #0c2340;">
                    $<?= number_format((float)$invoice['total_amount'], 2) ?> <?= htmlspecialchars($invoice['currency']) ?>
                </td>
            </tr>
        </table>

        <div class="bank-details">
            <strong style="color: #0c2340;">Commercial Wire Settlement Banking Instructions:</strong><br>
            Bank Name: Deutsche European Commercial Bank AG • Frankfurt am Main<br>
            IBAN: <code>DE89 5001 0517 9928 3920 11</code> • BIC/SWIFT: <code>DEUTDEDBFXX</code><br>
            Payment Reference Code: <strong><?= htmlspecialchars($invoice['invoice_number']) ?></strong>
        </div>

        <div style="text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 15px;">
            This is an electronically generated valid B2B commercial invoice. Certified under international trade conventions.
        </div>
    </div>

</body>
</html>
