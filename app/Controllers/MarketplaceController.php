<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFavorite;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

class MarketplaceController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;
    private ProductFavorite $favoriteModel;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->favoriteModel = new ProductFavorite();
    }

    public function index(Request $request): void
    {
        $filters = [
            'q' => $request->input('q'),
            'category_id' => $request->input('category_id'),
            'sector' => $request->input('sector'),
            'country_code' => $request->input('country_code'),
            'verified_only' => (bool)$request->input('verified_only'),
            'max_moq' => $request->input('max_moq'),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'sort' => $request->input('sort', 'newest'),
        ];

        $products = $this->productModel->search($filters);
        $categories = $this->categoryModel->getAllWithHierarchy();

        $this->render('marketplace/index', [
            'title' => 'Global B2B Sourcing Marketplace | ' . __('app_name'),
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'totalCount' => count($products),
        ], 'layouts/main');
    }

    public function product(Request $request, string $slug): void
    {
        $product = $this->productModel->findBySlugWithDetails($slug);
        if (!$product) {
            Session::flash('error', 'Product not found.');
            $this->redirect('/marketplace');
        }

        $userId = Auth::id();
        $isFav = $userId ? $this->favoriteModel->isFavorite((int)$userId, (int)$product['id']) : false;

        $this->render('marketplace/product', [
            'title' => $product['title'] . ' | ' . $product['company_name'],
            'product' => $product,
            'isFavorite' => $isFav,
        ], 'layouts/main');
    }

    public function compare(Request $request): void
    {
        $idsParam = $request->input('ids');
        $ids = is_array($idsParam) ? $idsParam : ($idsParam ? explode(',', (string)$idsParam) : []);

        $products = [];
        foreach ($ids as $id) {
            $prod = $this->productModel->find((int)$id);
            if ($prod) {
                $detailed = $this->productModel->findBySlugWithDetails($prod['slug']);
                if ($detailed) {
                    $products[] = $detailed;
                }
            }
        }

        $this->render('marketplace/compare', [
            'title' => 'Compare Products | ' . __('app_name'),
            'products' => $products,
        ], 'layouts/main');
    }

    public function toggleFavorite(Request $request): void
    {
        if (!Auth::check()) {
            Session::flash('info', 'Please log in to save products to your favorites.');
            $this->redirect('/login');
        }

        $productId = (int)$request->input('product_id');
        $added = $this->favoriteModel->toggle((int)Auth::id(), $productId);

        if ($request->isAjax()) {
            Response::json(['status' => 'success', 'favorited' => $added]);
        }

        Session::flash('success', $added ? 'Product saved to your favorites.' : 'Product removed from favorites.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/marketplace');
        $this->redirect($referer);
    }

    public function favorites(Request $request): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $favorites = $this->favoriteModel->getUserFavorites((int)Auth::id());

        $this->render('marketplace/favorites', [
            'title' => 'My Saved Products | ' . __('app_name'),
            'favorites' => $favorites,
        ], 'layouts/app');
    }
}
