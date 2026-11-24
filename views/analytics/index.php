<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <!-- Header Banner -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 2.5rem; margin-bottom: 2rem; color: #ffffff; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(246, 139, 31, 0.2); color: #f68b1f; border: 1px solid rgba(246, 139, 31, 0.4); padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.75rem;">
                    B2B Market Intelligence & Trade Analytics
                </div>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 0 0 0.5rem 0; letter-spacing: -0.01em;">
                    Export Traffic, Inquiries & RFQ Conversions
                </h1>
                <p style="margin: 0; opacity: 0.85; font-size: 0.95rem; max-width: 650px;">
                    Real-time buyer engagement analytics across European markets, catalog product interest, and commercial quotation win rates.
                </p>
            </div>

            <!-- Controls: Period Selector & CSV Export -->
            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 8px; padding: 3px; font-size: 0.8rem;">
                    <a href="<?= url('/analytics') ?>?days=7" style="padding: 0.4rem 0.85rem; border-radius: 6px; text-decoration: none; font-weight: 700; <?= $days === 7 ? 'background: #f68b1f; color: #ffffff;' : 'color: #ffffff; opacity: 0.8;' ?>">7D</a>
                    <a href="<?= url('/analytics') ?>?days=30" style="padding: 0.4rem 0.85rem; border-radius: 6px; text-decoration: none; font-weight: 700; <?= $days === 30 ? 'background: #f68b1f; color: #ffffff;' : 'color: #ffffff; opacity: 0.8;' ?>">30D</a>
                    <a href="<?= url('/analytics') ?>?days=90" style="padding: 0.4rem 0.85rem; border-radius: 6px; text-decoration: none; font-weight: 700; <?= $days === 90 ? 'background: #f68b1f; color: #ffffff;' : 'color: #ffffff; opacity: 0.8;' ?>">90D</a>
                </div>

                <a href="<?= url('/analytics/export-csv') ?>?days=<?= $days ?>" class="btn" style="background: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); font-weight: 600; padding: 0.6rem 1.25rem; border-radius: 8px; text-decoration: none;">
                    📥 Export CSV Report
                </a>
            </div>
        </div>

        <!-- 4 KPI Metrics Stat Cards -->
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
            
            <!-- KPI 1: Total Views -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">
                    Total Sourcing Views
                </span>
                <div style="font-size: 2.1rem; font-weight: 800; color: #0c2340; line-height: 1.1; margin-bottom: 0.4rem;">
                    <?= number_format((int)$summary['total_views']) ?>
                </div>
                <div style="font-size: 0.8rem; color: #64748b;">
                    <span>🏢 Showroom: <?= (int)$summary['showroom_views'] ?></span> • 
                    <span>📦 Catalog: <?= (int)$summary['product_views'] ?></span>
                </div>
            </div>

            <!-- KPI 2: Inquiries -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">
                    Buyer Inquiries Received
                </span>
                <div style="font-size: 2.1rem; font-weight: 800; color: #f68b1f; line-height: 1.1; margin-bottom: 0.4rem;">
                    <?= number_format((int)$summary['inquiries_received']) ?>
                </div>
                <div style="font-size: 0.8rem; color: #64748b;">
                    Direct B2B messages & website leads
                </div>
            </div>

            <!-- KPI 3: RFQ Quotes & Win Rate -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">
                    Quotation Win Rate
                </span>
                <div style="font-size: 2.1rem; font-weight: 800; color: #27ae60; line-height: 1.1; margin-bottom: 0.4rem;">
                    <?= $summary['win_rate'] ?>%
                </div>
                <div style="font-size: 0.8rem; color: #64748b;">
                    <span><?= (int)$summary['rfqs_won'] ?> won</span> of <?= (int)$summary['rfqs_quoted'] ?> submitted bids
                </div>
            </div>

            <!-- KPI 4: Conversion Rate -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">
                    Traffic Conversion Rate
                </span>
                <div style="font-size: 2.1rem; font-weight: 800; color: #0c2340; line-height: 1.1; margin-bottom: 0.4rem;">
                    <?= $summary['conversion_rate'] ?>%
                </div>
                <div style="font-size: 0.8rem; color: #64748b;">
                    Views converting to inquiries
                </div>
            </div>

        </div>

        <!-- 2-Column Section: Native SVG Line Chart & Geographic Distribution -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 2rem;">
            
            <!-- Left: 14-Day Traffic Trend SVG Line Chart -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0;">
                            📈 Daily Buyer Traffic & Interest (Last 14 Days)
                        </h2>
                        <span style="font-size: 0.8rem; color: #64748b;">Pure native SVG trajectory of catalog visits</span>
                    </div>
                </div>

                <div style="padding: 0.5rem 0;">
                    <?= $lineChartSvg ?>
                </div>
            </div>

            <!-- Right: Top 5 Sourcing Buyer Countries -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                    🌍 Top Sourcing Buyer Countries
                </h2>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($topCountries as $tc): ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.3rem;">
                                <strong style="color: #0c2340;"><?= htmlspecialchars($tc['country']) ?></strong>
                                <span style="color: #64748b; font-weight: 600;">
                                    <?= (int)$tc['count'] ?> visits (<?= $tc['pct'] ?>%)
                                </span>
                            </div>
                            <div style="background: #f1f5f9; height: 8px; border-radius: 9999px; overflow: hidden;">
                                <div style="background: #0c2340; width: <?= $tc['pct'] ?>%; height: 100%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="background: #f8fafc; border-radius: 8px; padding: 0.85rem; margin-top: 1.5rem; font-size: 0.8rem; color: #64748b; text-align: center;">
                    German & European buyers represent highest sourcing concentration.
                </div>
            </div>

        </div>

        <!-- Most Viewed Catalog Products Table -->
        <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0;">
                    ⭐ Most Viewed Export Products
                </h2>
                <a href="<?= url('/catalog') ?>" style="color: #f68b1f; font-weight: 700; font-size: 0.85rem; text-decoration: none;">
                    Manage All Catalog &rarr;
                </a>
            </div>

            <?php if (empty($topProducts)): ?>
                <p style="color: #64748b; font-size: 0.85rem; text-align: center; padding: 2rem 0;">
                    No specific product page views logged in this timeframe yet.
                </p>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #f8fafc; color: #475569; text-align: left; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 0.75rem 1rem;">SKU</th>
                            <th style="padding: 0.75rem 1rem;">Product Title</th>
                            <th style="padding: 0.75rem 1rem;">Base Price</th>
                            <th style="padding: 0.75rem 1rem;">Total Views</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProducts as $tp): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #64748b;">
                                    <?= htmlspecialchars($tp['sku'] ?? 'N/A') ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0c2340;">
                                    <?= htmlspecialchars($tp['title']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #334155;">
                                    <?= htmlspecialchars($tp['currency']) ?> <?= number_format((float)$tp['base_price'], 2) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 800; color: #f68b1f;">
                                    <?= number_format((int)$tp['view_count']) ?> views
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: right;">
                                    <a href="<?= url('/product/' . htmlspecialchars($tp['slug'])) ?>" target="_blank" class="btn" style="background: none; border: 1px solid #cbd5e1; font-size: 0.78rem; font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 4px; color: #0c2340; text-decoration: none;">
                                        View Product &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</div>
