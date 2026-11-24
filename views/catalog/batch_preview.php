<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🔍 CSV Import Preview & Validation</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Review data integrity, deduplication forecasts, and validation errors before committing</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/catalog/batch-import') ?>" class="btn btn-sm btn-outline-dark">
                    ← Discard & Back
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card" style="padding: 1.25rem;">
            <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Total Rows</div>
            <div style="font-size: 1.75rem; font-weight: 800; margin-top: 0.25rem;"><?= (int)$stats['total'] ?></div>
        </div>
        <div class="card" style="padding: 1.25rem; border-left: 4px solid var(--brand-primary);">
            <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Valid Rows</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--brand-primary); margin-top: 0.25rem;"><?= (int)$stats['valid'] ?></div>
        </div>
        <div class="card" style="padding: 1.25rem; border-left: 4px solid #ef4444;">
            <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Rows with Errors</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #ef4444; margin-top: 0.25rem;"><?= (int)$stats['invalid'] ?></div>
        </div>
    </div>

    <!-- Preview Table -->
    <div class="card" style="padding: 0; margin-bottom: 2rem; overflow: hidden;">
        <div style="padding: 1rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.05rem; font-weight: 700; margin: 0;">📋 Rows Verification Table (<?= e($originalFilename) ?>)</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Review before synchronizing to live catalog</span>
        </div>

        <div class="table-responsive">
            <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Forecast</th>
                        <th>SKU</th>
                        <th>Product Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>MOQ</th>
                        <th>HS Code</th>
                        <th>Status / Validation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parsedRows as $idx => $r): ?>
                        <tr style="<?= !empty($r['errors']) ? 'background: #fef2f2;' : '' ?>">
                            <td style="color: var(--text-muted);"><?= $idx + 1 ?></td>
                            <td>
                                <?php if (!empty($r['errors'])): ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-weight: 700;">Blocked</span>
                                <?php elseif ($r['action'] === 'update'): ?>
                                    <span class="badge" style="background: #dbeafe; color: #1e40af; font-weight: 700;">↻ Update SKU</span>
                                <?php else: ?>
                                    <span class="badge badge-verified" style="font-weight: 700;">+ New Product</span>
                                <?php endif; ?>
                            </td>
                            <td><code><?= e($r['sku'] ?: 'AUTO-GEN') ?></code></td>
                            <td>
                                <strong><?= e($r['title'] ?: '<empty>') ?></strong>
                                <?php if (!empty($r['description'])): ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($r['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>Cat #<?= (int)$r['category_id'] ?></td>
                            <td><strong><?= e($r['currency']) ?> <?= number_format((float)$r['base_price'], 2) ?></strong></td>
                            <td><?= (int)$r['moq'] ?> <?= e($r['moq_unit']) ?></td>
                            <td><?= e($r['hs_code'] ?: '-') ?></td>
                            <td>
                                <?php if (!empty($r['errors'])): ?>
                                    <div style="color: #dc2626; font-size: 0.75rem; font-weight: 600;">
                                        <?= implode('; ', array_map('htmlspecialchars', $r['errors'])) ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--brand-primary); font-size: 0.75rem; font-weight: 600;">✓ Ready to sync</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Confirmation Toolbar -->
    <div class="card" style="padding: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="font-weight: 700;">Ready to proceed with catalog synchronization?</div>
            <div style="font-size: 0.8rem; color: var(--text-secondary);">
                <?= (int)$stats['valid'] ?> products will be processed (new items created, existing SKUs updated). <?= (int)$stats['invalid'] ?> invalid rows will be skipped.
            </div>
        </div>
        <div style="display: flex; gap: 0.75rem;">
            <a href="<?= url('/catalog/batch-import') ?>" class="btn btn-outline-dark">Cancel</a>
            <form action="<?= url('/catalog/batch-import/process') ?>" method="POST" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="payload" value="<?= e($rawCsvPayload) ?>">
                <input type="hidden" name="filename" value="<?= e($originalFilename) ?>">
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.75rem; font-weight: 700;">
                    🚀 Confirm & Commit Import (<?= (int)$stats['valid'] ?> Items)
                </button>
            </form>
        </div>
    </div>
</div>
