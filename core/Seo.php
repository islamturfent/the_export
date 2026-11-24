<?php

declare(strict_types=1);

namespace Core;

class Seo
{
    /**
     * Render complete HTML SEO meta tags, OpenGraph, hreflang and Schema.org blocks
     */
    public static function renderHead(array $options = []): string
    {
        $appConfig = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($appConfig['base_url'], '/');
        $siteName = 'THE EXPORT | European & Global B2B Sourcing';

        $title = !empty($options['title']) ? htmlspecialchars($options['title']) : $siteName;
        $description = !empty($options['description'])
            ? htmlspecialchars($options['description'])
            : 'Verified international B2B platform connecting world-class manufacturers, verified exporters, and European buyers. Powered by autonomous trade workflows and escrow security.';
        
        $canonical = !empty($options['canonical']) ? $options['canonical'] : (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/');
        $canonicalUrl = (str_starts_with($canonical, 'http://') || str_starts_with($canonical, 'https://'))
            ? $canonical
            : $baseUrl . '/' . ltrim($canonical, '/');

        $ogImage = !empty($options['image']) ? $options['image'] : $baseUrl . '/assets/img/og-preview.jpg';
        $type = !empty($options['type']) ? $options['type'] : 'website';

        $supportedLocales = $appConfig['supported_locales'] ?? ['en', 'tr', 'de', 'fr', 'es', 'ar'];

        $html = "<!-- Global B2B SEO Meta Tags -->\n";
        $html .= "<title>{$title}</title>\n";
        $html .= "<meta name=\"description\" content=\"{$description}\">\n";
        $html .= "<meta name=\"robots\" content=\"index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1\">\n";
        $html .= "<link rel=\"canonical\" href=\"{$canonicalUrl}\">\n\n";

        // Multilingual Alternate Hreflang Tags
        $html .= "<!-- Multilingual Alternate Hreflang Tags -->\n";
        foreach ($supportedLocales as $loc) {
            $langUrl = $baseUrl . '/lang/' . $loc . '?redirect=' . urlencode($canonical);
            $html .= "<link rel=\"alternate\" hreflang=\"{$loc}\" href=\"{$langUrl}\">\n";
        }
        $html .= "<link rel=\"alternate\" hreflang=\"x-default\" href=\"{$baseUrl}/lang/en?redirect=" . urlencode($canonical) . "\">\n\n";

        // OpenGraph / Facebook
        $html .= "<!-- OpenGraph / Social Metadata -->\n";
        $html .= "<meta property=\"og:title\" content=\"{$title}\">\n";
        $html .= "<meta property=\"og:description\" content=\"{$description}\">\n";
        $html .= "<meta property=\"og:type\" content=\"{$type}\">\n";
        $html .= "<meta property=\"og:url\" content=\"{$canonicalUrl}\">\n";
        $html .= "<meta property=\"og:site_name\" content=\"THE EXPORT\">\n";
        $html .= "<meta property=\"og:image\" content=\"{$ogImage}\">\n";
        $html .= "<meta property=\"og:locale\" content=\"" . I18n::getLocale() . "\">\n\n";

        // Twitter Card
        $html .= "<!-- Twitter Card Metadata -->\n";
        $html .= "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
        $html .= "<meta name=\"twitter:title\" content=\"{$title}\">\n";
        $html .= "<meta name=\"twitter:description\" content=\"{$description}\">\n";
        $html .= "<meta name=\"twitter:image\" content=\"{$ogImage}\">\n\n";

        // Schema.org JSON-LD structured data
        $html .= self::renderOrganizationSchema();

        if (!empty($options['product'])) {
            $html .= "\n" . self::renderProductSchema($options['product']);
        }

        if (!empty($options['breadcrumbs'])) {
            $html .= "\n" . self::renderBreadcrumbSchema($options['breadcrumbs']);
        }

        return $html;
    }

    /**
     * Organization Schema (B2B Global Trade Entity)
     */
    public static function renderOrganizationSchema(): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'THE EXPORT Global B2B Platform',
            'url' => 'https://theexport.com',
            'logo' => 'https://theexport.com/assets/img/logo.png',
            'description' => 'The European and Global B2B Sourcing Directory connecting manufacturers, verified suppliers, and qualified buyers.',
            'sameAs' => [
                'https://www.linkedin.com/company/theexport',
                'https://twitter.com/theexport_b2b'
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'Trade Sourcing & Export Advisory',
                'availableLanguage' => ['English', 'German', 'Turkish', 'French', 'Spanish', 'Arabic']
            ]
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Product & Wholesale Offer Schema (Google Rich Snippets for B2B)
     */
    public static function renderProductSchema(array $product): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['title'] ?? 'Export Product',
            'description' => $product['description'] ?? '',
            'image' => $product['image_url'] ?? '',
            'sku' => $product['sku'] ?? '',
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => $product['currency'] ?? 'USD',
                'lowPrice' => (float)($product['base_price'] ?? 0),
                'offerCount' => 1,
                'priceValidUntil' => date('Y-12-31'),
                'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition'
            ]
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * BreadcrumbList Schema
     */
    public static function renderBreadcrumbSchema(array $crumbs): string
    {
        $items = [];
        $i = 1;
        foreach ($crumbs as $title => $url) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i++,
                'name' => $title,
                'item' => $url
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Dynamic XML Sitemap generation listing verified suppliers, categories, products and pavillions
     */
    public static function generateSitemapXml(): string
    {
        $appConfig = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($appConfig['base_url'], '/');
        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            $baseUrl = 'https://theexport.com' . $baseUrl;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        // Static core routes
        $staticRoutes = [
            ['loc' => '/', 'priority' => '1.0', 'freq' => 'daily'],
            ['loc' => '/marketplace', 'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => '/rfq', 'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => '/expo', 'priority' => '0.8', 'freq' => 'weekly'],
            ['loc' => '/track', 'priority' => '0.7', 'freq' => 'monthly']
        ];

        foreach ($staticRoutes as $r) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$baseUrl}{$r['loc']}</loc>\n";
            $xml .= "    <changefreq>{$r['freq']}</changefreq>\n";
            $xml .= "    <priority>{$r['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        // Active published products
        $products = Database::fetchAll("SELECT slug, updated_at FROM products WHERE status = 'published' ORDER BY id DESC LIMIT 500");
        foreach ($products as $p) {
            $lastmod = date('Y-m-d', strtotime($p['updated_at'] ?? 'now'));
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$baseUrl}/product/{$p['slug']}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        // Verified supplier showrooms
        $companies = Database::fetchAll("SELECT slug, updated_at FROM companies WHERE status = 'active' AND slug IS NOT NULL LIMIT 200");
        foreach ($companies as $c) {
            $lastmod = date('Y-m-d', strtotime($c['updated_at'] ?? 'now'));
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$baseUrl}/showroom/{$c['slug']}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        // Virtual Trade Exhibitions
        $expos = Database::fetchAll("SELECT slug, created_at FROM virtual_exhibitions WHERE status = 'live'");
        foreach ($expos as $e) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$baseUrl}/expo/{$e['slug']}</loc>\n";
            $xml .= "    <changefreq>daily</changefreq>\n";
            $xml .= "    <priority>0.85</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';
        return $xml;
    }
}
