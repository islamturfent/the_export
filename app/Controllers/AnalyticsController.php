<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Auth;
use Core\Session;
use App\Models\Analytics;

class AnalyticsController extends Controller
{
    private Analytics $analyticsModel;

    public function __construct()
    {
        $this->analyticsModel = new Analytics();
    }

    /**
     * B2B Market Intelligence & Trade Analytics Dashboard
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $days = max(7, min(90, (int)$request->query('days', 30)));

        $summary = $this->analyticsModel->getMetricsSummary($companyId, $days);
        $timeSeries = $this->analyticsModel->getTimeSeries($companyId, 14);
        $topCountries = $this->analyticsModel->getTopBuyerCountries($companyId, 5);
        $topProducts = $this->analyticsModel->getTopViewedProducts($companyId, 5);

        $lineChartSvg = $this->analyticsModel->generateSvgLineChart($timeSeries, 620, 200);

        $this->render('analytics/index', [
            'title' => 'B2B Trade Intelligence & Analytics | ' . __('app_name'),
            'company' => $company,
            'days' => $days,
            'summary' => $summary,
            'timeSeries' => $timeSeries,
            'topCountries' => $topCountries,
            'topProducts' => $topProducts,
            'lineChartSvg' => $lineChartSvg
        ], 'layouts/app');
    }

    /**
     * Export Analytics Data to CSV
     */
    public function exportCsv(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $days = max(7, min(90, (int)$request->query('days', 30)));

        $csv = $this->analyticsModel->exportCsv($companyId, $days);

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="trade-analytics-' . date('Y-m-d') . '.csv"');
        }

        echo $csv;
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }
}
