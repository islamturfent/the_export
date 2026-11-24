<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📑 Commercial Orders & Export Contracts</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage international wholesale purchase orders, proforma invoices, milestone payments, and shipments</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/orders/create') ?>" class="btn btn-sm btn-primary">
                    + Draft New Commercial Order
                </a>
                <a href="<?= url('/logistics') ?>" class="btn btn-sm btn-outline-dark">
                    🚢 Logistics & Containers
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
        <a href="<?= url('/orders?tab=all') ?>" class="btn btn-sm <?= $currentTab === 'all' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            All Orders (<?= count($orders) ?>)
        </a>
        <a href="<?= url('/orders?tab=buyer') ?>" class="btn btn-sm <?= $currentTab === 'buyer' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            🛒 Buying Orders (We are Buyer)
        </a>
        <a href="<?= url('/orders?tab=supplier') ?>" class="btn btn-sm <?= $currentTab === 'supplier' ? 'btn-primary' : 'btn-outline-dark' ?>" style="border-bottom-left-radius: 0; border-bottom-right-radius: 0;">
            🏭 Production Orders (We are Supplier)
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="card" style="padding: 3.5rem; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 0.5rem;">📑</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No Commercial Orders Found</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; max-width: 500px; margin: 0 auto 1.5rem;">
                Create commercial purchase contracts directly from approved quotations, samples, or manual drafting to initiate production, escrow milestones, and freight logistics.
            </p>
            <a href="<?= url('/orders/create') ?>" class="btn btn-primary">
                + Draft New Commercial Order
            </a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow: hidden;">
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Counterpart</th>
                            <th>Incoterm & Terms</th>
                            <th>Total Amount</th>
                            <th>Status Stage</th>
                            <th>Milestones & QA</th>
                            <th>Shipments</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <?php 
                                $isSupplier = (int)$o['supplier_company_id'] === (int)$companyId;
                            ?>
                            <tr>
                                <td>
                                    <strong>
                                        <a href="<?= url('/orders/' . (int)$o['id']) ?>" style="color: inherit; text-decoration: none;">
                                            <?= e($o['order_number']) ?>
                                        </a>
                                    </strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        <?= date('M d, Y', strtotime($o['created_at'])) ?> • <?= (int)$o['item_count'] ?> lines
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isSupplier): ?>
                                        <span style="color: var(--text-muted);">Buyer:</span>
                                        <strong><?= e($o['buyer_name']) ?></strong> (<?= e($o['buyer_country']) ?>)
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Supplier:</span>
                                        <strong><?= e($o['supplier_name']) ?></strong> (<?= e($o['supplier_country']) ?>)
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                                        <?= e($o['incoterm']) ?>
                                    </span>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                                        <?= str_replace('_', ' ', e($o['payment_terms'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="font-size: 0.95rem; color: var(--brand-primary);">
                                        <?= e($o['currency']) ?> $<?= number_format((float)$o['total_amount'], 2) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php
                                        $statusBadges = [
                                            'draft' => 'background: #f1f5f9; color: #475569;',
                                            'confirmed' => 'background: #dbeafe; color: #1e40af;',
                                            'in_production' => 'background: #fef3c7; color: #92400e;',
                                            'quality_check' => 'background: #e0e7ff; color: #3730a3;',
                                            'ready_for_shipment' => 'background: #ccfbf1; color: #115e59;',
                                            'in_transit' => 'background: #dbeafe; color: #1d4ed8;',
                                            'customs_clearance' => 'background: #fed7aa; color: #9a3412;',
                                            'delivered' => 'background: #dcfce7; color: #166534;',
                                            'completed' => 'background: #dcfce7; color: #166534;',
                                            'cancelled' => 'background: #fee2e2; color: #991b1b;',
                                        ];
                                        $badgeStyle = $statusBadges[$o['status']] ?? 'background: var(--bg-surface);';
                                    ?>
                                    <span class="badge" style="<?= $badgeStyle ?> font-weight: 700; font-size: 0.75rem;">
                                        <?= str_replace('_', ' ', ucfirst(e($o['status']))) ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem;">
                                        🔍 QA Audits: <strong><?= (int)$o['inspection_count'] ?></strong>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem;">
                                        🚢 Containers: <strong><?= (int)$o['shipment_count'] ?></strong>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.35rem;">
                                        <a href="<?= url('/orders/' . (int)$o['id']) ?>" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                            Manage
                                        </a>
                                        <a href="<?= url('/orders/' . (int)$o['id'] . '/proforma') ?>" target="_blank" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                            📄 Proforma
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
