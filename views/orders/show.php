<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                        Order #<?= e($order['order_number']) ?>
                    </span>
                    <span class="badge badge-verified">
                        <?= e($order['incoterm']) ?> Term
                    </span>
                    <span class="badge" style="background: #dbeafe; color: #1e40af; font-weight: 700;">
                        Stage: <?= str_replace('_', ' ', ucfirst(e($order['status']))) ?>
                    </span>
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= e($order['supplier_name']) ?> ⇄ <?= e($order['buyer_name']) ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    Contract Value: <strong style="color: var(--brand-primary);"><?= e($order['currency']) ?> $<?= number_format((float)$order['total_amount'], 2) ?></strong> • 
                    Payment Terms: <strong><?= str_replace('_', ' ', e($order['payment_terms'])) ?></strong>
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="<?= url('/orders/' . (int)$order['id'] . '/proforma') ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                    📄 Proforma Invoice & Contract
                </a>
                <a href="<?= url('/orders') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Orders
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

    <!-- Order Progress Pipeline Bar -->
    <div class="card" style="padding: 1.5rem; margin-bottom: 2rem;">
        <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.75rem;">
            Order Lifecycle Progress
        </div>
        <?php
            $stages = [
                'confirmed' => '1. Confirmed',
                'in_production' => '2. Production',
                'quality_check' => '3. QA Audit',
                'ready_for_shipment' => '4. Ready',
                'in_transit' => '5. In Transit',
                'customs_clearance' => '6. Customs',
                'delivered' => '7. Delivered'
            ];
            $stageKeys = array_keys($stages);
            $currentIndex = array_search($order['status'], $stageKeys);
            if ($currentIndex === false) $currentIndex = 0;
        ?>
        <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.5rem;">
            <?php foreach ($stageKeys as $idx => $stgKey): ?>
                <?php 
                    $isPassed = $idx <= $currentIndex;
                    $isCurrent = $idx === $currentIndex;
                ?>
                <div style="flex: 1; min-width: 110px; text-align: center; padding: 0.5rem 0.25rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: <?= $isCurrent ? 'var(--brand-primary); color: #fff;' : ($isPassed ? '#dcfce7; color: #166534;' : 'var(--bg-surface); color: var(--text-muted);') ?> border: 1px solid var(--border-color);">
                    <?= $stages[$stgKey] ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Stage Advancer Form -->
        <div style="margin-top: 1rem; display: flex; justify-content: flex-end; align-items: center; gap: 0.5rem;">
            <form action="<?= url('/orders/' . (int)$order['id'] . '/status') ?>" method="POST" style="display: flex; gap: 0.5rem; align-items: center; margin: 0;">
                <?= csrf_field() ?>
                <span style="font-size: 0.8rem; font-weight: 600;">Update Stage:</span>
                <select name="status" class="form-control" style="font-size: 0.8rem; padding: 0.35rem 0.6rem; border-radius: 4px;">
                    <?php foreach ($stages as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                    <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>8. Completed</option>
                    <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-dark">Update</button>
            </form>
        </div>
    </div>

    <!-- Tabbed Hub -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        
        <!-- Left Main: Line Items, Milestones, QA, Shipments -->
        <div>
            <!-- Section 1: Line Items -->
            <div class="card" style="padding: 1.75rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">📦 Order Line Items (<?= count($items) ?> items)</h3>
                <div class="table-responsive">
                    <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Item Title</th>
                                <th>SKU / HS</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><strong><?= e($item['title']) ?></strong></td>
                                    <td>
                                        <code><?= e($item['sku'] ?: 'N/A') ?></code>
                                        <?php if ($item['hs_code']): ?>
                                            <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">HS: <?= e($item['hs_code']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($item['quantity']) ?> <?= e($item['unit']) ?></td>
                                    <td><?= e($order['currency']) ?> $<?= number_format((float)$item['unit_price'], 2) ?></td>
                                    <td><strong style="color: var(--brand-primary);"><?= e($order['currency']) ?> $<?= number_format((float)$item['total_price'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="text-align: right; font-weight: 700;">Total Commercial Value:</td>
                                <td><strong style="font-size: 1.1rem; color: var(--brand-primary);"><?= e($order['currency']) ?> $<?= number_format((float)$order['total_amount'], 2) ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Section 2: Milestone Payment Schedule -->
            <div class="card" style="padding: 1.75rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">💰 Escrow & Milestone Payment Schedule</h3>
                <div class="table-responsive">
                    <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Milestone</th>
                                <th>Share</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($milestones as $m): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($m['title']) ?></strong>
                                        <?php if ($m['paid_at']): ?>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                Paid on <?= date('M d, Y', strtotime($m['paid_at'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (float)$m['percentage'] ?>%</td>
                                    <td><strong><?= e($m['currency']) ?> $<?= number_format((float)$m['amount'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $m['status'] === 'paid' || $m['status'] === 'verified' ? 'badge-verified' : 'badge-supplier' ?>">
                                            <?= ucfirst(e($m['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($m['status'] === 'pending'): ?>
                                            <form action="<?= url('/orders/' . (int)$order['id'] . '/milestones/' . (int)$m['id']) ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="paid">
                                                <button type="submit" class="btn btn-sm btn-primary" style="font-size: 0.75rem; padding: 2px 8px;">
                                                    Mark as Paid
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--brand-primary); font-size: 0.75rem; font-weight: 700;">✓ Settled</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 3: Quality Inspections & Pre-Shipment Audits -->
            <div class="card" style="padding: 1.75rem; margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">🔍 Quality Inspections & AQL 2.5 Audits</h3>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="document.getElementById('qaModal').style.display='block'">+ Record QA Audit</button>
                </div>

                <?php if (empty($inspections)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No quality inspections logged yet for this order. You can log internal factory audits or third-party SGS/Bureau Veritas pre-shipment reports.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Audit Type / Inspector</th>
                                    <th>Standard</th>
                                    <th>Defects (Crit/Maj/Min)</th>
                                    <th>Result</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inspections as $qi): ?>
                                    <tr>
                                        <td>
                                            <strong><?= str_replace('_', ' ', strtoupper(e($qi['inspection_type']))) ?></strong>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                <?= str_replace('_', ' ', ucfirst(e($qi['inspector_type']))) ?> • <?= e($qi['inspector_name'] ?: 'Official Auditor') ?>
                                            </div>
                                        </td>
                                        <td><?= e($qi['inspection_standard']) ?></td>
                                        <td>
                                            <span style="color: #ef4444; font-weight: 700;"><?= (int)$qi['critical_defects'] ?> Crit</span> /
                                            <span style="color: #f59e0b; font-weight: 700;"><?= (int)$qi['major_defects'] ?> Maj</span> /
                                            <span style="color: var(--text-secondary);"><?= (int)$qi['minor_defects'] ?> Min</span>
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

            <!-- Section 4: Freight Logistics & Container Milestones -->
            <div class="card" style="padding: 1.75rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">🚢 Freight Logistics & Container Tracking</h3>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="document.getElementById('shipmentModal').style.display='block'">+ Add Container / Shipment</button>
                </div>

                <?php if (empty($shipments)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No shipments dispatched yet. Once cargo is booked or container is loaded, log tracking and Bill of Lading (B/L) information here.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($shipments as $shp): ?>
                            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; padding: 1.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <strong style="font-size: 1rem;"><?= e($shp['carrier_name']) ?></strong>
                                            <span class="badge badge-verified" style="font-size: 0.7rem;"><?= strtoupper(str_replace('_', ' ', e($shp['transport_mode']))) ?></span>
                                            <span class="badge" style="background: #dbeafe; color: #1e40af; font-size: 0.7rem; font-weight: 700;">
                                                <?= str_replace('_', ' ', strtoupper(e($shp['status']))) ?>
                                            </span>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                            Shipment Ref: <code><?= e($shp['shipment_number']) ?></code>
                                            <?php if ($shp['container_number']): ?>
                                                • Container: <code style="color: #2563eb; font-weight: 700;"><?= e($shp['container_number']) ?></code>
                                            <?php endif; ?>
                                            <?php if ($shp['bill_of_lading_number']): ?>
                                                • B/L No: <code style="font-weight: 700;"><?= e($shp['bill_of_lading_number']) ?></code>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div style="text-align: right; font-size: 0.8rem;">
                                        <form action="<?= url('/logistics/shipments/' . (int)$shp['id'] . '/status') ?>" method="POST" style="margin: 0; display: inline-flex; gap: 0.35rem;">
                                            <?= csrf_field() ?>
                                            <select name="status" class="form-control" style="font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 4px;">
                                                <option value="booking_confirmed" <?= $shp['status'] === 'booking_confirmed' ? 'selected' : '' ?>>Booking Confirmed</option>
                                                <option value="cargo_received" <?= $shp['status'] === 'cargo_received' ? 'selected' : '' ?>>Cargo Received at Warehouse</option>
                                                <option value="loaded_on_board" <?= $shp['status'] === 'loaded_on_board' ? 'selected' : '' ?>>Loaded On-Board Vessel</option>
                                                <option value="in_transit" <?= $shp['status'] === 'in_transit' ? 'selected' : '' ?>>In Transit Ocean / Air</option>
                                                <option value="arrived_at_port" <?= $shp['status'] === 'arrived_at_port' ? 'selected' : '' ?>>Arrived at Destination Port</option>
                                                <option value="customs_cleared" <?= $shp['status'] === 'customs_cleared' ? 'selected' : '' ?>>Customs Cleared</option>
                                                <option value="delivered" <?= $shp['status'] === 'delivered' ? 'selected' : '' ?>>Delivered to Buyer</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 2px 6px;">Save</button>
                                        </form>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; font-size: 0.8rem; border-top: 1px solid var(--border-color); padding-top: 0.75rem;">
                                    <div>
                                        <span style="color: var(--text-muted); display: block;">Port of Loading (POL):</span>
                                        <strong><?= e($shp['port_of_loading']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: var(--text-muted); display: block;">Port of Discharge (POD):</span>
                                        <strong><?= e($shp['port_of_discharge']) ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: var(--text-muted); display: block;">ETD (Departure):</span>
                                        <strong><?= e($shp['departure_date'] ?: 'TBD') ?></strong>
                                    </div>
                                    <div>
                                        <span style="color: var(--text-muted); display: block;">ETA (Arrival):</span>
                                        <strong><?= e($shp['arrival_date'] ?: 'TBD') ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Sidebar: Contract Parties & Conditions -->
        <div>
            <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem;">
                <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem;">🏢 Contract Parties</h4>
                
                <div style="margin-bottom: 1rem;">
                    <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Supplier:</span>
                    <strong style="display: block; font-size: 0.95rem;"><?= e($order['supplier_name']) ?></strong>
                    <div style="font-size: 0.8rem; color: var(--text-secondary);">
                        Origin: <?= e($order['supplier_country']) ?>, <?= e($order['supplier_city'] ?? '') ?><br>
                        Tax ID: <?= e($order['supplier_tax'] ?? 'Verified') ?>
                    </div>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Buyer / Importer:</span>
                    <strong style="display: block; font-size: 0.95rem;"><?= e($order['buyer_name']) ?></strong>
                    <div style="font-size: 0.8rem; color: var(--text-secondary);">
                        Destination: <?= e($order['destination_country']) ?><br>
                        Target Port: <?= e($order['destination_port'] ?: 'Default Seaport') ?>
                    </div>
                </div>
            </div>

            <!-- Proforma Invoice Link -->
            <div class="card" style="padding: 1.5rem; background: var(--bg-surface); text-align: center;">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📄</div>
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.25rem;">Official Proforma Invoice</h4>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1rem;">
                    Download or print the legal export contract and banking wire details for LC/TT opening.
                </p>
                <a href="<?= url('/orders/' . (int)$order['id'] . '/proforma') ?>" target="_blank" class="btn btn-primary btn-sm" style="width: 100%; font-weight: 700;">
                    Open Proforma Invoice & Contract →
                </a>
            </div>
        </div>

    </div>
</div>

<!-- Modal 1: QA Inspection Form -->
<div id="qaModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto;">
    <div style="background: var(--bg-main); max-width: 550px; margin: 3rem auto; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem;">Record Quality Inspection Audit</h3>
        <form action="<?= url('/logistics/inspections/store/' . (int)$order['id']) ?>" method="POST">
            <?= csrf_field() ?>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 600;">Inspection Standard</label>
                <input type="text" name="inspection_standard" value="AQL 2.5 General Level II" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Sample Size (Pieces)</label>
                    <input type="number" name="sample_size" value="125" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Audit Verdict</label>
                    <select name="result" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                        <option value="passed">PASSED (Shippable)</option>
                        <option value="passed_with_conditions">PASSED WITH CONDITIONS</option>
                        <option value="failed">FAILED (Rework Required)</option>
                    </select>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.8rem; font-weight: 600; color: #ef4444;">Critical Defects</label>
                    <input type="number" name="critical_defects" value="0" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.8rem; font-weight: 600; color: #f59e0b;">Major Defects</label>
                    <input type="number" name="major_defects" value="1" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.8rem; font-weight: 600; color: var(--text-secondary);">Minor Defects</label>
                    <input type="number" name="minor_defects" value="3" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 600;">Auditor / Inspector Name</label>
                <input type="text" name="inspector_name" placeholder="e.g. SGS Textile Inspection Services" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('qaModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save QA Audit</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Shipment Dispatch Form -->
<div id="shipmentModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto;">
    <div style="background: var(--bg-main); max-width: 550px; margin: 3rem auto; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem;">Add Container & Shipping Details</h3>
        <form action="<?= url('/logistics/shipments/store/' . (int)$order['id']) ?>" method="POST">
            <?= csrf_field() ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Carrier / Forwarder *</label>
                    <input type="text" name="carrier_name" required placeholder="e.g. Maersk / MSC / Turkish Cargo" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Transport Mode</label>
                    <select name="transport_mode" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                        <option value="sea_fcl">Sea FCL (Full Container)</option>
                        <option value="sea_lcl">Sea LCL (Groupage)</option>
                        <option value="air_cargo">Air Freight Cargo</option>
                        <option value="road_truck">International Truck / CMR</option>
                    </select>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Port of Loading (POL) *</label>
                    <input type="text" name="port_of_loading" required placeholder="e.g. Port of Izmir" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Port of Discharge (POD) *</label>
                    <input type="text" name="port_of_discharge" required placeholder="e.g. Port of Hamburg" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Container Number</label>
                    <input type="text" name="container_number" placeholder="MSKU9876543" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600;">Bill of Lading (B/L) No</label>
                    <input type="text" name="bill_of_lading_number" placeholder="BL-99283741" class="form-control" style="font-size: 0.85rem; padding: 0.5rem;">
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('shipmentModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Container & Dispatch</button>
            </div>
        </form>
    </div>
</div>
