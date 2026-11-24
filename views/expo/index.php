<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <!-- Hero Header -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 3rem 2.5rem; margin-bottom: 2.5rem; color: #ffffff; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(246, 139, 31, 0.2); color: #f68b1f; border: 1px solid rgba(246, 139, 31, 0.4); padding: 0.3rem 0.85rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.75rem;">
                    🌐 International Trade Pavilions & Virtual Expos
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; margin: 0 0 0.75rem 0; letter-spacing: -0.02em;">
                    Digital Export Trade Fairs & 3D Pavilions
                </h1>
                <p style="margin: 0; opacity: 0.9; font-size: 1.05rem; max-width: 680px; line-height: 1.5;">
                    Visit certified manufacturer pavilions, inspect industrial production collections, download digital brochures, and book instant B2B video sourcing meetings.
                </p>
            </div>

            <div style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 10px; padding: 1.25rem 1.75rem; text-align: center;">
                <div style="font-size: 1.85rem; font-weight: 800; color: #f68b1f;">100%</div>
                <div style="font-size: 0.85rem; font-weight: 600; opacity: 0.9;">Verified Industrial Exporters</div>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.35rem; font-weight: 800; color: #0c2340; margin: 0;">
                Active & Live Global Exhibitions
            </h2>
            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">
                Showing <?= count($exhibitions) ?> virtual pavilions
            </span>
        </div>

        <!-- Exhibition Cards Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 1.75rem;">
            <?php foreach ($exhibitions as $expo): ?>
                <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.boxShadow='0 8px 24px rgba(0,0,0,0.08)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 2px 10px rgba(0,0,0,0.04)'; this.style.transform='none';">
                    
                    <!-- Card Header / Sector Badge -->
                    <div style="background: linear-gradient(135deg, #0c2340 0%, #1e3a5f 100%); padding: 1.75rem; color: #ffffff;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <span style="background: #f68b1f; color: #ffffff; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.65rem; border-radius: 4px; text-transform: uppercase;">
                                <?= htmlspecialchars($expo['featured_sector'] ?? 'Global B2B') ?>
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: #2ecc71; background: rgba(46, 204, 113, 0.2); padding: 0.2rem 0.5rem; border-radius: 9999px;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #2ecc71;"></span> LIVE EXPO
                            </span>
                        </div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.5rem 0; line-height: 1.3;">
                            <?= htmlspecialchars($expo['title']) ?>
                        </h3>
                        <p style="margin: 0; font-size: 0.85rem; opacity: 0.85; line-height: 1.4;">
                            <?= htmlspecialchars($expo['tagline'] ?? '') ?>
                        </p>
                    </div>

                    <!-- Card Body -->
                    <div style="padding: 1.5rem;">
                        <p style="font-size: 0.88rem; color: #475569; line-height: 1.5; margin: 0 0 1.25rem 0;">
                            <?= htmlspecialchars(mb_substr($expo['description'] ?? '', 0, 160)) ?>...
                        </p>

                        <div style="display: flex; gap: 1rem; border-top: 1px solid #f1f5f9; padding-top: 1rem; margin-bottom: 1.25rem; font-size: 0.82rem; color: #64748b;">
                            <div>
                                <span style="display: block; font-weight: 700; color: #0c2340; font-size: 1rem;">
                                    <?= (int)$expo['total_halls'] ?>
                                </span>
                                <span>Thematic Halls</span>
                            </div>
                            <div style="border-left: 1px solid #e2e8f0; padding-left: 1rem;">
                                <span style="display: block; font-weight: 700; color: #0c2340; font-size: 1rem;">
                                    <?= (int)$expo['total_booths'] ?>
                                </span>
                                <span>Digital Booths</span>
                            </div>
                            <div style="border-left: 1px solid #e2e8f0; padding-left: 1rem;">
                                <span style="display: block; font-weight: 700; color: #0c2340; font-size: 1rem;">
                                    30 Days
                                </span>
                                <span>Pavilion Access</span>
                            </div>
                        </div>

                        <a href="<?= url('/expo/' . htmlspecialchars($expo['slug'])) ?>" class="btn" style="display: block; text-align: center; background: #0c2340; color: #ffffff; font-weight: 700; font-size: 0.9rem; padding: 0.75rem 1rem; border-radius: 8px; text-decoration: none; box-shadow: 0 2px 6px rgba(12, 35, 64, 0.2);">
                            Enter Virtual Exhibition Pavilion &rarr;
                        </a>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>
