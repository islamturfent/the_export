<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\I18n;
use Core\Seo;
use App\Models\CurrencyConverter;

class LocalizationController extends Controller
{
    /**
     * Switch active language
     */
    public function setLanguage(Request $request, string $lang): void
    {
        $lang = strtolower(trim($lang));
        I18n::setLocale($lang);

        $redirect = $request->query('redirect', '/');
        $this->redirect($redirect);
    }

    /**
     * Switch active currency
     */
    public function setCurrency(Request $request, string $curr): void
    {
        $curr = strtoupper(trim($curr));
        CurrencyConverter::setUserCurrency($curr);

        $redirect = $request->query('redirect', '/');
        $this->redirect($redirect);
    }

    /**
     * Serve Dynamic XML Sitemap for Global SEO
     */
    public function sitemap(Request $request): void
    {
        $xml = Seo::generateSitemapXml();

        if (!headers_sent()) {
            header('Content-Type: application/xml; charset=utf-8');
            header('X-Robots-Tag: noindex');
        }

        echo $xml;
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }
}
