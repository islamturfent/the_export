<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <!-- Navigation Breadcrumbs -->
        <div style="margin-bottom: 1.5rem; display: flex; gap: 0.75rem; align-items: center; font-size: 0.85rem; font-weight: 600;">
            <a href="<?= url('/expo') ?>" style="color: #64748b; text-decoration: none;">Virtual Expos</a>
            <span style="color: #cbd5e1;">/</span>
            <a href="<?= url('/expo/' . htmlspecialchars($exhibition['slug'])) ?>" style="color: #64748b; text-decoration: none;"><?= htmlspecialchars($exhibition['title']) ?></a>
            <span style="color: #cbd5e1;">/</span>
            <a href="<?= url('/expo/' . htmlspecialchars($exhibition['slug']) . '/hall/' . htmlspecialchars($hall['hall_code'])) ?>" style="color: #64748b; text-decoration: none;"><?= htmlspecialchars($hall['hall_code']) ?></a>
            <span style="color: #cbd5e1;">/</span>
            <span style="color: #0c2340;">Stand <?= htmlspecialchars($booth['booth_number']) ?></span>
        </div>

        <!-- 3D Stand Top Banner -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 2.5rem; color: #ffffff; margin-bottom: 2rem; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.5rem;">
                    <span style="background: #f68b1f; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 4px; text-transform: uppercase;">
                        STAND <?= htmlspecialchars($booth['booth_number']) ?>
                    </span>
                    <span style="background: rgba(255, 255, 255, 0.15); font-size: 0.75rem; font-weight: 600; padding: 0.2rem 0.6rem; border-radius: 4px;">
                        <?= htmlspecialchars($hall['name']) ?>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: #2ecc71; background: rgba(46, 204, 113, 0.2); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #2ecc71;"></span> STAND OPEN
                    </span>
                </div>

                <h1 style="font-size: 2.1rem; font-weight: 800; margin: 0 0 0.5rem 0; letter-spacing: -0.01em;">
                    <?= htmlspecialchars($booth['company_name']) ?>
                </h1>

                <div style="display: flex; gap: 1rem; font-size: 0.9rem; opacity: 0.9;">
                    <span>📍 <?= htmlspecialchars($booth['city'] ? $booth['city'] . ', ' . $booth['country_code'] : $booth['country_code']) ?></span>
                    <span>•</span>
                    <span>🏢 Verified Manufacturer & Exporter</span>
                    <span>•</span>
                    <span>👁 <?= (int)$booth['visitor_count'] ?> Total Stand Visits</span>
                </div>
            </div>

            <!-- Stand Actions -->
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <?php if (!empty($booth['company_slug'])): ?>
                    <a href="<?= url('/showroom/' . htmlspecialchars($booth['company_slug'])) ?>" target="_blank" class="btn" style="background: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); font-weight: 600; padding: 0.65rem 1.25rem; border-radius: 8px; text-decoration: none;">
                        🏢 Full Showroom
                    </a>
                <?php endif; ?>
                <a href="<?= url('/catalog/pdf-export') ?>" target="_blank" class="btn" style="background: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); font-weight: 600; padding: 0.65rem 1.25rem; border-radius: 8px; text-decoration: none;">
                    📥 Digital Catalog (PDF)
                </a>
                <a href="<?= url('/messages') ?>" class="btn" style="background: #f68b1f; color: #ffffff; font-weight: 700; padding: 0.65rem 1.5rem; border-radius: 8px; text-decoration: none; box-shadow: 0 4px 10px rgba(246, 139, 31, 0.3);">
                    💬 Request Sourcing Meeting
                </a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            
            <!-- Left Column: Featured Products & Showcase -->
            <div>
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; margin-bottom: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                        <h2 style="font-size: 1.25rem; font-weight: 800; color: #0c2340; margin: 0;">
                            📦 Featured Expo Collections & Products
                        </h2>
                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                            Prices displayed in <?= htmlspecialchars($userCurrency) ?>
                        </span>
                    </div>

                    <?php if (empty($products)): ?>
                        <p style="color: #64748b; font-size: 0.9rem; text-align: center; padding: 2rem 0;">
                            Exhibitor is loading seasonal collections for this expo session.
                        </p>
                    <?php else: ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                            <?php foreach ($products as $p): ?>
                                <?php 
                                    $basePrice = (float)$p['base_price'];
                                    $origCurr = $p['currency'] ?? 'USD';
                                    $convPrice = $currencyConverter->convert($basePrice, $origCurr, $userCurrency);
                                ?>
                                <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; background: #ffffff;">
                                    <div>
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                            <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 700;">
                                                SKU: <?= htmlspecialchars($p['sku'] ?? 'EXP-ITEM') ?>
                                            </span>
                                            <span style="font-size: 0.75rem; font-weight: 700; color: #0c2340; background: #eef3f8; padding: 0.15rem 0.5rem; border-radius: 4px;">
                                                MOQ: <?= number_format((float)$p['moq']) ?>
                                            </span>
                                        </div>

                                        <h3 style="font-size: 1rem; font-weight: 700; color: #0c2340; margin: 0 0 0.5rem 0; line-height: 1.3;">
                                            <a href="<?= url('/product/' . htmlspecialchars($p['slug'])) ?>" style="color: #0c2340; text-decoration: none;">
                                                <?= htmlspecialchars($p['title']) ?>
                                            </a>
                                        </h3>

                                        <p style="font-size: 0.82rem; color: #64748b; margin: 0 0 1rem 0; line-height: 1.4;">
                                            <?= htmlspecialchars(mb_substr($p['description'] ?? '', 0, 90)) ?>...
                                        </p>
                                    </div>

                                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
                                        <div>
                                            <div style="font-size: 1.05rem; font-weight: 800; color: #0c2340;">
                                                <?= $currencyConverter->format($convPrice, $userCurrency) ?>
                                            </div>
                                            <?php if ($origCurr !== $userCurrency): ?>
                                                <div style="font-size: 0.7rem; color: #94a3b8;">
                                                    Orig: <?= htmlspecialchars($origCurr) ?> <?= number_format($basePrice, 2) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <a href="<?= url('/samples/request/' . $p['id']) ?>" class="btn" style="background: #f68b1f; color: #ffffff; font-weight: 700; font-size: 0.78rem; padding: 0.4rem 0.8rem; border-radius: 6px; text-decoration: none;">
                                            Order Sample
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Factory Tour Presentation / Video Block -->
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                        🏭 Interactive Digital Stand & Factory Presentation
                    </h2>
                    <div style="background: #0c2340; border-radius: 8px; padding: 3rem; text-align: center; color: #ffffff;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🎥</div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0 0 0.5rem 0;">Virtual Stand Presentation & 3D Walkthrough</h3>
                        <p style="font-size: 0.85rem; opacity: 0.8; max-width: 480px; margin: 0 auto 1.25rem;">
                            Direct audio-video conference channel with the plant export director. Schedule an inspected walkthrough of factory machinery.
                        </p>
                        <a href="<?= url('/messages') ?>" class="btn" style="background: #f68b1f; color: #ffffff; font-weight: 700; padding: 0.6rem 1.5rem; border-radius: 6px; text-decoration: none;">
                            Launch Video Sourcing Meeting
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Exhibitor Profile & Live Contact -->
            <div>
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04); margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.1rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.5rem;">
                        🏢 Exhibitor Overview
                    </h3>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.88rem;">
                        <div>
                            <span style="color: #64748b; font-size: 0.8rem; display: block;">Company Name</span>
                            <strong style="color: #0c2340;"><?= htmlspecialchars($booth['company_name']) ?></strong>
                        </div>
                        <div>
                            <span style="color: #64748b; font-size: 0.8rem; display: block;">Manufacturing Location</span>
                            <strong style="color: #0c2340;"><?= htmlspecialchars($booth['city'] ?? 'Headquarters') ?>, <?= htmlspecialchars($booth['country_code']) ?></strong>
                        </div>
                        <div>
                            <span style="color: #64748b; font-size: 0.8rem; display: block;">Export Verification</span>
                            <span style="background: #eafaf1; color: #27ae60; font-weight: 700; font-size: 0.75rem; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                Verified Gold Supplier
                            </span>
                        </div>
                        <?php if (!empty($booth['website'])): ?>
                            <div>
                                <span style="color: #64748b; font-size: 0.8rem; display: block;">Website</span>
                                <a href="<?= htmlspecialchars($booth['website']) ?>" target="_blank" style="color: #0c2340; font-weight: 600;">
                                    <?= htmlspecialchars($booth['website']) ?> &rarr;
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Currency Switcher Tool -->
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #0c2340; margin: 0 0 0.75rem 0;">
                        💱 Live Wholesale Currency
                    </h3>
                    <p style="font-size: 0.8rem; color: #64748b; margin: 0 0 1rem 0;">
                        View wholesale unit prices converted live to your operating trade currency.
                    </p>
                    <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                        <?php foreach (['USD', 'EUR', 'GBP', 'TRY'] as $c): ?>
                            <a href="<?= url('/currency/' . $c . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/expo')) ?>" style="padding: 0.35rem 0.75rem; border-radius: 6px; font-size: 0.8rem; font-weight: 700; text-decoration: none; <?= $userCurrency === $c ? 'background: #0c2340; color: #ffffff;' : 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;' ?>">
                                <?= $c ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

        </div>

    </div>
</div>
