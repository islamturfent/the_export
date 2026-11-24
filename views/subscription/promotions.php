<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <div style="margin-bottom: 1.5rem;">
            <a href="/subscription" style="color: #64748b; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                ← Back to Subscription Dashboard
            </a>
        </div>

        <!-- Header -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 2.25rem 2.5rem; color: #ffffff; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15);">
            <div>
                <span style="background: #f68b1f; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 4px; text-transform: uppercase;">
                    Sponsored Ads & Showcase
                </span>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 0.5rem 0 0.25rem 0;">
                    Featured Products & Sourcing Campaigns
                </h1>
                <p style="margin: 0; opacity: 0.85; font-size: 0.95rem;">
                    Boost your factory visibility, pin export products to top search placements, and reach qualified European buyers searching your category.
                </p>
            </div>
        </div>

        <?php if (!empty($_SESSION['flash'])): ?>
            <?php foreach ($_SESSION['flash'] as $key => $msg): ?>
                <div style="padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; <?= $key === 'success' ? 'background: #eafaf1; color: #27ae60; border: 1px solid #c7f0db;' : 'background: #fdf2f2; color: #e74c3c; border: 1px solid #fadbd8;' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            
            <!-- Active Campaigns List -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                    📢 Running Ad Campaigns & Performance
                </h2>

                <?php if (empty($promotions)): ?>
                    <div style="text-align: center; padding: 3rem 1rem; color: #7f8c8d;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📢</div>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin: 0 0 0.5rem 0;">No advertising campaigns launched yet.</h3>
                        <p style="font-size: 0.85rem; margin: 0;">Create a sponsored placement on the right to start generating targeted buyer clicks.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($promotions as $camp): ?>
                            <?php 
                                $ctr = $camp['impressions'] > 0 ? round(($camp['clicks'] / $camp['impressions']) * 100, 2) : 0.0;
                                $spentPct = min(100, round(($camp['spent'] / max(1, $camp['budget'])) * 100));
                            ?>
                            <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; background: <?= $camp['status'] === 'active' ? '#ffffff' : '#f8fafc' ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                            <strong style="font-size: 1rem; color: #0c2340;"><?= htmlspecialchars($camp['campaign_name']) ?></strong>
                                            <span style="font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px; <?= $camp['status'] === 'active' ? 'background: #eafaf1; color: #27ae60;' : 'background: #f1f5f9; color: #94a3b8;' ?>">
                                                <?= strtoupper($camp['status']) ?>
                                            </span>
                                        </div>
                                        <span style="font-size: 0.8rem; color: #64748b;">
                                            Placement: <code><?= htmlspecialchars($camp['placement_type']) ?></code> • Product: <strong><?= htmlspecialchars($camp['product_title'] ?? 'Full Showroom Banner') ?></strong>
                                        </span>
                                    </div>

                                    <form action="/subscription/promotions/<?= $camp['id'] ?>/toggle" method="POST" style="margin: 0;">
                                        <button type="submit" class="btn" style="background: none; border: 1px solid #cbd5e1; font-size: 0.75rem; font-weight: 600; padding: 0.3rem 0.65rem; border-radius: 4px; cursor: pointer;">
                                            <?= $camp['status'] === 'active' ? 'Pause' : 'Activate' ?>
                                        </button>
                                    </form>
                                </div>

                                <!-- Campaign Stats -->
                                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; background: #f8fafc; border-radius: 8px; padding: 0.75rem; margin-top: 0.75rem; font-size: 0.8rem;">
                                    <div>
                                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Budget Spent</span>
                                        <strong style="color: #0c2340;">$<?= number_format((float)$camp['spent'], 2) ?> / $<?= number_format((float)$camp['budget'], 2) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Impressions</span>
                                        <strong style="color: #0c2340;"><?= number_format((int)$camp['impressions']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Buyer Clicks</span>
                                        <strong style="color: #0c2340;"><?= number_format((int)$camp['clicks']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: #64748b; display: block; font-size: 0.75rem;">CTR</span>
                                        <strong style="color: #27ae60;"><?= $ctr ?>%</strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Create Campaign Form -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04); height: fit-content;">
                <h3 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.5rem;">
                    + Launch Sponsored Ad
                </h3>

                <form action="/subscription/promotions/store" method="POST">
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.82rem; margin-bottom: 0.35rem;">
                            Campaign Name *
                        </label>
                        <input type="text" name="campaign_name" placeholder="e.g. Q3 European Summer T-Shirts" required style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.88rem;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.82rem; margin-bottom: 0.35rem;">
                            Featured Product (Optional)
                        </label>
                        <select name="product_id" style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.88rem;">
                            <option value="">Promote Entire Company Showroom</option>
                            <?php foreach ($products as $pr): ?>
                                <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['title']) ?> ($<?= number_format((float)$pr['base_price'], 2) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.82rem; margin-bottom: 0.35rem;">
                            Ad Placement Type *
                        </label>
                        <select name="placement_type" required style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.88rem;">
                            <option value="search_sponsored">Search Results Top Sponsored Pin</option>
                            <option value="category_top">Category Vertical Featured Box</option>
                            <option value="homepage_banner">Homepage Prime Hero Showcase</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.82rem; margin-bottom: 0.35rem;">
                            Budget Limit ($ USD) *
                        </label>
                        <input type="number" name="budget" min="10" step="10" value="100.00" required style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.88rem;">
                        <small style="color: #64748b; font-size: 0.75rem;">$0.02 / view impression, $0.50 / qualified buyer click</small>
                    </div>

                    <button type="submit" class="btn" style="width: 100%; background: #f68b1f; color: #ffffff; font-weight: 700; font-size: 0.9rem; padding: 0.75rem; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 10px rgba(246, 139, 31, 0.3);">
                        Start Sponsored Promotion
                    </button>
                </form>
            </div>

        </div>

    </div>
</div>
