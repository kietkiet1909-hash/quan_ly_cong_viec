<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;
use App\Services\AuthService;

class HomeController extends Controller
{
    public function index(Request $r): void
    {
        if (AuthService::user()) {
            $this->redirect('/dashboard');
        }
        $this->view('pages/home', ['title' => __('home.title'), 'metaDescription' => __('home.meta')], 'public');
    }

    public function sitemap(Request $r): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $pages = ['/', '/login', '/register'];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($pages as $p) {
            echo "  <url>\n    <loc>" . e(abs_url($p)) . "</loc>\n";
            foreach (array_keys(Lang::available()) as $code) {
                echo '    <xhtml:link rel="alternate" hreflang="' . e($code) . '" href="' . e(abs_url($p) . '?lang=' . $code) . '"/>' . "\n";
            }
            echo "  </url>\n";
        }
        echo "</urlset>\n";
    }
}
