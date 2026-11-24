<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🚢 Logistics, Containers & Quality Audits</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Global tracking of ocean containers, air cargo, Bill of Lading (B/L) releases, and pre-shipment inspections</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/track') ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                    🔍 Public Container Tracker
                </a>
                <a href="<?= url('/orders') ?>" class="btn btn-sm btn-primary">
                    Orders Board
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

    <!-- Active Shipments Section -->
    <div class="card" style="padding: 0; margin-bottom: 2.5rem; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">🚢 Active Container & Cargo Shipments (<?= count($shipments) ?>)</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Real-time ocean, air, and multimodal freight</span>
        </div>

        <?php if (empty($shipments)): ?>
            <div style="padding: 3rem; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🚢</div>
                <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">No Active Shipments Logged</h4>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">Shipments will appear here once booked or dispatched from your commercial orders.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Shipment / Order</th>
                            <th>Carrier & Transport</th>
                            <th>Container / B/L</th>
                            <th>Route (POL → POD)</th>
                            <th>Schedule (ETD / ETA)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shipments as $shp): ?>
                            <tr>
                                <td>
                                    <strong><?= e($shp['shipment_number']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        Order: <a href="<?= url('/orders/' . (int)$shp['order_id']) ?>" style="color: inherit; text-decoration: underline;"><?= e($shp['order_number']) ?></a>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= e($shp['carrier_name']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                        <?= strtoupper(str_replace('_', ' ', e($shp['transport_mode']))) ?>
                                        <?php if ($shp['vessel_name']): ?>
                                            • <?= e($shp['vessel_name']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($shp['container_number']): ?>
                                        <div style="color: #2563eb; font-weight: 700;"><code><?= e($shp['container_number']) ?></code></div>
                                    <?php endif; ?>
                                    <?php if ($shp['bill_of_lading_number']): ?>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">B/L: <?= e($shp['bill_of_lading_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e($shp['port_of_loading']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--brand-primary); font-weight: 600;">➔ <?= e($shp['port_of_discharge']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.75rem;">
                                        ETD: <?= e($shp['departure_date'] ?: 'TBD') ?><br>
                                        ETA: <strong><?= e($shp['arrival_date'] ?: 'TBD') ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= in_array($shp['status'], ['in_transit', 'arrived_at_port', 'delivered']) ? 'badge-verified' : 'badge-supplier' ?>" style="font-weight: 700; font-size: 0.75rem;">
                                        <?= str_replace('_', ' ', strtoupper(e($shp['status']))) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= url('/orders/' . (int)$shp['order_id']) ?>" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 3px 8px;">
                                        Order Hub →
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quality Inspections Audit Trail Section -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">🔍 Pre-Shipment Quality Inspections & AQL 2.5 Audits</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Defect classification and shippability verification</span>
        </div>

        <?php if (empty($inspections)): ?>
            <div style="padding: 3rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No quality inspections logged yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Audit Type</th>
                            <th>Inspector / Organization</th>
                            <th>Standard & Sample</th>
                            <th>Defects Breakdown</th>
                            <th>Result</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inspections as $qi): ?>
                            <tr>
                                <td>
                                    <strong><a href="<?= url('/orders/' . (int)$qi['order_id']) ?>" style="color: inherit; text-decoration: underline;"><?= e($qi['order_number']) ?></a></strong>
                                </td>
                                <td><strong><?= str_replace('_', ' ', strtoupper(e($qi['inspection_type']))) ?></strong></td>
                                <td>
                                    <?= e($qi['inspector_name'] ?: 'Official Auditor') ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= str_replace('_', ' ', ucfirst(e($qi['inspector_type']))) ?></div>
                                </td>
                                <td>
                                    <?= e($qi['inspection_standard']) ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= (int)$qi['sample_size'] ?> pcs sampled</div>
                                </td>
                                <td>
                                    <span style="color: #ef4444; font-weight: 700;"><?= (int)$qi['critical_defects'] ?> Critical</span> •
                                    <span style="color: #f59e0b; font-weight: 700;"><?= (int)$qi['major_defects'] ?> Major</span> •
                                    <span style="color: var(--text-secondary);"><?= (int)$qi['minor_defects'] ?> Minor</span>
                                </td>
                                <td>
                                    <span class="badge <?= $qi['result'] === 'passed' ? 'badge-verified' : 'badge-buyer' ?>" style="font-weight: 700;">
                                        <?= strtoupper(e($qi['result'])) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($qi['inspection_date'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
