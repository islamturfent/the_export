<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <div style="margin-bottom: 1.5rem;">
            <a href="/subscription" style="color: #64748b; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                ← Back to Subscription Dashboard
            </a>
        </div>

        <div style="text-align: center; max-width: 750px; margin: 0 auto 3rem auto;">
            <div style="display: inline-block; background: #eef3f8; color: #0c2340; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; padding: 0.3rem 0.85rem; border-radius: 9999px; margin-bottom: 0.75rem;">
                Verified Exporter Memberships
            </div>
            <h1 style="font-size: 2.35rem; font-weight: 800; color: #0c2340; margin: 0 0 0.75rem 0; letter-spacing: -0.02em;">
                Accelerate Your Global Industrial Export Sales
            </h1>
            <p style="color: #64748b; font-size: 1rem; line-height: 1.6; margin: 0;">
                Choose the right verified exporter tier to expand product catalog slots, obtain the Gold Verified trust badge, and connect directly with high-volume European sourcing buyers.
            </p>
        </div>

        <!-- 3-Column Pricing Cards -->
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-bottom: 3rem;">
            <?php foreach ($plans as $plan): ?>
                <?php 
                    $isGold = $plan['code'] === 'gold_verified';
                    $isEnterprise = $plan['code'] === 'enterprise_global';
                    $isCurrent = $currentSub['plan_code'] === $plan['code'];
                    $border = $isGold ? '2px solid #f68b1f' : ($isEnterprise ? '2px solid #0c2340' : '1px solid #e1e8ed');
                ?>
                <div style="background: #ffffff; border-radius: 14px; border: <?= $border ?>; padding: 2.25rem; display: flex; flex-direction: column; justify-content: space-between; position: relative; box-shadow: <?= $isGold ? '0 8px 30px rgba(246, 139, 31, 0.15)' : '0 4px 15px rgba(0,0,0,0.04)' ?>;">
                    
                    <?php if ($isGold): ?>
                        <div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: #f68b1f; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 0.3rem 1rem; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.05em;">
                            ★ RECOMMENDED FOR EXPORTERS
                        </div>
                    <?php endif; ?>

                    <div>
                        <h3 style="font-size: 1.35rem; font-weight: 800; color: #0c2340; margin: 0 0 0.5rem 0;">
                            <?= htmlspecialchars($plan['name']) ?>
                        </h3>

                        <div style="margin-bottom: 1.5rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 1.5rem;">
                            <span style="font-size: 2.35rem; font-weight: 800; color: #0c2340;">
                                $<?= number_format((float)$plan['monthly_price'], 0) ?>
                            </span>
                            <span style="font-size: 0.9rem; color: #64748b; font-weight: 600;">/ month</span>
                            <?php if ((float)$plan['annual_price'] > 0): ?>
                                <div style="font-size: 0.8rem; color: #27ae60; font-weight: 700; margin-top: 0.25rem;">
                                    or $<?= number_format((float)$plan['annual_price'], 0) ?> billed annually (Save 17%)
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="font-weight: 700; font-size: 0.85rem; color: #0c2340; margin-bottom: 0.75rem;">
                            Plan Entitlements:
                        </div>
                        <ul style="margin: 0 0 2rem 0; padding-left: 1.25rem; font-size: 0.88rem; color: #475569; line-height: 1.6;">
                            <?php foreach ($plan['features_array'] as $feat): ?>
                                <li style="margin-bottom: 0.4rem;"><?= htmlspecialchars($feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div>
                        <?php if ($isCurrent): ?>
                            <button type="button" disabled class="btn" style="width: 100%; background: #e2e8f0; color: #64748b; font-weight: 700; padding: 0.75rem; border-radius: 8px; border: none;">
                                ✓ Current Active Plan
                            </button>
                        <?php else: ?>
                            <form action="/subscription/change" method="POST">
                                <input type="hidden" name="plan_code" value="<?= htmlspecialchars($plan['code']) ?>">
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.75rem;">
                                    <select name="billing_cycle" style="padding: 0.45rem 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem;">
                                        <option value="monthly">Monthly Cycle</option>
                                        <option value="annual">Annual (Save 17%)</option>
                                    </select>
                                    <select name="payment_method" style="padding: 0.45rem 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem;">
                                        <option value="bank_wire">Bank Wire (SEPA/SWIFT)</option>
                                        <option value="credit_card">Commercial Card</option>
                                        <option value="enterprise_wallet">Enterprise Wallet</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn" style="width: 100%; background: <?= $isGold ? '#f68b1f' : '#0c2340' ?>; color: #ffffff; font-weight: 700; font-size: 0.9rem; padding: 0.75rem; border-radius: 8px; border: none; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                    Select & Switch to <?= htmlspecialchars($plan['name']) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>
