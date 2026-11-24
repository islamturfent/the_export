<div class="hero" style="padding: 3.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>⚡ Live Commercial Sourcing Board</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Global RFQ Open Sourcing Pool</h1>
                <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">
                    Browse active commercial purchase requirements posted by vetted international buyers. Submit wholesale quotations directly with your manufacturing terms.
                </p>
            </div>
            <div>
                <a href="<?= url('/rfq/create') ?>" class="btn btn-primary btn-lg">
                    + Post a Request for Quotation (RFQ)
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Search & Filter Bar -->
    <div class="card" style="padding: 1.25rem; margin-bottom: 2rem;">
        <form action="<?= url('/rfq') ?>" method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="rfq-q">Search Requirements</label>
                <input type="text" id="rfq-q" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Search by material, yarn, component, destination...">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="rfq-cat">Category</label>
                <select id="rfq-cat" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= ((int)($filters['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="rfq-inco">Incoterm</label>
                <select id="rfq-inco" name="incoterm" class="form-select">
                    <option value="">All Incoterms</option>
                    <option value="FOB" <?= ($filters['incoterm'] ?? '') === 'FOB' ? 'selected' : '' ?>>FOB (Free on Board)</option>
                    <option value="CIF" <?= ($filters['incoterm'] ?? '') === 'CIF' ? 'selected' : '' ?>>CIF (Cost, Insurance & Freight)</option>
                    <option value="EXW" <?= ($filters['incoterm'] ?? '') === 'EXW' ? 'selected' : '' ?>>EXW (Ex Works)</option>
                    <option value="DDP" <?= ($filters['incoterm'] ?? '') === 'DDP' ? 'selected' : '' ?>>DDP (Delivered Duty Paid)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="height: 42px;">Filter Board</button>
        </form>
    </div>

    <!-- Active RFQ Cards -->
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700;">Active Purchase Inquiries (<?= $totalCount ?>)</h2>
        <span style="font-size: 0.85rem; color: var(--text-muted);">Updated in real-time</span>
    </div>

    <?php if (empty($rfqs)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📋</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No active RFQs match your filters</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Try resetting your filters or check back shortly.</p>
            <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-primary">Reset Filters</a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php foreach ($rfqs as $r): ?>
                <div class="card" style="transition: border-color 0.2s, box-shadow 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 0.75rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span class="badge badge-buyer"><?= e($r['category_name']) ?></span>
                            <span class="badge" style="background: var(--bg-surface-muted); color: var(--text-secondary); border-color: var(--border-color);">
                                🚢 <?= e($r['incoterm']) ?> &bull; Dest: <?= e($r['destination_country']) ?>
                            </span>
                            <?php if ($r['is_masked']): ?>
                                <span class="badge" style="background: #f1f5f9; color: #475569; border-color: #cbd5e1;">
                                    🔒 Confidential Buyer
                                </span>
                            <?php elseif ($r['verification_badge']): ?>
                                <span class="badge badge-verified">
                                    ✓ Verified Buyer
                                </span>
                            <?php endif; ?>
                        </div>

                        <div style="font-size: 0.85rem; color: var(--text-muted);">
                            ⏳ Closes: <strong><?= date('M d, Y', strtotime($r['expires_at'])) ?></strong>
                        </div>
                    </div>

                    <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">
                        <a href="<?= url('/rfq/' . e($r['slug'])) ?>" style="color: var(--text-primary);">
                            <?= e($r['title']) ?>
                        </a>
                    </h3>

                    <p style="font-size: 0.9rem; color: var(--text-secondary); line-height: 1.6; margin-bottom: 1.25rem;">
                        <?= e(substr($r['technical_specifications'], 0, 220)) ?>...
                    </p>

                    <!-- Metrics Ribbon -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                        <div style="display: flex; gap: 2rem; align-items: center;">
                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Required Volume</span>
                                <strong style="font-size: 1.15rem; color: var(--text-primary);"><?= number_format((float)$r['quantity']) ?> <?= e($r['quantity_unit']) ?></strong>
                            </div>

                            <?php if (!empty($r['target_unit_price'])): ?>
                                <div>
                                    <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Target Unit Price</span>
                                    <strong style="font-size: 1.15rem; color: var(--brand-primary);"><?= e($r['currency']) ?> $<?= number_format((float)$r['target_unit_price'], 2) ?></strong>
                                </div>
                            <?php endif; ?>

                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Proposals</span>
                                <strong style="font-size: 1.15rem;"><?= (int)$r['quote_count'] ?> Quotes</strong>
                            </div>
                        </div>

                        <div>
                            <a href="<?= url('/rfq/' . e($r['slug'])) ?>" class="btn btn-primary btn-sm">
                                View Specs & Quote &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
