<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🧪 Sample Requests & Material Evaluations</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage pre-order prototypes, physical fabric swatches, lab dips, and quality sign-offs</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/marketplace') ?>" class="btn btn-sm btn-outline-dark">
                    🔍 Browse Marketplace for Samples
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

    <!-- Tabs -->
    <div style="display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem;">
        <a href="<?= url('/samples?tab=all') ?>" class="btn btn-sm <?= $currentTab === 'all' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            All Requests (<?= count($samples) ?>)
        </a>
        <a href="<?= url('/samples?tab=buyer') ?>" class="btn btn-sm <?= $currentTab === 'buyer' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            📥 Requested by Us (Outgoing)
        </a>
        <a href="<?= url('/samples?tab=supplier') ?>" class="btn btn-sm <?= $currentTab === 'supplier' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            📤 Received from Buyers (Incoming)
        </a>
    </div>

    <?php if (empty($samples)): ?>
        <div class="card" style="padding: 3.5rem; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 0.5rem;">🧪</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No Sample Requests Found</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; max-width: 500px; margin: 0 auto 1.5rem;">
                Request physical samples directly from any verified supplier's product page to test material composition and quality before committing to bulk container orders.
            </p>
            <a href="<?= url('/marketplace') ?>" class="btn btn-primary">
                Explore Marketplace Products
            </a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow: hidden;">
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Sample #</th>
                            <th>Product</th>
                            <th>Counterpart</th>
                            <th>Cost Terms</th>
                            <th>Status</th>
                            <th>Courier / Tracking</th>
                            <th>Evaluation</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($samples as $s): ?>
                            <?php 
                                $isSupplier = (int)$s['supplier_company_id'] === (int)$companyId;
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($s['sample_number']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        <?= date('M d, Y', strtotime($s['created_at'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <strong>
                                        <a href="<?= url('/product/' . e($s['product_slug'])) ?>" style="color: inherit; text-decoration: none;">
                                            <?= e($s['product_title']) ?>
                                        </a>
                                    </strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        Qty: <?= (int)$s['quantity'] ?> <?= e($s['unit']) ?> • SKU: <?= e($s['product_sku'] ?: 'N/A') ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isSupplier): ?>
                                        <span style="color: var(--text-muted);">Buyer:</span>
                                        <strong><?= e($s['buyer_name']) ?></strong> (<?= e($s['buyer_country']) ?>)
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Supplier:</span>
                                        <strong><?= e($s['supplier_name']) ?></strong> (<?= e($s['supplier_country']) ?>)
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-size: 0.7rem;">
                                        <?= ucfirst(str_replace('_', ' ', e($s['cost_type']))) ?>
                                    </span>
                                    <?php if ((float)$s['sample_fee'] > 0): ?>
                                        <div style="font-size: 0.75rem; color: var(--brand-primary); font-weight: 700; margin-top: 2px;">
                                            <?= e($s['currency']) ?> $<?= number_format((float)$s['sample_fee'], 2) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $statusColors = [
                                            'requested' => 'background: #fef3c7; color: #92400e;',
                                            'approved' => 'background: #dbeafe; color: #1e40af;',
                                            'preparing' => 'background: #e0e7ff; color: #3730a3;',
                                            'shipped' => 'background: #d1fae5; color: #065f46;',
                                            'delivered' => 'background: #dcfce7; color: #166534;',
                                            'evaluated' => 'background: #f3e8ff; color: #6b21a8;',
                                            'rejected' => 'background: #fee2e2; color: #991b1b;',
                                        ];
                                        $style = $statusColors[$s['status']] ?? 'background: var(--bg-surface);';
                                    ?>
                                    <span class="badge" style="<?= $style ?> font-weight: 700;">
                                        <?= ucfirst(e($s['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($s['tracking_number'])): ?>
                                        <div><strong><?= e($s['courier_name'] ?: 'Express Courier') ?></strong></div>
                                        <code style="font-size: 0.75rem; color: #2563eb;"><?= e($s['tracking_number']) ?></code>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.75rem;">Pending Dispatch</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($s['evaluation_result']): ?>
                                        <span class="badge <?= $s['evaluation_result'] === 'accepted_for_bulk' ? 'badge-verified' : ($s['evaluation_result'] === 'revision_required' ? 'badge-supplier' : 'badge-buyer') ?>" style="font-size: 0.7rem;">
                                            <?= str_replace('_', ' ', ucfirst(e($s['evaluation_result']))) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.75rem;">Not Evaluated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= url('/samples/' . (int)$s['id']) ?>" class="btn btn-sm btn-outline-dark" style="padding: 4px 10px; font-size: 0.75rem;">
                                        View Details →
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
