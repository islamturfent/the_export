<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Certificate;
use App\Models\Company;
use App\Models\Facility;
use App\Models\Product;
use Core\Controller;
use Core\Request;
use Core\Session;

class ShowroomController extends Controller
{
    private Company $companyModel;
    private Product $productModel;
    private Facility $facilityModel;
    private Certificate $certificateModel;

    public function __construct()
    {
        $this->companyModel = new Company();
        $this->productModel = new Product();
        $this->facilityModel = new Facility();
        $this->certificateModel = new Certificate();
    }

    public function show(Request $request, string $slug): void
    {
        $company = $this->companyModel->findBySlug($slug);
        if (!$company || $company['status'] !== 'active') {
            Session::flash('error', 'Company showroom not found or inactive.');
            $this->redirect('/marketplace');
        }

        $companyId = (int)$company['id'];
        $facilities = $this->facilityModel->getForCompany($companyId);
        $certificates = $this->certificateModel->getForCompany($companyId);
        $products = $this->productModel->getForCompany($companyId);

        $secondary = $company['secondary_types'] ? json_decode($company['secondary_types'], true) : [];

        $this->render('showroom/show', [
            'title' => $company['name'] . ' - Verified B2B Showroom | ' . __('app_name'),
            'company' => $company,
            'secondary' => is_array($secondary) ? $secondary : [],
            'facilities' => $facilities,
            'certificates' => $certificates,
            'products' => $products,
        ], 'layouts/main');
    }
}
