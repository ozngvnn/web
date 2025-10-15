<?php
include 'core.php';

// Header ile XML çıktısını belirtelim
header("Content-Type: application/xml; charset=UTF-8");

// Veritabanından sayfa URL'lerini ve son değiştirilme tarihlerini çekiyoruz
$query = $db->query("SELECT page_slug, created_at, updated_at FROM pages WHERE page_type NOT IN ('homepage', 'backlink', 'affiliate')");
$pages = $query->fetchAll(PDO::FETCH_ASSOC);

// XML yapısına başlamadan önce bir değişkene alalım
$sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
$sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

// Ana sayfayı ekliyoruz
$sitemap .= '<url>';
    $sitemap .= '<loc>' . home_url() . '</loc>';
    $sitemap .= '<lastmod>' . date('Y-m-d') . '</lastmod>';
    $sitemap .= '<changefreq>daily</changefreq>';
    $sitemap .= '<priority>1.0</priority>';
$sitemap .= '</url>';

// Veritabanından gelen sayfaları ekliyoruz
foreach ($pages as $page) {
    $sitemap .= '<url>';
        $sitemap .= '<loc>' . home_url() . '/' . htmlspecialchars($page['page_slug']) . '</loc>';
        
        // Eğer last_modified boşsa bugünün tarihi eklenir
        $lastmod = !empty($page['updated_at']) ? date('Y-m-d', strtotime($page['updated_at'])) : date('Y-m-d', strtotime($page['created_at']));
        $sitemap .= '<lastmod>' . $lastmod . '</lastmod>';
        
        // Sabit olarak günlük güncellenme ve öncelik ekliyoruz (isteğe bağlı değiştirebilirsin)
        $sitemap .= '<changefreq>weekly</changefreq>';
        $sitemap .= '<priority>0.8</priority>';
    $sitemap .= '</url>';
}

$sitemap .= '</urlset>';

// Sitemap çıktısını ekrana yazdır
echo $sitemap;

// Ayrıca dosya olarak kaydetmek için (örneğin: sitemap.xml)
// file_put_contents('sitemap.xml', $sitemap);
