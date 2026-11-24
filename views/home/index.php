<!-- Europages-Inspired Hero Section -->
<div class="hero" style="background: linear-gradient(180deg, #0c2340 0%, #112e52 100%); padding: 4rem 0 4.5rem; text-align: center; color: #ffffff;">
    <div class="container">
        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); padding: 0.35rem 1rem; border-radius: 9999px; font-size: 0.85rem; font-weight: 600; margin-bottom: 1.25rem; color: #f68b1f;">
            🌍 European & Global B2B Sourcing Directory
        </div>
        
        <h1 style="font-size: 2.75rem; font-weight: 800; line-height: 1.2; max-width: 900px; margin: 0 auto 1rem; letter-spacing: -0.02em;">
            Find Verified European & Global Manufacturers, Suppliers & Products
        </h1>
        <p style="font-size: 1.15rem; color: #cbd5e1; max-width: 720px; margin: 0 auto 2.5rem; line-height: 1.5;">
            Connect directly with verified manufacturing facilities, request wholesale quotations, and automate your international trade pipeline.
        </p>

        <!-- Europages Dual Search Box -->
        <div style="max-width: 950px; margin: 0 auto 1.5rem; background: #ffffff; padding: 0.5rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.25);">
            <form action="<?= url('/marketplace') ?>" method="GET" style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; margin: 0;">
                
                <!-- Product / Company Input -->
                <div style="flex: 2; min-width: 260px; display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 1.2rem; color: #64748b;"></span>
                    <input type="text" name="q" placeholder="What are you looking for? (e.g. Organic Cotton, Denim, Olive Oil, CNC Machinery)" style="width: 100%; border: none; background: transparent; font-size: 0.95rem; color: #0c2340; outline: none; font-weight: 500;">
                </div>

                <!-- Country / Location Selector -->
                <div style="flex: 1; min-width: 180px; display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 1.2rem; color: #64748b;"></span>
                    <select name="country_code" style="width: 100%; border: none; background: transparent; font-size: 0.9rem; color: #0c2340; outline: none; font-weight: 500; cursor: pointer;">
                        <option value="">All Countries (Global)</option>
                        <option value="DE">Germany (DE)</option>
                        <option value="TR">Turkey (TR)</option>
                        <option value="FR">France (FR)</option>
                        <option value="GB">United Kingdom (GB)</option>
                        <option value="IT">Italy (IT)</option>
                        <option value="ES">Spain (ES)</option>
                        <option value="NL">Netherlands (NL)</option>
                        <option value="US">United States (US)</option>
                    </select>
                </div>

                <!-- Big Orange Search Button -->
                <button type="submit" class="btn btn-primary" style="background: #f68b1f; color: #ffffff; padding: 0.85rem 2rem; border-radius: 8px; font-weight: 700; font-size: 1rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: background 0.2s;">
                    Search ➔
                </button>
            </form>
        </div>

        <!-- Trending Search Tags -->
        <div style="display: flex; gap: 0.5rem; justify-content: center; align-items: center; flex-wrap: wrap; font-size: 0.85rem; color: #cbd5e1;">
            <span style="font-weight: 600; color: #ffffff;">Popular Searches:</span>
            <a href="<?= url('/marketplace?q=textile') ?>" style="color: #f68b1f; text-decoration: none; background: rgba(255,255,255,0.08); padding: 2px 10px; border-radius: 9999px;">Textile & Fabrics</a>
            <a href="<?= url('/marketplace?q=organic') ?>" style="color: #f68b1f; text-decoration: none; background: rgba(255,255,255,0.08); padding: 2px 10px; border-radius: 9999px;">Organic Food</a>
            <a href="<?= url('/marketplace?q=machinery') ?>" style="color: #f68b1f; text-decoration: none; background: rgba(255,255,255,0.08); padding: 2px 10px; border-radius: 9999px;">Industrial Machinery</a>
            <a href="<?= url('/marketplace?q=packaging') ?>" style="color: #f68b1f; text-decoration: none; background: rgba(255,255,255,0.08); padding: 2px 10px; border-radius: 9999px;">Packaging Materials</a>
            <a href="<?= url('/marketplace?q=chemicals') ?>" style="color: #f68b1f; text-decoration: none; background: rgba(255,255,255,0.08); padding: 2px 10px; border-radius: 9999px;">Chemicals</a>
        </div>
    </div>
</div>

<!-- Europages Statistics Ribbon -->
<div style="background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 1.5rem 0;">
    <div class="container">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; text-align: center;">
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #0c2340;"><?= number_format($counts['companies'] ?? 120) ?>+</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 500;">Registered Enterprises</div>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #f68b1f;"><?= number_format($counts['verified'] ?? 85) ?>+</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 500;">Verified Direct Manufacturers</div>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #0066cc;">50+</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 500;">Export Destination Markets</div>
            </div>
            <div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #10b981;">100%</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 500;">Direct Factory Access (0% Middleman)</div>
            </div>
        </div>
    </div>
</div>

<!-- Popular Industrial Sectors (Europages Style) -->
<section style="padding: 3.5rem 0; background: #f8fafc;">
    <div class="container">
        <div style="text-align: center; margin-bottom: 2.5rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; color: #0c2340; margin-bottom: 0.5rem;">
                Browse by B2B Industry Sectors
            </h2>
            <p style="font-size: 0.95rem; color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Explore direct manufacturing capacity across major European and global trade categories
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.25rem;">
            <!-- Sector 1: Textile -->
            <a href="<?= url('/marketplace?sector=textile') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #f68b1f; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🧵</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Textile, Apparel & Fabrics</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Yarn, cotton fabrics, denim, garments, OEM clothing, OEKO-TEX certified lines.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #f68b1f;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 2: Food & Agriculture -->
            <a href="<?= url('/marketplace?sector=food') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #10b981; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🌾</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Food, Agriculture & Commodities</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Olive oil, dried fruits, nuts, grains, organic certified foods, wholesale bulk produce.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #10b981;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 3: Machinery -->
            <a href="<?= url('/marketplace?sector=machinery') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #0066cc; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">⚙️</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Machinery, Industrial & Tools</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">CNC machining, packaging lines, agricultural equipment, precision metal spare parts.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #0066cc;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 4: Chemicals & Polymers -->
            <a href="<?= url('/marketplace?sector=chemicals') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #8b5cf6; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🧪</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Chemicals, Plastics & Raw Materials</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Industrial polymers, masterbatches, detergents, cosmetic bases, coating resins.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #8b5cf6;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 5: Construction -->
            <a href="<?= url('/marketplace?sector=construction') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #d97706; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🏗️</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Building Materials & Construction</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Natural marble, ceramic tiles, aluminum profiles, insulation panels, hardware.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #d97706;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 6: Packaging & Paper -->
            <a href="<?= url('/marketplace?sector=packaging') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #06b6d4; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">📦</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Packaging, Containers & Paper</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Corrugated cartons, biodegradable bags, glass containers, thermoformed blister packs.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #06b6d4;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 7: Electronics & Energy -->
            <a href="<?= url('/marketplace?sector=electronics') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #ef4444; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">⚡</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Electrical, Lighting & Solar Energy</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Cables, industrial LED fixtures, solar photovoltaic modules, switchboards.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #ef4444;">Explore Suppliers &rarr;</div>
            </a>

            <!-- Sector 8: Freight & Logistics -->
            <a href="<?= url('/logistics') ?>" class="card" style="padding: 1.5rem; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; border-top: 3px solid #2563eb; display: block;">
                <div style="font-size: 2.2rem; margin-bottom: 0.5rem;">🚢</div>
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">International Freight & Logistics</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.75rem;">Ocean FCL/LCL, air cargo, intermodal trucking, customs brokerage, B/L tracking.</p>
                <div style="font-size: 0.8rem; font-weight: 600; color: #2563eb;">Track Shipments &rarr;</div>
            </a>
        </div>
    </div>
</section>

<!-- B2B Supply Chain Automations (Highlighted Instead of AI Agents) -->
<section style="padding: 4rem 0; background: #ffffff;">
    <div class="container">
        <div style="text-align: center; margin-bottom: 3rem;">
            <div style="color: #f68b1f; font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                Core Platform Capabilities
            </div>
            <h2 style="font-size: 2rem; font-weight: 800; color: #0c2340; margin-bottom: 0.5rem;">
                Built-In Trade Automations
            </h2>
            <p style="font-size: 1rem; color: var(--text-secondary); max-width: 680px; margin: 0 auto;">
                Eliminate manual paperwork, redundant data entry, and settlement delays with end-to-end B2B trade automations.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
            
            <!-- Automation 1: Automated RFQ Matching -->
            <div class="card" style="padding: 2rem; border-left: 4px solid #f68b1f;">
                <div style="font-size: 2rem; margin-bottom: 0.75rem;">⚡</div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">
                    Automated RFQ & Sourcing Matching
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6;">
                    Buyer specifications are automatically parsed, categorized, and dispatched to certified producers with verified technical capacity. Receive competitive wholesale quotes with zero delay.
                </p>
            </div>

            <!-- Automation 2: Two-Way Catalog & SKU Auto-Sync -->
            <div class="card" style="padding: 2rem; border-left: 4px solid #0066cc;">
                <div style="font-size: 2rem; margin-bottom: 0.75rem;">🔄</div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">
                    Two-Way Catalog & SKU Auto-Sync
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6;">
                    Synchronize your ERP and wholesale inventory with zero duplicate entries. Automated SKU deduplication matches existing items, updates prices, and exports country-specific catalogs.
                </p>
            </div>

            <!-- Automation 3: Automated Freight & Container Tracking -->
            <div class="card" style="padding: 2rem; border-left: 4px solid #10b981;">
                <div style="font-size: 2rem; margin-bottom: 0.75rem;">🚢</div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">
                    Automated Container & Freight Milestones
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6;">
                    Real-time container status updates across major shipping lines (Maersk, MSC, CMA CGM). Track vessel departure, ocean transit, and port arrival without manual dispatcher calls.
                </p>
            </div>

            <!-- Automation 4: Automated Escrow & Milestone Payments -->
            <div class="card" style="padding: 2rem; border-left: 4px solid #8b5cf6;">
                <div style="font-size: 2rem; margin-bottom: 0.75rem;">🛡️</div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">
                    Automated Escrow Milestone Settlement
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6;">
                    Funds are secured in escrow and automatically released upon certified triggers: 30% advance on order confirmation, and 70% balance upon passed AQL 2.5 inspection and B/L verification.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- Verified Companies Showcase -->
<section style="padding: 3.5rem 0; background: #f8fafc;" id="marketplace">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.75rem; font-weight: 800; color: #0c2340; margin-bottom: 0.35rem;">
                    Featured Verified Manufacturers
                </h2>
                <p style="font-size: 0.95rem; color: var(--text-secondary); margin: 0;">
                    Vetted industrial producers ready for export contracts and direct inquiry.
                </p>
            </div>
            <a href="<?= url('/marketplace') ?>" class="btn btn-outline-dark btn-sm">
                View All Verified Suppliers &rarr;
            </a>
        </div>

        <div class="card-grid">
            <?php foreach ($featuredCompanies as $c): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <span class="badge <?= $c['company_type'] === 'buyer' ? 'badge-buyer' : ($c['company_type'] === 'manufacturer' ? 'badge-verified' : 'badge-supplier') ?>">
                            <?= strtoupper(e($c['company_type'])) ?>
                        </span>
                        <?php if ($c['verification_status'] === 'verified'): ?>
                            <span class="badge badge-verified">
                                ✓ <?= e($c['verification_badge'] ?? 'Verified Manufacturer') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="card-title"><?= e($c['name']) ?></h3>
                    <p class="card-text">
                        📍 <?= e($c['city'] ? $c['city'] . ', ' : '') ?><?= e($c['country_code']) ?>
                    </p>
                    <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Direct Factory</span>
                        <a href="<?= url('/showroom/' . e($c['slug'])) ?>" class="btn btn-sm btn-outline-dark">View Showroom &rarr;</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Call to Action for Manufacturers -->
<section style="padding: 4rem 0; background: #0c2340; color: #ffffff; text-align: center;">
    <div class="container">
        <h2 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.75rem;">
            Are You an Export Manufacturer or Certified Distributor?
        </h2>
        <p style="font-size: 1.1rem; color: #cbd5e1; max-width: 650px; margin: 0 auto 2rem;">
            Publish your company profile and wholesale catalog on THE EXPORT to connect with thousands of active procurement managers across Europe and worldwide.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?= url('/register') ?>" class="btn btn-primary btn-lg" style="background: #f68b1f; color: #fff; font-weight: 700;">
                 Register Your Enterprise Free
            </a>
            <a href="<?= url('/rfq') ?>" class="btn btn-outline btn-lg" style="border-color: rgba(255,255,255,0.3); color: #fff;">
                 Browse Open Buyer RFQs
            </a>
        </div>
    </div>
</section>
