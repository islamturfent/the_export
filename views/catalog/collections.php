<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📁 Country & Buyer Product Collections</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Create market-specific catalogs, tailored country showcases, and private buyer offerings with customized pricing</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/catalog/collections/create') ?>" class="btn btn-sm btn-primary">
                    + Create New Collection
                </a>
                <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Catalog
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Flash Messages -->
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #fee2e2; border: 1px solid #f87171; color: #991b1b;">
            ⚠️ <?= e($msg) ?>
        </div>
    <?php endif; ?>
    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #dcfce7; border: 1px solid #4ade80; color: #166534;">
            ✅ <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($collections)): ?>
        <div class="card" style="padding: 3.5rem; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 1rem;">🌍</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No Collections Created Yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; max-width: 500px; margin: 0 auto 1.5rem;">
                Curate tailored product selections for specific export markets (e.g., German Summer Collection) or specific key account buyers with custom wholesale pricing.
            </p>
            <a href="<?= url('/catalog/collections/create') ?>" class="btn btn-primary">
                + Create Your First Collection
            </a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.5rem;">
            <?php foreach ($collections as $col): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid var(--brand-primary); padding: 1.5rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.75rem;">
                            <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700; font-size: 0.75rem;">
                                <?= !empty($col['target_country']) ? '🌍 ' . e($col['target_country']) : '🌐 Global' ?>
                            </span>
                            <span class="badge <?= $col['access_type'] === 'public' ? 'badge-verified' : 'badge-supplier' ?>" style="font-size: 0.7rem;">
                                <?= ucfirst(str_replace('_', ' ', e($col['access_type']))) ?>
                            </span>
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">
                            <a href="<?= url('/catalog/collections/' . (int)$col['id']) ?>" style="color: inherit; text-decoration: none;">
                                <?= e($col['name']) ?>
                            </a>
                        </h3>

                        <?php if (!empty($col['description'])): ?>
                            <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 1rem;">
                                <?= e(mb_strimwidth($col['description'], 0, 110, '...')) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($col['customer_name'])): ?>
                            <div style="font-size: 0.8rem; margin-bottom: 0.75rem; background: rgba(37, 99, 235, 0.08); padding: 0.35rem 0.65rem; border-radius: 4px; color: #1e40af;">
                                👤 Dedicated Buyer: <strong><?= e($col['customer_name']) ?></strong>
                            </div>
                        <?php endif; ?>

                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                            📦 Products Included: <strong style="color: var(--text-primary);"><?= (int)$col['product_count'] ?> items</strong>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 0.5rem;">
                        <div style="display: flex; gap: 0.5rem; justify-content: space-between; align-items: center;">
                            <div style="display: flex; gap: 0.4rem;">
                                <a href="<?= url('/catalog/collections/' . (int)$col['id']) ?>" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                    Manage
                                </a>
                                <a href="<?= url('/collections/' . e($col['access_token'])) ?>" target="_blank" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                    🔗 Share Link
                                </a>
                                <a href="<?= url('/catalog/pdf-export?collection_id=' . (int)$col['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                    📄 PDF
                                </a>
                            </div>
                            <form action="<?= url('/catalog/collections/delete/' . (int)$col['id']) ?>" method="POST" onsubmit="return confirm('Delete this collection?');" style="margin: 0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-dark" style="color: #ef4444; font-size: 0.75rem; padding: 4px 8px;">✕</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
