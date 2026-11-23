<div class="auth-wrapper" style="max-width: 620px;">
    <div class="auth-box">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.5rem;"><?= __('register') ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Register your business and establish your trade profile</p>
        </div>

        <form action="<?= url('/register') ?>" method="POST">
            <?= csrf_field() ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="reg-first"><?= __('first_name') ?></label>
                    <input type="text" id="reg-first" name="first_name" class="form-control" required placeholder="John">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-last"><?= __('last_name') ?></label>
                    <input type="text" id="reg-last" name="last_name" class="form-control" required placeholder="Doe">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="reg-email"><?= __('email') ?></label>
                <input type="email" id="reg-email" name="email" class="form-control" required placeholder="contact@yourcompany.com">
            </div>

            <div style="border-top: 1px solid var(--border-color); margin: 1.5rem 0 1.25rem; padding-top: 1.25rem;">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 1rem; color: var(--brand-primary);">
                    🏢 Company Profile
                </h4>

                <div class="form-group">
                    <label class="form-label" for="reg-company-name"><?= __('company_name') ?></label>
                    <input type="text" id="reg-company-name" name="company_name" class="form-control" required placeholder="e.g. Acme Textile Export Ltd.">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="reg-company-type"><?= __('company_type') ?></label>
                        <select id="reg-company-type" name="company_type" class="form-select" required>
                            <option value=""><?= __('select_company_type') ?></option>
                            <option value="manufacturer"><?= __('manufacturer') ?></option>
                            <option value="supplier"><?= __('supplier') ?></option>
                            <option value="buyer"><?= __('buyer') ?></option>
                            <option value="distributor"><?= __('distributor') ?></option>
                            <option value="trading_company"><?= __('trading_company') ?></option>
                            <option value="agent_representative"><?= __('agent_representative') ?></option>
                            <option value="logistics_company"><?= __('logistics_company') ?></option>
                            <option value="service_provider"><?= __('service_provider') ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reg-country"><?= __('country') ?></label>
                        <select id="reg-country" name="country_code" class="form-select">
                            <option value="TR">Turkiye (TR)</option>
                            <option value="DE">Germany (DE)</option>
                            <option value="GB">United Kingdom (GB)</option>
                            <option value="US">United States (US)</option>
                            <option value="IT">Italy (IT)</option>
                            <option value="FR">France (FR)</option>
                            <option value="NL">Netherlands (NL)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reg-city"><?= __('city') ?></label>
                    <input type="text" id="reg-city" name="city" class="form-control" placeholder="e.g. Istanbul, Berlin, London">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="reg-password"><?= __('password') ?></label>
                    <input type="password" id="reg-password" name="password" class="form-control" required placeholder="Min 8 characters">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-password-confirm"><?= __('password_confirm') ?></label>
                    <input type="password" id="reg-password-confirm" name="password_confirm" class="form-control" required placeholder="Repeat password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                Create Account & Company Workspace &rarr;
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--text-secondary);">
            Already have an enterprise account? <a href="<?= url('/login') ?>" style="font-weight: 600;"><?= __('login') ?></a>
        </div>
    </div>
</div>
