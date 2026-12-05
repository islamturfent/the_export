<?php

declare(strict_types=1);

namespace Core;

/**
 * File-backed Platform & Shadow Configuration Engine.
 * Operates completely independently of the relational database (0 DB tables/rows).
 */
class ShadowConfig
{
    private static ?array $cache = null;

    private const STATE_FILE = __DIR__ . '/../storage/shadow/shadow_state.php';

    /**
     * Catalog of controllable platform modules and their protected URI prefixes.
     */
    public const MODULE_DEFINITIONS = [
        'marketplace' => [
            'name_en' => 'B2B Marketplace & Showrooms',
            'name_tr' => 'B2B Pazaryeri ve Showroomlar',
            'desc_en' => 'Public product discovery, supplier catalog search, comparison, favorites, and digital showrooms.',
            'desc_tr' => 'Ürün keşfi, tedarikçi arama, karşılaştırma, favoriler ve dijital showroom sayfaları.',
            'prefixes' => ['/marketplace', '/product', '/compare', '/favorites', '/showroom'],
        ],
        'rfq' => [
            'name_en' => 'RFQ Hub & Quotations',
            'name_tr' => 'İhale (RFQ) ve Teklif Yönetimi',
            'desc_en' => 'Buying leads pool, RFQ posting, quotation submission, revisions, and quote comparisons.',
            'desc_tr' => 'Alım talebi havuzu, talep yayınlama, teklif verme, revizyon ve teklif karşılaştırma.',
            'prefixes' => ['/rfq', '/rfqs', '/my-rfqs', '/my-quotes', '/quotations'],
        ],
        'catalog' => [
            'name_en' => 'Supplier Catalog & PDF Export',
            'name_tr' => 'Ürün Kataloğu, Toplu Yükleme ve PDF',
            'desc_en' => 'Product CRUD, multi-image gallery, CSV bulk import, country collections, facilities, certificates, and PDF catalogs.',
            'desc_tr' => 'Ürün yönetimi, çoklu fotoğraf galerisi, toplu CSV aktarımı, koleksiyonlar, tesisler, sertifikalar ve PDF katalog.',
            'prefixes' => ['/catalog', '/collections'],
        ],
        'orders' => [
            'name_en' => 'Export Orders & Samples',
            'name_tr' => 'İhracat Siparişleri ve Numuneler',
            'desc_en' => 'Purchase orders, proforma invoices, order milestones, and product sample requests.',
            'desc_tr' => 'Satın alma siparişleri, proforma faturalar, aşama takibi ve numune talepleri.',
            'prefixes' => ['/orders', '/samples'],
        ],
        'logistics' => [
            'name_en' => 'Freight Logistics & Tracking',
            'name_tr' => 'Lojistik, Navlun ve Konteyner Takibi',
            'desc_en' => 'Shipment dispatch, AQL quality inspections, and public B/L container tracking.',
            'desc_tr' => 'Sevkiyat yönetimi, kalite denetimleri ve herkese açık konteyner/kargo takibi.',
            'prefixes' => ['/logistics', '/track'],
        ],
        'finance' => [
            'name_en' => 'Finance, Escrow & Disputes',
            'name_tr' => 'Finans, Escrow Kasası ve Uyuşmazlıklar',
            'desc_en' => 'Multi-currency wallet, milestone escrow vault, trade finance factoring, and dispute resolution.',
            'desc_tr' => 'Çoklu para birimi cüzdanı, güvenli escrow kasası, ticaret finansmanı ve uyuşmazlık çözümleri.',
            'prefixes' => ['/finance'],
        ],
        'crm' => [
            'name_en' => 'CRM Pipeline, Customers & Tasks',
            'name_tr' => 'CRM Satış Hattı, Müşteriler ve Görevler',
            'desc_en' => 'Tenant sales pipeline, customer directory, activity logs, and follow-up task management.',
            'desc_tr' => 'Satış fırsatları panosu, müşteri rehberi, aktivite geçmişi ve görev takibi.',
            'prefixes' => ['/crm'],
        ],
        'network' => [
            'name_en' => 'Representatives & Partner Network',
            'name_tr' => 'Mümessil ve İş Ortağı Ağı',
            'desc_en' => 'Commercial agent directory, representation agreements, and commission payouts.',
            'desc_tr' => 'Bölgesel mümessil rehberi, distribütörlük sözleşmeleri ve komisyon ödemeleri.',
            'prefixes' => ['/network'],
        ],
        'messages' => [
            'name_en' => 'Direct B2B Messaging',
            'name_tr' => 'Doğrudan B2B Mesajlaşma',
            'desc_en' => 'Real-time buyer-supplier commercial messaging threads and file attachments.',
            'desc_tr' => 'Alıcı ve tedarikçi arası doğrudan ticari yazışma ve dosya paylaşımı.',
            'prefixes' => ['/messages'],
        ],
        'automation' => [
            'name_en' => 'B2B Trade Automations',
            'name_tr' => 'B2B Ticaret Otomasyonları',
            'desc_en' => 'Automated lead routing, match radar scans, workflow rules, and scheduled triggers.',
            'desc_tr' => 'Otomatik talep yönlendirme, eşleşme radarı, kural motoru ve tetikleyiciler.',
            'prefixes' => ['/automation'],
        ],
        'expo' => [
            'name_en' => 'Virtual Trade Exhibitions (Expo)',
            'name_tr' => 'Sanal Ticaret Fuarları (Expo)',
            'desc_en' => 'Digital exhibition pavilions, industry halls, and interactive exhibitor booths.',
            'desc_tr' => 'Dijital fuar alanları, sektörel holler ve etkileşimli firma stantları.',
            'prefixes' => ['/expo'],
        ],
        'subscription' => [
            'name_en' => 'Subscriptions & Promotions',
            'name_tr' => 'Abonelik Paketleri ve Tanıtımlar',
            'desc_en' => 'Membership plans, billing invoices, and sponsored catalog promotions.',
            'desc_tr' => 'Üyelik planları, faturalandırma ve sponsorlu ürün tanıtımları.',
            'prefixes' => ['/subscription'],
        ],
        'analytics' => [
            'name_en' => 'Market Intelligence & Analytics',
            'name_tr' => 'Pazar İstihbaratı ve Analitik',
            'desc_en' => 'Export traffic dashboards, SVG charts, and CSV intelligence exports.',
            'desc_tr' => 'İhracat trafik raporları, grafik analizleri ve CSV veri dışa aktarımı.',
            'prefixes' => ['/analytics'],
        ],
        'integrations' => [
            'name_en' => 'Producer API & Webhooks',
            'name_tr' => 'Üretici API, Webhook ve Gömülü Formlar',
            'desc_en' => 'External ERP SKU synchronization keys, HMAC webhooks, and embedded inquiry forms.',
            'desc_tr' => 'ERP SKU senkronizasyonu, API anahtarları, webhook bildirimleri ve gömülü talep formları.',
            'prefixes' => ['/integrations', '/api/v1/producer', '/api/v1/embed'],
        ],
    ];

    /**
     * Build default state (used on initial bootstrap or if state file is missing).
     */
    private static function defaultState(): array
    {
        $modules = [];
        foreach (array_keys(self::MODULE_DEFINITIONS) as $key) {
            $modules[$key] = true;
        }

        return [
            'auth' => [
                'username' => 'islamturfent@gmail.com',
                // Default password: ShadowAdmin2026! (bcrypt hash, never stored in DB)
                'password_hash' => '$2y$10$f69.r8uO3X6vC8h4S.0pPeS1i0N1G8o8f6G5sY2E0hN6a8qH3wE2K',
            ],
            'footer_credit' => [
                'enabled' => true,
                'text' => 'developed by islamturfent@gmail.com',
            ],
            'modules' => $modules,
        ];
    }

    /**
     * Ensure state file exists and load it into memory.
     */
    public static function load(bool $forceReload = false): array
    {
        if (self::$cache !== null && !$forceReload) {
            return self::$cache;
        }

        $defaults = self::defaultState();

        if (!file_exists(self::STATE_FILE)) {
            // Generate a fresh valid bcrypt hash for default password on first creation
            $defaults['auth']['password_hash'] = password_hash('ShadowAdmin2026!', PASSWORD_BCRYPT);
            self::persist($defaults);
            self::$cache = $defaults;
            return self::$cache;
        }

        $loaded = @include self::STATE_FILE;
        if (!is_array($loaded)) {
            $loaded = $defaults;
        }

        // Merge missing keys safely so newly added modules default to true
        $state = $defaults;
        if (isset($loaded['auth']) && is_array($loaded['auth'])) {
            $state['auth'] = array_merge($defaults['auth'], $loaded['auth']);
        }
        if (isset($loaded['footer_credit']) && is_array($loaded['footer_credit'])) {
            $state['footer_credit'] = array_merge($defaults['footer_credit'], $loaded['footer_credit']);
        }
        if (isset($loaded['modules']) && is_array($loaded['modules'])) {
            foreach ($defaults['modules'] as $key => $defaultVal) {
                $state['modules'][$key] = isset($loaded['modules'][$key]) ? (bool)$loaded['modules'][$key] : $defaultVal;
            }
        }

        self::$cache = $state;
        return self::$cache;
    }

    /**
     * Persist state atomically to protected PHP storage file.
     */
    private static function persist(array $state): bool
    {
        $dir = dirname(self::STATE_FILE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $export = var_export($state, true);
        $phpContent = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . $export . ";\n";

        $tmpFile = self::STATE_FILE . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmpFile, $phpContent, LOCK_EX) === false) {
            return false;
        }

        if (!@rename($tmpFile, self::STATE_FILE)) {
            // Windows rename fallback when destination exists
            if (@copy($tmpFile, self::STATE_FILE)) {
                @unlink($tmpFile);
            } else {
                @unlink($tmpFile);
                return false;
            }
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(self::STATE_FILE, true);
        }

        self::$cache = $state;
        return true;
    }

    public static function reload(): void
    {
        self::$cache = null;
        self::load(true);
    }

    public static function isFooterCreditEnabled(): bool
    {
        $state = self::load();
        return (bool)($state['footer_credit']['enabled'] ?? true);
    }

    public static function getFooterCreditText(): string
    {
        $state = self::load();
        $text = trim((string)($state['footer_credit']['text'] ?? 'developed by islamturfent@gmail.com'));
        return $text !== '' ? $text : 'developed by islamturfent@gmail.com';
    }

    public static function setFooterCredit(bool $enabled, ?string $text = null): bool
    {
        $state = self::load(true);
        $state['footer_credit']['enabled'] = $enabled;
        if ($text !== null && trim($text) !== '') {
            $state['footer_credit']['text'] = trim($text);
        }
        return self::persist($state);
    }

    public static function isModuleEnabled(string $moduleKey): bool
    {
        $state = self::load();
        return (bool)($state['modules'][$moduleKey] ?? true);
    }

    public static function getAllModulesWithMeta(): array
    {
        $state = self::load();
        $result = [];
        foreach (self::MODULE_DEFINITIONS as $key => $meta) {
            $result[$key] = array_merge($meta, [
                'key' => $key,
                'enabled' => (bool)($state['modules'][$key] ?? true),
            ]);
        }
        return $result;
    }

    public static function setModuleStatus(string $moduleKey, bool $enabled): bool
    {
        if (!array_key_exists($moduleKey, self::MODULE_DEFINITIONS)) {
            return false;
        }
        $state = self::load(true);
        $state['modules'][$moduleKey] = $enabled;
        return self::persist($state);
    }

    public static function setBulkModules(array $states): bool
    {
        $state = self::load(true);
        foreach (self::MODULE_DEFINITIONS as $key => $_meta) {
            if (array_key_exists($key, $states)) {
                $state['modules'][$key] = (bool)$states[$key];
            }
        }
        return self::persist($state);
    }

    /**
     * Resolve which module owns a given URI path (returns null for core/public/shadow routes).
     */
    public static function resolveModuleForUri(string $uri): ?string
    {
        $normalized = '/' . trim($uri, '/');

        // Shadow admin & core authentication/profile/dashboard routes are never blocked
        if (
            $normalized === '/' ||
            str_starts_with($normalized, '/shadow-admin') ||
            str_starts_with($normalized, '/login') ||
            str_starts_with($normalized, '/register') ||
            str_starts_with($normalized, '/logout') ||
            str_starts_with($normalized, '/dashboard') ||
            str_starts_with($normalized, '/profile') ||
            str_starts_with($normalized, '/companies') ||
            str_starts_with($normalized, '/lang/') ||
            str_starts_with($normalized, '/currency/') ||
            str_starts_with($normalized, '/locale') ||
            str_starts_with($normalized, '/notifications') ||
            str_starts_with($normalized, '/privacy/') ||
            str_starts_with($normalized, '/api/v1/health') ||
            str_starts_with($normalized, '/api/v1/tenant') ||
            str_starts_with($normalized, '/api/v1/mobile')
        ) {
            return null;
        }

        foreach (self::MODULE_DEFINITIONS as $moduleKey => $meta) {
            foreach ($meta['prefixes'] as $prefix) {
                if ($normalized === $prefix || str_starts_with($normalized, $prefix . '/')) {
                    return $moduleKey;
                }
            }
        }

        return null;
    }

    public static function getAuthCredentials(): array
    {
        $state = self::load();
        return [
            'username' => (string)($state['auth']['username'] ?? 'islamturfent@gmail.com'),
            'password_hash' => (string)($state['auth']['password_hash'] ?? ''),
        ];
    }

    public static function updateAuthCredentials(string $username, ?string $plainNewPassword = null): bool
    {
        $username = trim($username);
        if ($username === '') {
            return false;
        }
        $state = self::load(true);
        $state['auth']['username'] = $username;
        if ($plainNewPassword !== null && $plainNewPassword !== '') {
            $state['auth']['password_hash'] = password_hash($plainNewPassword, PASSWORD_BCRYPT);
        }
        return self::persist($state);
    }
}
