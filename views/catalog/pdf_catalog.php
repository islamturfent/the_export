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
            --border-color: #e2e8f0;
            --bg-surface: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--text-primary);
            background: #ffffff;
            font-size: 11pt;
            line-height: 1.5;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Non-printing Control Bar */
        .no-print-toolbar {
            background: #1e293b;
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
            transition: opacity 0.2s;
        }
        .btn-print:hover {
            opacity: 0.9;
        }

        .page-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2.5rem 2rem;
        }

        /* Header section */
        .catalog-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid var(--brand-primary);
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }

        .company-brand h1 {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--brand-dark);
            margin-bottom: 0.25rem;
        }

        .badge-verified {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .qr-card {
            text-align: center;
            border: 1px solid var(--border-color);
            padding: 0.75rem;
            border-radius: 8px;
            background: var(--bg-surface);
            width: 120px;
        }

        /* Products Table */
        .catalog-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        .catalog-table th {
            background: var(--bg-surface);
            color: var(--brand-dark);
            font-weight: 700;
            font-size: 9pt;
            text-transform: uppercase;
            text-align: left;
            padding: 8px 10px;
            border-bottom: 2px solid var(--border-color);
        }

        .catalog-table td {
            padding: 10px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: top;
            font-size: 9.5pt;
        }

        .catalog-table tr {
            page-break-inside: avoid;
        }

        .price-badge {
            color: var(--brand-primary);
            font-weight: 800;
            font-size: 11pt;
        }

        .meta-tag {
            font-size: 8pt;
            color: var(--text-secondary);
            display: block;
            margin-top: 2px;
        }

        /* Footer */
        .catalog-footer {
            border-top: 1px solid var(--border-color);
            padding-top: 1rem;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            color: var(--text-secondary);
            margin-top: 3rem;
            page-break-inside: avoid;
        }

        @media print {
            .no-print-toolbar {
                display: none !important;
            }
            .page-container {
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            body {
                background: #ffffff !important;
            }
            a {
                text-decoration: none !important;
                color: inherit !important;
            }
        }
    </style>
</head>
<body>

    <!-- Top Action Bar for screen view -->
    <div class="no-print-toolbar">
        <div>
            <strong>THE EXPORT</strong> • B2B Digital Export Catalog Brochure
        </div>
        <div style="display: flex; gap: 1rem; align-items: center;">
            <span style="font-size: 0.85rem; opacity: 0.8;">Use landscape or portrait for PDF export</span>
            <button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
        </div>
    </div>

    <div class="page-container">
        <!-- Header -->
        <header class="catalog-header">
            <div class="company-brand">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span class="badge-verified">✓ Verified FourSource Supplier</span>
                    <?php if ($collection && !empty($collection['target_country'])): ?>
                        <span style="font-size: 8pt; font-weight: 700; color: #2563eb; background: #dbeafe; padding: 2px 8px; border-radius: 4px;">
                            🌍 <?= e($collection['target_country']) ?> Target Market
                        </span>
                    <?php endif; ?>
                </div>

                <h1><?= e($company['name']) ?></h1>
                
                <div style="font-size: 9.5pt; color: var(--text-secondary); margin-top: 0.25rem;">
                    <span>Origin: <strong><?= e($company['country_code'] ?? 'GLOBAL') ?>, <?= e($company['city'] ?? '') ?></strong></span> •
                    <span>Email: <strong><?= e($company['email'] ?? 'sales@theexport.market') ?></strong></span> •
                    <span>Phone: <strong><?= e($company['phone'] ?? '-') ?></strong></span>
                </div>

                <?php if ($collection): ?>
                    <div style="margin-top: 0.75rem; background: var(--bg-surface); padding: 0.5rem 0.75rem; border-radius: 6px; border-left: 3px solid var(--brand-primary); max-width: 650px;">
                        <strong style="color: var(--brand-dark); font-size: 10pt;">Collection: <?= e($collection['name']) ?></strong>
                        <?php if (!empty($collection['description'])): ?>
                            <p style="font-size: 8.5pt; color: var(--text-secondary); margin-top: 2px;">
                                <?= e($collection['description']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SVG QR Code Card -->
            <div class="qr-card">
                <svg width="80" height="80" viewBox="0 0 100 100" style="margin: 0 auto; display: block;">
                    <!-- Stylized Vector QR Pattern -->
                    <rect width="100" height="100" fill="#ffffff"/>
                    <rect x="5" y="5" width="30" height="30" fill="#0f172a"/>
                    <rect x="10" y="10" width="20" height="20" fill="#ffffff"/>
                    <rect x="14" y="14" width="12" height="12" fill="#10b981"/>
                    
                    <rect x="65" y="5" width="30" height="30" fill="#0f172a"/>
                    <rect x="70" y="10" width="20" height="20" fill="#ffffff"/>
                    <rect x="74" y="14" width="12" height="12" fill="#10b981"/>

                    <rect x="5" y="65" width="30" height="30" fill="#0f172a"/>
                    <rect x="10" y="70" width="20" height="20" fill="#ffffff"/>
                    <rect x="14" y="74" width="12" height="12" fill="#10b981"/>

                    <!-- Data dots -->
                    <rect x="45" y="10" width="8" height="8" fill="#0f172a"/>
                    <rect x="45" y="25" width="8" height="8" fill="#0f172a"/>
                    <rect x="25" y="45" width="8" height="8" fill="#0f172a"/>
                    <rect x="45" y="45" width="10" height="10" fill="#10b981"/>
                    <rect x="65" y="45" width="8" height="8" fill="#0f172a"/>
                    <rect x="45" y="65" width="8" height="8" fill="#0f172a"/>
                    <rect x="65" y="65" width="10" height="10" fill="#0f172a"/>
                    <rect x="80" y="80" width="10" height="10" fill="#0f172a"/>
                </svg>
                <div style="font-size: 7pt; font-weight: 700; color: var(--text-secondary); margin-top: 4px;">
                    SCAN FOR LIVE SHOWROOM
                </div>
            </div>
        </header>

        <!-- Product Catalog Table -->
        <table class="catalog-table">
            <thead>
                <tr>
                    <th style="width: 35%;">Product & Specification</th>
                    <th style="width: 15%;">SKU / HS Code</th>
                    <th style="width: 15%;">MOQ & Lead Time</th>
                    <th style="width: 15%;">Wholesale Price</th>
                    <th style="width: 20%;">Volume Tiers</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <?php 
                        $price = isset($p['custom_price']) && $p['custom_price'] !== null 
                            ? (float)$p['custom_price'] 
                            : (float)$p['base_price'];
                    ?>
                    <tr>
                        <td>
                            <strong style="color: var(--brand-dark);"><?= e($p['title']) ?></strong>
                            <?php if (!empty($p['description'])): ?>
                                <p style="font-size: 8pt; color: var(--text-secondary); margin-top: 2px;">
                                    <?= e(mb_strimwidth($p['description'], 0, 100, '...')) ?>
                                </p>
                            <?php endif; ?>
                            <span class="meta-tag">Sector / Category: <?= e($p['category_name'] ?? 'General') ?></span>
                        </td>
                        <td>
                            <code><?= e($p['sku'] ?: 'N/A') ?></code>
                            <?php if (!empty($p['hs_code'])): ?>
                                <span class="meta-tag">HS Code: <?= e($p['hs_code']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></strong>
                            <span class="meta-tag"><?= (int)$p['lead_time_days'] ?> days lead time</span>
                        </td>
                        <td>
                            <span class="price-badge"><?= e($p['currency']) ?> $<?= number_format($price, 2) ?></span>
                            <?php if (isset($p['custom_price']) && $p['custom_price'] !== null): ?>
                                <span class="meta-tag" style="color: var(--brand-primary); font-weight: 700;">★ Special Price</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['price_tiers'])): ?>
                                <div style="font-size: 8pt;">
                                    <?php foreach ($p['price_tiers'] as $tier): ?>
                                        <div>
                                            ≥ <?= number_format($tier['min_quantity']) ?>: 
                                            <strong>$<?= number_format((float)$tier['unit_price'], 2) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span style="font-size: 8pt; color: var(--text-muted);">Standard base tier</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Terms and Guarantee Section -->
        <div style="background: var(--bg-surface); padding: 1rem 1.25rem; border-radius: 8px; border: 1px solid var(--border-color); page-break-inside: avoid;">
            <h4 style="font-size: 9.5pt; font-weight: 700; margin-bottom: 0.35rem; color: var(--brand-dark);">Export Terms & Commercial Conditions</h4>
            <p style="font-size: 8pt; color: var(--text-secondary); line-height: 1.5;">
                • Quotations are valid based on Incoterms 2020 (FOB / CIF / EXW) as confirmed in specific sales contracts.<br>
                • Production lead time begins upon receipt of down payment and final sample approval.<br>
                • Custom labeling, private labeling (OEM/ODM), and buyer testing certificates available upon request.
            </p>
        </div>

        <!-- Footer -->
        <footer class="catalog-footer">
            <div>
                Generated via <strong>THE EXPORT</strong> B2B Ecosystem Platform (<?= date('F d, Y') ?>)
            </div>
            <div>
                Official Showroom: <?= url('/showroom/' . e($company['slug'])) ?>
            </div>
        </footer>
    </div>

</body>
</html>
