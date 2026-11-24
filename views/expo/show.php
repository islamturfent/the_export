<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <div style="margin-bottom: 1.5rem;">
            <a href="<?= url('/expo') ?>" style="color: #64748b; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                ← Back to All Virtual Expos
            </a>
        </div>

        <!-- Exhibition Overview Header -->
        <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 2.5rem; margin-bottom: 2rem; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <span style="background: #eef3f8; color: #0c2340; font-size: 0.8rem; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 4px; text-transform: uppercase;">
                        <?= htmlspecialchars($exhibition['featured_sector'] ?? 'B2B Trade') ?>
                    </span>
                    <h1 style="font-size: 2rem; font-weight: 800; color: #0c2340; margin: 0.5rem 0 0.5rem 0; letter-spacing: -0.01em;">
                        <?= htmlspecialchars($exhibition['title']) ?>
                    </h1>
                    <p style="font-size: 1.05rem; color: #f68b1f; font-weight: 600; margin: 0 0 1rem 0;">
                        <?= htmlspecialchars($exhibition['tagline'] ?? '') ?>
                    </p>
                </div>

                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #eafaf1; color: #27ae60; border: 1px solid #c7f0db; padding: 0.4rem 0.85rem; border-radius: 20px; font-weight: 700; font-size: 0.85rem;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #27ae60;"></span> Exhibition Live Now
                </div>
            </div>

            <p style="color: #475569; font-size: 0.95rem; line-height: 1.6; max-width: 850px; margin: 0 0 1.5rem 0;">
                <?= nl2br(htmlspecialchars($exhibition['description'] ?? '')) ?>
            </p>

            <div style="display: flex; gap: 2rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem; font-size: 0.85rem; color: #64748b;">
                <div>
                    <span style="color: #0c2340; font-weight: 700;">Duration:</span>
                    <?= date('d M Y', strtotime($exhibition['start_date'])) ?> – <?= date('d M Y', strtotime($exhibition['end_date'])) ?>
                </div>
                <div>
                    <span style="color: #0c2340; font-weight: 700;">Access:</span>
                    Free for Qualified Commercial Buyers
                </div>
                <div>
                    <span style="color: #0c2340; font-weight: 700;">Security:</span>
                    Verified Factory Standards & Escrow Protection
                </div>
            </div>
        </div>

        <!-- Thematic Halls -->
        <h2 style="font-size: 1.35rem; font-weight: 800; color: #0c2340; margin: 0 0 1.25rem 0;">
            Exhibition Thematic Halls & Pavilions
        </h2>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1.5rem;">
            <?php foreach ($halls as $hall): ?>
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <span style="background: #0c2340; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 0.25rem 0.6rem; border-radius: 4px;">
                                <?= htmlspecialchars($hall['hall_code']) ?>
                            </span>
                            <span style="font-size: 0.8rem; font-weight: 600; color: #64748b;">
                                <?= (int)$hall['booth_count'] ?> Active Booths
                            </span>
                        </div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin: 0 0 0.75rem 0; line-height: 1.3;">
                            <?= htmlspecialchars($hall['name']) ?>
                        </h3>
                        <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5; margin: 0 0 1.25rem 0;">
                            Browse specialized manufacturers and suppliers exhibiting in this sector hall. Meet verified exporters and view digital catalogs.
                        </p>
                    </div>

                    <a href="<?= url('/expo/' . htmlspecialchars($exhibition['slug']) . '/hall/' . htmlspecialchars($hall['hall_code'])) ?>" class="btn" style="display: block; text-align: center; background: #f68b1f; color: #ffffff; font-weight: 700; font-size: 0.88rem; padding: 0.65rem 1rem; border-radius: 8px; text-decoration: none; box-shadow: 0 2px 6px rgba(246, 139, 31, 0.3);">
                        Enter <?= htmlspecialchars($hall['hall_code']) ?> &rarr;
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>
