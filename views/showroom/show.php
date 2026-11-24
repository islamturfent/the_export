<div class="hero" style="padding: 4rem 0 3.5rem; text-align: left; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; gap: 1.5rem; align-items: center;">
                <div class="tenant-avatar" style="width: 80px; height: 80px; font-size: 2.25rem;">
                    <?= strtoupper(substr($company['name'], 0, 1)) ?>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.35rem;">
                        <h1 style="font-size: 2rem; font-weight: 800; color: #ffffff;"><?= e($company['name']) ?></h1>
                        <?php if ($company['verification_status'] === 'verified'): ?>
                            <span class="badge badge-verified" style="font-size: 0.85rem; padding: 4px 10px;">
                                ✓ <?= e($company['verification_badge'] ?? 'Verified Enterprise') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p style="color: #cbd5e1; font-size: 0.95rem;">
                        📍 <?= e($company['city'] ? $company['city'] . ', ' : '') ?><?= e($company['country_code']) ?> &bull;
                        Primary: <strong><?= ucfirst(e($company['company_type'])) ?></strong>
                        <?php if (!empty($company['website'])): ?>
                            &bull; 🌐 <a href="<?= e($company['website']) ?>" target="_blank" rel="noopener" style="color: #93c5fd;"><?= e($company['website']) ?></a>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <form action="<?= url('/messages/start') ?>" method="POST" style="margin: 0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="target_company_id" value="<?= (int)$company['id'] ?>">
                    <input type="hidden" name="context_type" value="direct">
                    <input type="hidden" name="subject" value="Commercial Sourcing Inquiry with <?= e($company['name']) ?>">
                    <button type="submit" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                        💬 Contact Supplier
                    </button>
                </form>
                <a href="#catalog" class="btn btn-primary">Browse Catalog (<?= count($products) ?>)</a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Production Facilities & Capacities (Roadmap requirement) -->
    <?php if (!empty($facilities)): ?>
        <section style="margin-bottom: 3rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                <h2 style="font-size: 1.35rem; font-weight: 700;">🏭 Production Facilities & Industrial Capacity</h2>
                <span class="badge badge-buyer">Direct Manufacturing Infrastructure</span>
            </div>

            <div class="card-grid">
                <?php foreach ($facilities as $fac): ?>
                    <div class="card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                            <span class="badge badge-verified"><?= strtoupper(e($fac['facility_type'])) ?></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">📍 <?= e($fac['city'] ?? '') ?>, <?= e($fac['country_code']) ?></span>
                        </div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;"><?= e($fac['facility_name']) ?></h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; background: var(--bg-surface-muted); padding: 0.75rem; border-radius: var(--radius-sm); margin-bottom: 0.75rem; font-size: 0.85rem;">
                            <div>
                                <span style="color: var(--text-muted); display: block;">Covered Area:</span>
                                <strong><?= $fac['area_sqm'] ? number_format($fac['area_sqm']) . ' m²' : 'N/A' ?></strong>
                            </div>
                            <div>
                                <span style="color: var(--text-muted); display: block;">Workforce:</span>
                                <strong><?= $fac['worker_count'] ? number_format($fac['worker_count']) . ' Employees' : 'Confidential' ?></strong>
                            </div>
                        </div>

                        <?php if (!empty($fac['annual_capacity'])): ?>
                            <div style="font-size: 0.85rem; margin-bottom: 0.5rem;">
                                <span style="color: var(--text-muted);">Annual Output Capacity:</span>
                                <strong><?= e($fac['annual_capacity']) ?></strong>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($fac['machinery_summary'])): ?>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); border-top: 1px solid var(--border-color); padding-top: 0.5rem; margin-top: 0.5rem;">
                                <strong>Machinery & Lines:</strong> <?= e($fac['machinery_summary']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Certified Compliance & Standards -->
    <?php if (!empty($certificates)): ?>
        <section style="margin-bottom: 3rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                <h2 style="font-size: 1.35rem; font-weight: 700;">📜 Verified Compliance Standards & Certifications</h2>
                <span class="badge badge-verified">Third-Party Audited</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem;">
                <?php foreach ($certificates as $cert): ?>
                    <div class="card" style="padding: 1.25rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <span style="font-size: 1.25rem;">🏅</span>
                            <strong style="font-size: 1rem;"><?= e($cert['certificate_name']) ?></strong>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                            Issuer: <strong><?= e($cert['issuer'] ?? 'Accredited Body') ?></strong>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--text-muted);">
                            Certificate #: <code><?= e($cert['certificate_number'] ?? 'Verified') ?></code>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Company Published Products (Showroom Catalog) -->
    <section id="catalog">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.35rem; font-weight: 700;">📦 Product Showroom & Collections (<?= count($products) ?>)</h2>
            <span style="font-size: 0.85rem; color: var(--text-secondary);">Direct Export Ready</span>
        </div>

        <?php if (empty($products)): ?>
            <div class="card" style="padding: 2.5rem; text-align: center;">
                <p style="color: var(--text-muted);">This supplier has not published public catalog products yet.</p>
            </div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($products as $p): ?>
                    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <span class="badge badge-buyer" style="margin-bottom: 0.5rem; font-size: 0.7rem;">
                                <?= e($p['category_name']) ?>
                            </span>
                            <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                                <a href="<?= url('/product/' . e($p['slug'])) ?>"><?= e($p['title']) ?></a>
                            </h3>
                            <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                                MOQ: <strong><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></strong> &bull; Lead Time: <strong><?= (int)$p['lead_time_days'] ?> Days</strong>
                            </p>
                        </div>

                        <div style="border-top: 1px solid var(--border-color); padding-top: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">Starting Price</span>
                                <span style="font-size: 1.25rem; font-weight: 800; color: var(--brand-primary);">
                                    <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                </span>
                            </div>
                            <a href="<?= url('/product/' . e($p['slug'])) ?>" class="btn btn-sm btn-primary">Details &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
