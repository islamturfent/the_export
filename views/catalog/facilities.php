<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🏭 Production Facilities & Capacities</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Showcase your factory infrastructure, machine parks, and covered industrial areas to global buyers</p>
            </div>
            <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Catalog</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left: Facilities List -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Active Industrial Facilities (<?= count($facilities) ?>)</h3>
                
                <?php if (empty($facilities)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">No facilities added yet. Use the form on the right to list your manufacturing plants.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($facilities as $fac): ?>
                            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; background: var(--bg-surface-muted);">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                                    <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0;"><?= e($fac['facility_name']) ?></h4>
                                    <span class="badge badge-verified"><?= strtoupper(e($fac['facility_type'])) ?></span>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.5rem;">
                                    📍 <?= e($fac['city'] ? $fac['city'] . ', ' : '') ?><?= e($fac['country_code']) ?> &bull;
                                    Area: <strong><?= $fac['area_sqm'] ? number_format($fac['area_sqm']) . ' m²' : 'N/A' ?></strong> &bull;
                                    Workers: <strong><?= $fac['worker_count'] ? number_format($fac['worker_count']) : 'N/A' ?></strong>
                                </div>
                                <?php if (!empty($fac['annual_capacity'])): ?>
                                    <div style="font-size: 0.85rem; margin-bottom: 0.35rem;">
                                        Annual Capacity: <strong><?= e($fac['annual_capacity']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($fac['machinery_summary'])): ?>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-color); padding-top: 0.5rem; margin-top: 0.5rem;">
                                        <strong>Machinery:</strong> <?= e($fac['machinery_summary']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Add Facility Form -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">+ Add New Facility</h3>
                
                <form action="<?= url('/catalog/facilities/store') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="fac-name">Facility Name *</label>
                        <input type="text" id="fac-name" name="facility_name" class="form-control" required placeholder="e.g. Bursa Spinning Plant 1">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="fac-type">Facility Type</label>
                        <select id="fac-type" name="facility_type" class="form-select">
                            <option value="factory">Manufacturing Plant / Factory</option>
                            <option value="warehouse">Logistics Warehouse / Silo</option>
                            <option value="rd_center">R&D / Testing Laboratory</option>
                            <option value="showroom">Showroom & Design Studio</option>
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label class="form-label" for="fac-country">Country</label>
                            <select id="fac-country" name="country_code" class="form-select">
                                <option value="TR">Turkiye (TR)</option>
                                <option value="DE">Germany (DE)</option>
                                <option value="IT">Italy (IT)</option>
                                <option value="GB">United Kingdom (GB)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="fac-city">City</label>
                            <input type="text" id="fac-city" name="city" class="form-control" placeholder="e.g. Bursa">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label class="form-label" for="fac-area">Covered Area (m²)</label>
                            <input type="number" id="fac-area" name="area_sqm" class="form-control" placeholder="e.g. 25000">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="fac-workers">Workforce Count</label>
                            <input type="number" id="fac-workers" name="worker_count" class="form-control" placeholder="e.g. 180">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="fac-cap">Annual Output Capacity</label>
                        <input type="text" id="fac-cap" name="annual_capacity" class="form-control" placeholder="e.g. 2,000,000 meters / year">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="fac-mach">Machinery & Lines Summary</label>
                        <textarea id="fac-mach" name="machinery_summary" class="form-control" rows="2" placeholder="e.g. 40x Picanol Airjet Looms, Monforts Stenters"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">Save Facility &rarr;</button>
                </form>
            </div>
        </div>
    </div>
</div>
