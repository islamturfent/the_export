<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: center; font-size: 0.85rem; font-weight: 600;">
            <a href="<?= url('/expo/' . htmlspecialchars($exhibition['slug'])) ?>" style="color: #64748b; text-decoration: none;">
                ← Back to <?= htmlspecialchars($exhibition['title']) ?>
            </a>
            <span style="color: #cbd5e1;">/</span>
            <span style="color: #0c2340;"><?= htmlspecialchars($hall['name']) ?></span>
        </div>

        <!-- Hall Banner -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #1e3a5f 100%); border-radius: 12px; padding: 2rem 2.5rem; margin-bottom: 2rem; color: #ffffff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span style="background: #f68b1f; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 4px; text-transform: uppercase;">
                    <?= htmlspecialchars($hall['hall_code']) ?>
                </span>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 0.5rem 0 0.25rem 0;">
                    <?= htmlspecialchars($hall['name']) ?>
                </h1>
                <p style="margin: 0; opacity: 0.85; font-size: 0.95rem;">
                    Walk through the virtual aisles to visit exhibitor stands and engage with verified factory export managers.
                </p>
            </div>

            <div style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 8px; padding: 0.75rem 1.25rem; font-size: 0.85rem; font-weight: 700;">
                🏬 <?= count($booths) ?> Exhibitor Stands
            </div>
        </div>

        <!-- Booths Grid -->
        <?php if (empty($booths)): ?>
            <div style="background: #ffffff; border-radius: 12px; padding: 3rem; text-align: center; border: 1px solid #e1e8ed; color: #64748b;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🏬</div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin: 0 0 0.5rem 0;">No booths currently active in this hall.</h3>
                <p style="font-size: 0.9rem; margin: 0;">New verified exporters are being staged for upcoming sessions.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.5rem;">
                <?php foreach ($booths as $b): ?>
                    <?php 
                        $isVip = $b['booth_tier'] === 'vip_pavilion';
                        $isGold = $b['booth_tier'] === 'premium_gold';
                        $cardBorder = $isVip ? '2px solid #f68b1f' : ($isGold ? '2px solid #f1c40f' : '1px solid #e1e8ed');
                    ?>
                    <div style="background: #ffffff; border-radius: 12px; border: <?= $cardBorder ?>; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between; position: relative;">
                        
                        <?php if ($isVip): ?>
                            <div style="position: absolute; top: -10px; right: 15px; background: #f68b1f; color: #ffffff; font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 4px; text-transform: uppercase;">
                                ★ VIP PAVILION
                            </div>
                        <?php elseif ($isGold): ?>
                            <div style="position: absolute; top: -10px; right: 15px; background: #f1c40f; color: #0c2340; font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 4px; text-transform: uppercase;">
                                ★ PREMIUM GOLD
                            </div>
                        <?php endif; ?>

                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <span style="background: #0c2340; color: #ffffff; font-weight: 800; font-size: 0.8rem; padding: 0.25rem 0.6rem; border-radius: 4px;">
                                    STAND <?= htmlspecialchars($b['booth_number']) ?>
                                </span>
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: #27ae60;">
                                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #27ae60;"></span> Stand Online
                                </span>
                            </div>

                            <h3 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0 0 0.5rem 0; line-height: 1.3;">
                                <?= htmlspecialchars($b['company_name']) ?>
                            </h3>

                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem; font-size: 0.8rem; color: #64748b;">
                                <span>📍 <?= htmlspecialchars($b['city'] ? $b['city'] . ', ' . $b['country_code'] : $b['country_code']) ?></span>
                                <span>•</span>
                                <span>Verified Exporter</span>
                            </div>
                        </div>

                        <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem; margin-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.75rem; color: #94a3b8;">
                                👁 <?= (int)$b['visitor_count'] ?> Visitors
                            </span>
                            <a href="<?= url('/expo/' . htmlspecialchars($exhibition['slug']) . '/booth/' . htmlspecialchars($b['booth_number'])) ?>" class="btn" style="background: #0c2340; color: #ffffff; font-weight: 700; font-size: 0.85rem; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none;">
                                Visit Stand &rarr;
                            </a>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>
