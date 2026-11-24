<div class="container" style="padding: 3rem 1.5rem; max-width: 900px; margin: 0 auto;">
    
    <div style="text-align: center; margin-bottom: 2.5rem;">
        <span class="badge badge-verified" style="font-size: 0.8rem; margin-bottom: 0.5rem; display: inline-block;">
            🌐 Global B2B Supply Chain Infrastructure
        </span>
        <h1 style="font-size: 2rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.5rem;">
            Container & Bill of Lading (B/L) Tracking
        </h1>
        <p style="color: var(--text-secondary); font-size: 1rem;">
            Real-time milestone visibility for ocean containers, air waybills, and international freight
        </p>
    </div>

    <!-- Search Box -->
    <div class="card" style="padding: 2rem; margin-bottom: 2.5rem; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
        <form action="<?= url('/track') ?>" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <input type="text" name="q" value="<?= e($query) ?>" placeholder="Enter Container Number (e.g. MSKU9876543), B/L Number, or Shipment Ref..." required class="form-control" style="flex: 1; min-width: 280px; font-size: 1rem; padding: 0.8rem 1rem; border-radius: 8px;">
            <button type="submit" class="btn btn-primary" style="padding: 0.8rem 2rem; font-weight: 700; font-size: 1rem;">
                🔍 Track Freight
            </button>
        </form>
    </div>

    <?php if (!empty($query) && !$shipment): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔍</div>
            <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">No Shipment Found for "<?= e($query) ?>"</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; max-width: 450px; margin: 0 auto;">
                Please verify the container code or Bill of Lading reference. Tracking codes are case-insensitive and provided upon customs clearance.
            </p>
        </div>
    <?php elseif ($shipment): ?>
        <!-- Shipment Card -->
        <div class="card" style="padding: 2rem; border-top: 4px solid var(--brand-primary); margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                        Shipment Ref: <?= e($shipment['shipment_number']) ?>
                    </span>
                    <span class="badge badge-verified" style="font-size: 0.75rem; margin-left: 0.25rem;">
                        <?= strtoupper(str_replace('_', ' ', e($shipment['transport_mode']))) ?>
                    </span>
                    <h2 style="font-size: 1.5rem; font-weight: 800; margin: 0.5rem 0 0.25rem;">
                        <?= e($shipment['carrier_name']) ?>
                        <?php if ($shipment['vessel_name']): ?>
                            • Vessel: <?= e($shipment['vessel_name']) ?>
                        <?php endif; ?>
                    </h2>
                    <div style="font-size: 0.85rem; color: var(--text-secondary);">
                        Order #<?= e($shipment['order_number']) ?> • Exporter: <strong><?= e($shipment['supplier_name']) ?></strong> (<?= e($shipment['supplier_country']) ?>)
                    </div>
                </div>

                <div style="text-align: right;">
                    <span class="badge" style="background: #dbeafe; color: #1e40af; font-size: 0.9rem; font-weight: 800; padding: 6px 14px; border-radius: 6px;">
                        <?= str_replace('_', ' ', strtoupper(e($shipment['status']))) ?>
                    </span>
                </div>
            </div>

            <!-- Milestone Progress Bar -->
            <?php
                $stages = ['booking_confirmed', 'cargo_received', 'loaded_on_board', 'in_transit', 'arrived_at_port', 'customs_cleared', 'delivered'];
                $stageLabels = [
                    'booking_confirmed' => 'Booking Confirmed',
                    'cargo_received' => 'Received at CFS',
                    'loaded_on_board' => 'Loaded On-Board',
                    'in_transit' => 'In Ocean Transit',
                    'arrived_at_port' => 'Port of Discharge',
                    'customs_cleared' => 'Customs Cleared',
                    'delivered' => 'Delivered'
                ];
                $currIdx = array_search($shipment['status'], $stages);
                if ($currIdx === false) $currIdx = 0;
            ?>
            <div style="margin-bottom: 2rem;">
                <div style="display: flex; gap: 0.35rem; overflow-x: auto; padding-bottom: 0.5rem;">
                    <?php foreach ($stages as $idx => $stg): ?>
                        <?php 
                            $isPassed = $idx <= $currIdx;
                            $isCurrent = $idx === $currIdx;
                        ?>
                        <div style="flex: 1; min-width: 100px; text-align: center; padding: 0.5rem 0.25rem; border-radius: 6px; font-size: 0.7rem; font-weight: 700; background: <?= $isCurrent ? 'var(--brand-primary); color: #fff;' : ($isPassed ? '#dcfce7; color: #166534;' : 'var(--bg-surface); color: var(--text-muted);') ?> border: 1px solid var(--border-color);">
                            <?= $stageLabels[$stg] ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Key Logistics Metadata Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; font-size: 0.85rem; background: var(--bg-surface); padding: 1.5rem; border-radius: 8px;">
                <div>
                    <span style="color: var(--text-muted); display: block;">Port of Loading (POL):</span>
                    <strong style="font-size: 1rem;"><?= e($shipment['port_of_loading']) ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block;">Port of Discharge (POD):</span>
                    <strong style="font-size: 1rem; color: var(--brand-primary);"><?= e($shipment['port_of_discharge']) ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block;">Container Number:</span>
                    <code style="font-size: 1rem; font-weight: 700; color: #2563eb;"><?= e($shipment['container_number'] ?: 'LCL / General Cargo') ?></code>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block;">Bill of Lading (B/L):</span>
                    <code style="font-size: 0.95rem; font-weight: 700;"><?= e($shipment['bill_of_lading_number'] ?: 'Pending Release') ?></code>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block;">Estimated Departure (ETD):</span>
                    <strong><?= e($shipment['departure_date'] ?: 'TBD') ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block;">Estimated Arrival (ETA):</span>
                    <strong><?= e($shipment['arrival_date'] ?: 'TBD') ?></strong>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>
