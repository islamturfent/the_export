<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Header Banner -->
    <div class="card" style="padding: 2.5rem; margin-bottom: 2.5rem; border-top: 4px solid var(--brand-primary); background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(16, 185, 129, 0.05) 100%);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <span class="badge" style="background: var(--bg-main); border: 1px solid var(--border-color); font-weight: 700; font-size: 0.8rem;">
                        <?= !empty($collection['target_country']) ? '🌍 ' . e($collection['target_country']) . ' Market Special' : '🌐 Global Export Selection' ?>
                    </span>
                    <span class="badge badge-verified">Verified Supplier Catalog</span>
                </div>
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;"><?= e($collection['name']) ?></h1>
                <?php if (!empty($collection['description'])): ?>
                    <p style="color: var(--text-secondary); font-size: 1rem; max-width: 750px; line-height: 1.5; margin-bottom: 1.5rem;">
                        <?= e($collection['description']) ?>
                    </p>
                <?php endif; ?>

                <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; font-size: 0.9rem;">
                    <div>
                        <span style="color: var(--text-muted);">Manufactured by:</span>
                        <strong>
                            <a href="<?= url('/showroom/' . e($collection['company_slug'])) ?>" style="color: inherit; text-decoration: underline;">
                                <?= e($collection['company_name']) ?>
                            </a>
                        </strong>
                        <span class="badge badge-verified" style="font-size: 0.7rem; margin-left: 0.25rem;">✓ Verified</span>
                    </div>
                    <?php if (!empty($collection['company_country'])): ?>
                        <div>
                            <span style="color: var(--text-muted);">Origin:</span>
                            <strong><?= e($collection['company_country']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.5rem; min-width: 200px;">
                <a href="<?= url('/showroom/' . e($collection['company_slug'])) ?>" class="btn btn-outline-dark" style="text-align: center;">
                    🏢 View Full Showroom
                </a>
                <a href="<?= url('/rfqs/create') ?>" class="btn btn-primary" style="text-align: center;">
                    📩 Request Wholesale Quote
                </a>
            </div>
        </div>
    </div>

    <!-- Product Grid -->
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="font-size: 1.3rem; font-weight: 700; margin: 0;">Featured Products (<?= count($products) ?>)</h2>
        <span style="font-size: 0.85rem; color: var(--text-muted);">Wholesale B2B Pricing & Specifications</span>
    </div>

    <?php if (empty($products)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <p style="color: var(--text-muted);">No products currently listed in this collection.</p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
            <?php foreach ($products as $p): ?>
                <?php 
                    $displayPrice = $p['custom_price'] !== null ? (float)$p['custom_price'] : (float)$p['base_price'];
                ?>
                <div class="card" style="padding: 0; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.2s, box-shadow 0.2s;">
                    <!-- Image -->
                    <div style="height: 180px; background: var(--bg-surface); position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                        <?php if (!empty($p['images']) || !empty($p['image_url'])): ?>
                            <img src="<?= e($p['image_url'] ?: '/assets/img/product-placeholder.png') ?>" alt="<?= e($p['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="font-size: 3rem; opacity: 0.3;">📦</div>
                        <?php endif; ?>

                        <?php if ($p['custom_price'] !== null): ?>
                            <span class="badge" style="position: absolute; top: 10px; right: 10px; background: var(--brand-primary); color: #fff; font-weight: 700; font-size: 0.75rem;">
                                Collection Special
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Details -->
                    <div style="padding: 1.25rem; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.25rem;">
                                <?= e($p['category_name']) ?>
                            </div>
                            <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.5rem; line-height: 1.3;">
                                <a href="<?= url('/product/' . e($p['slug'])) ?>" style="color: inherit; text-decoration: none;">
                                    <?= e($p['title']) ?>
                                </a>
                            </h3>

                            <?php if (!empty($p['sku'])): ?>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                                    SKU: <code><?= e($p['sku']) ?></code>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="border-top: 1px solid var(--border-color); padding-top: 0.75rem; margin-top: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 0.75rem;">
                                <div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Wholesale Price</div>
                                    <strong style="font-size: 1.25rem; color: var(--brand-primary);">
                                        <?= e($p['currency']) ?> $<?= number_format($displayPrice, 2) ?>
                                    </strong>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Min. Order (MOQ)</div>
                                    <span style="font-weight: 600; font-size: 0.85rem;">
                                        <?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?>
                                    </span>
                                </div>
                            </div>

                            <a href="<?= url('/product/' . e($p['slug'])) ?>" class="btn btn-outline-dark btn-sm" style="width: 100%; text-align: center; font-weight: 600;">
                                View Specifications →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
