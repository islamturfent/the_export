<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">❤️ Saved Favorites</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Bookmarked commercial products and supplier catalogs for ongoing procurement</p>
            </div>
            <a href="<?= url('/marketplace') ?>" class="btn btn-sm btn-outline-dark">&larr; Marketplace</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($favorites)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🤍</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No saved products yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Click "Add to Favorites" on any product page to save it to your wishlist.</p>
            <a href="<?= url('/marketplace') ?>" class="btn btn-primary btn-sm">Explore Marketplace &rarr;</a>
        </div>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($favorites as $f): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <span style="font-size: 0.8rem; color: var(--text-muted);">Saved <?= date('M d, Y', strtotime($f['saved_at'])) ?></span>
                            <?php if ($f['verification_badge']): ?>
                                <span class="badge badge-verified" style="font-size: 0.7rem;">✓ Verified</span>
                            <?php endif; ?>
                        </div>

                        <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                            <a href="<?= url('/product/' . e($f['slug'])) ?>"><?= e($f['title']) ?></a>
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                            Supplier: <strong><?= e($f['company_name']) ?></strong> (<?= e($f['country_code']) ?>)
                        </p>
                    </div>

                    <div style="border-top: 1px solid var(--border-color); padding-top: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span style="font-size: 1.2rem; font-weight: 800; color: var(--brand-primary);">
                                <?= e($f['currency']) ?> $<?= number_format((float)$f['base_price'], 2) ?>
                            </span>
                            <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">MOQ: <?= number_format($f['moq']) ?></span>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="<?= url('/product/' . e($f['slug'])) ?>" class="btn btn-sm btn-primary">View &rarr;</a>
                            <form action="<?= url('/marketplace/favorite') ?>" method="POST" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$f['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-dark" title="Remove">✕</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
