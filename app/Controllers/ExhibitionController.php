<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Session;
use Core\Database;
use App\Models\VirtualExhibition;
use App\Models\CurrencyConverter;

class ExhibitionController extends Controller
{
    private VirtualExhibition $exhibitionModel;
    private CurrencyConverter $currencyConverter;

    public function __construct()
    {
        $this->exhibitionModel = new VirtualExhibition();
        $this->currencyConverter = new CurrencyConverter();
    }

    /**
     * List all live and upcoming digital trade exhibitions & pavilions
     */
    public function index(Request $request): void
    {
        $exhibitions = $this->exhibitionModel->getAllLive();

        // Seed initial flagship expo if none exist
        if (empty($exhibitions)) {
            $expoId = $this->exhibitionModel->createExhibition([
                'title' => 'Global European Apparel & Textile Virtual Expo 2026',
                'slug' => 'global-textile-expo-2026',
                'tagline' => 'Connecting European Buyers with Certified Turkish & International Mills',
                'description' => 'Explore 3D digital pavilions, certified organic fabrics, sustainable yarn suppliers, and automated production machinery with instant meeting capabilities.',
                'banner_image_url' => '/assets/img/expo-banner.jpg',
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'live',
                'featured_sector' => 'Textile & Garment Manufacturing'
            ]);

            // Add standard halls
            $hallAId = $this->exhibitionModel->createHall([
                'exhibition_id' => $expoId,
                'name' => 'Hall A - Sustainable Garments & Knitted Apparel',
                'hall_code' => 'HALL-A',
                'capacity' => 40
            ]);

            $hallBId = $this->exhibitionModel->createHall([
                'exhibition_id' => $expoId,
                'name' => 'Hall B - Home Textiles, Organic Yarns & Fabrics',
                'hall_code' => 'HALL-B',
                'capacity' => 40
            ]);

            // Assign Anadolu Global Textile to Booth A-101
            $this->exhibitionModel->createBooth([
                'hall_id' => $hallAId,
                'company_id' => 1,
                'booth_number' => 'A-101',
                'booth_tier' => 'vip_pavilion',
                'video_presentation_url' => 'https://www.youtube.com/embed/demo',
                'digital_catalog_url' => '/catalog/pdf-export',
                'live_status' => 'online'
            ]);

            $exhibitions = $this->exhibitionModel->getAllLive();
        }

        $this->render('expo/index', [
            'title' => 'Virtual Export Trade Fair & Digital Pavilions | ' . __('app_name'),
            'exhibitions' => $exhibitions,
            'userCurrency' => CurrencyConverter::getUserCurrency()
        ], 'layouts/main');
    }

    /**
     * Exhibition pavilion landing page & list of sector halls
     */
    public function show(Request $request, string $slug): void
    {
        $exhibition = $this->exhibitionModel->findBySlug($slug);

        if (!$exhibition) {
            http_response_code(404);
            $this->render('errors/404', [
                'title' => 'Exhibition Pavilion Not Found | ' . __('app_name')
            ], 'layouts/main');
            return;
        }

        $halls = $this->exhibitionModel->getHalls((int)$exhibition['id']);

        $this->render('expo/show', [
            'title' => $exhibition['title'] . ' | Virtual Pavilion',
            'exhibition' => $exhibition,
            'halls' => $halls,
            'userCurrency' => CurrencyConverter::getUserCurrency()
        ], 'layouts/main');
    }

    /**
     * 3D Virtual Hall Layout with Exhibitor Booths
     */
    public function hall(Request $request, string $slug, string $hallCode): void
    {
        $exhibition = $this->exhibitionModel->findBySlug($slug);
        if (!$exhibition) {
            $this->redirect('/expo');
            return;
        }

        $hall = $this->exhibitionModel->getHallByCode((int)$exhibition['id'], $hallCode);
        if (!$hall) {
            Session::flash('error', 'Exhibition Hall not found.');
            $this->redirect('/expo/' . $slug);
            return;
        }

        $booths = $this->exhibitionModel->getBoothsByHall((int)$hall['id']);

        $this->render('expo/hall', [
            'title' => $hall['name'] . ' - ' . $exhibition['title'],
            'exhibition' => $exhibition,
            'hall' => $hall,
            'booths' => $booths,
            'userCurrency' => CurrencyConverter::getUserCurrency()
        ], 'layouts/main');
    }

    /**
     * Interactive Digital Booth Showroom
     */
    public function booth(Request $request, string $slug, string $boothNumber): void
    {
        $exhibition = $this->exhibitionModel->findBySlug($slug);
        if (!$exhibition) {
            $this->redirect('/expo');
            return;
        }

        $halls = $this->exhibitionModel->getHalls((int)$exhibition['id']);
        $booth = null;
        $activeHall = null;

        foreach ($halls as $h) {
            $found = $this->exhibitionModel->getBoothByNumber((int)$h['id'], $boothNumber);
            if ($found) {
                $booth = $found;
                $activeHall = $h;
                break;
            }
        }

        if (!$booth) {
            Session::flash('error', 'Booth not found.');
            $this->redirect('/expo/' . $slug);
            return;
        }

        // Increment visitor counter
        $this->exhibitionModel->incrementBoothVisitor((int)$booth['id']);

        // Load company featured products
        $products = Database::fetchAll(
            "SELECT * FROM products WHERE company_id = ? AND status = 'published' LIMIT 4",
            [(int)$booth['company_id']]
        );

        $this->render('expo/booth', [
            'title' => "Booth {$booth['booth_number']} - {$booth['company_name']} | " . $exhibition['title'],
            'exhibition' => $exhibition,
            'hall' => $activeHall,
            'booth' => $booth,
            'products' => $products,
            'currencyConverter' => $this->currencyConverter,
            'userCurrency' => CurrencyConverter::getUserCurrency()
        ], 'layouts/main');
    }
}
