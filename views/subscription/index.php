<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <!-- Header Banner -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 2.5rem; margin-bottom: 2rem; color: #ffffff; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(246, 139, 31, 0.2); color: #f68b1f; border: 1px solid rgba(246, 139, 31, 0.4); padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.75rem;">
                    B2B Membership & Commercial Billing
                </div>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 0 0 0.5rem 0; letter-spacing: -0.01em;">
                    Enterprise Subscription & Advertising Hub
                </h1>
                <p style="margin: 0; opacity: 0.85; font-size: 0.95rem; max-width: 650px;">
                    Manage your verified exporter tier, catalog capacity allowances, commercial tax invoices, and sponsored product campaigns.
                </p>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="/subscription/plans" class="btn" style="background: #f68b1f; color: #ffffff; font-weight: 700; padding: 0.65rem 1.35rem; border-radius: 8px; text-decoration: none; box-shadow: 0 4px 10px rgba(246, 139, 31, 0.3);">
                    ★ Upgrade Exporter Tier
                </a>
                <a href="/subscription/promotions" class="btn" style="background: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); font-weight: 600; padding: 0.65rem 1.25rem; border-radius: 8px; text-decoration: none;">
                    📢 Sponsored Ads
                </a>
            </div>
        </div>

        <?php if (!empty($_SESSION['flash'])): ?>
            <?php foreach ($_SESSION['flash'] as $key => $msg): ?>
                <div style="padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; <?= $key === 'success' ? 'background: #eafaf1; color: #27ae60; border: 1px solid #c7f0db;' : 'background: #fdf2f2; color: #e74c3c; border: 1px solid #fadbd8;' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <!-- Active Plan & Quotas Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
            
            <!-- Current Plan Card -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Current Active Membership</span>
                        <span style="background: #eafaf1; color: #27ae60; font-size: 0.75rem; font-weight: 800; padding: 0.25rem 0.65rem; border-radius: 4px; text-transform: uppercase;">
                            <?= strtoupper($subscription['status']) ?>
                        </span>
                    </div>

                    <h2 style="font-size: 1.5rem; font-weight: 800; color: #0c2340; margin: 0 0 0.5rem 0;">
                        <?= htmlspecialchars($subscription['plan_name']) ?>
                    </h2>

                    <div style="font-size: 1.15rem; font-weight: 800; color: #f68b1f; margin-bottom: 1.25rem;">
                        <?php if ((float)$subscription['monthly_price'] == 0): ?>
                            Free Community Tier
                        <?php else: ?>
                            $<?= number_format((float)$subscription['monthly_price'], 2) ?> <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">/ <?= htmlspecialchars($subscription['billing_cycle']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div style="background: #f8fafc; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; font-size: 0.85rem;">
                        <div style="font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">Included Tier Privileges:</div>
                        <ul style="margin: 0; padding-left: 1.25rem; color: #475569; line-height: 1.5;">
                            <?php foreach ($subscription['features_array'] as $feat): ?>
                                <li><?= htmlspecialchars($feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; color: #64748b;">
                    <span>Valid until: <strong><?= date('d M Y', strtotime($subscription['expires_at'])) ?></strong></span>
                    <a href="/subscription/plans" style="color: #f68b1f; font-weight: 700; text-decoration: none;">
                        Change Tier &rarr;
                    </a>
                </div>
            </div>

            <!-- Resource Limits & Quotas -->
            <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                        📊 Capacity Allowances & Quotas
                    </h2>

                    <!-- Product Quota -->
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 0.4rem;">
                            <strong style="color: #0c2340;">Active Catalog Products</strong>
                            <span style="font-weight: 700; color: #64748b;">
                                <?= $productQuota['current'] ?> / <?= $productQuota['is_unlimited'] ? 'Unlimited' : $productQuota['limit'] ?>
                            </span>
                        </div>
                        <?php 
                            $pct = $productQuota['is_unlimited'] ? 20 : min(100, round(($productQuota['current'] / max(1, $productQuota['limit'])) * 100));
                        ?>
                        <div style="background: #e2e8f0; height: 10px; border-radius: 9999px; overflow: hidden;">
                            <div style="background: <?= $pct >= 90 ? '#e74c3c' : '#f68b1f' ?>; width: <?= $pct ?>%; height: 100%;"></div>
                        </div>
                        <small style="color: #64748b; font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                            <?= $productQuota['is_unlimited'] ? 'Unlimited products included in your plan' : ($productQuota['limit'] - $productQuota['current']) . ' product slots remaining' ?>
                        </small>
                    </div>

                    <!-- RFQ Bidding Limit -->
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 0.4rem;">
                            <strong style="color: #0c2340;">Monthly Commercial Quotations</strong>
                            <span style="font-weight: 700; color: #64748b;">
                                <?= (int)$subscription['rfq_monthly_limit'] === -1 ? 'Unlimited' : ((int)$subscription['rfq_monthly_limit'] . ' Quotes / mo') ?>
                            </span>
                        </div>
                        <div style="background: #e2e8f0; height: 10px; border-radius: 9999px; overflow: hidden;">
                            <div style="background: #27ae60; width: <?= (int)$subscription['rfq_monthly_limit'] === -1 ? 15 : 40 ?>%; height: 100%;"></div>
                        </div>
                    </div>

                    <!-- Verification Trust Badge -->
                    <div style="background: #f8fafc; border-radius: 8px; padding: 1rem; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <strong style="font-size: 0.88rem; color: #0c2340; display: block;">Trust & Verification Level</strong>
                            <span style="font-size: 0.8rem; color: #64748b;">
                                <?= $subscription['plan_code'] === 'freemium' ? 'Unverified Community Level' : 'Gold Verified Certified Exporter' ?>
                            </span>
                        </div>
                        <span style="background: <?= $subscription['plan_code'] === 'freemium' ? '#e2e8f0' : '#fef5ec' ?>; color: <?= $subscription['plan_code'] === 'freemium' ? '#64748b' : '#f68b1f' ?>; font-weight: 800; font-size: 0.8rem; padding: 0.3rem 0.7rem; border-radius: 6px;">
                            <?= $subscription['plan_code'] === 'freemium' ? 'Standard' : '★ Gold Verified' ?>
                        </span>
                    </div>
                </div>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem; margin-top: 1.5rem;">
                    <a href="/catalog/create" class="btn" style="background: #0c2340; color: #ffffff; font-weight: 700; font-size: 0.85rem; padding: 0.5rem 1.25rem; border-radius: 6px; text-decoration: none;">
                        + Upload New Product
                    </a>
                </div>
            </div>

        </div>

        <!-- Recent Invoices Table -->
        <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0c2340; margin: 0;">
                    📑 Recent Commercial Invoices & Receipts
                </h2>
                <a href="/subscription/invoices" style="color: #f68b1f; font-weight: 700; font-size: 0.85rem; text-decoration: none;">
                    View All Invoices &rarr;
                </a>
            </div>

            <?php if (empty($invoices)): ?>
                <p style="color: #64748b; font-size: 0.85rem; text-align: center; padding: 2rem 0;">No invoices generated yet.</p>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #f8fafc; color: #475569; text-align: left; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 0.75rem 1rem;">Invoice #</th>
                            <th style="padding: 0.75rem 1rem;">Plan</th>
                            <th style="padding: 0.75rem 1rem;">Total Amount</th>
                            <th style="padding: 0.75rem 1rem;">Issued Date</th>
                            <th style="padding: 0.75rem 1rem;">Status</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0c2340;">
                                    <?= htmlspecialchars($inv['invoice_number']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #334155;">
                                    <?= htmlspecialchars($inv['plan_name']) ?> (<?= htmlspecialchars($inv['billing_cycle']) ?>)
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0c2340;">
                                    $<?= number_format((float)$inv['total_amount'], 2) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #64748b;">
                                    <?= date('d M Y', strtotime($inv['issued_date'])) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <span style="font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 4px; <?= $inv['status'] === 'paid' ? 'background: #eafaf1; color: #27ae60;' : 'background: #fef5ec; color: #f68b1f;' ?>">
                                        <?= strtoupper($inv['status']) ?>
                                    </span>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: right;">
                                    <a href="/subscription/invoices/<?= htmlspecialchars($inv['invoice_number']) ?>" target="_blank" class="btn" style="background: none; border: 1px solid #cbd5e1; font-size: 0.78rem; font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 4px; color: #0c2340; text-decoration: none;">
                                        Print Invoice 🖨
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
