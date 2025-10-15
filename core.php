<?php

global $path, $config, $db;
$path = trim($_SERVER['REQUEST_URI'], '/');
$config = include('config.php');

// Databsae Connect
try {
    $db = new PDO("mysql:host={$config['db_hostname']};dbname={$config['db_database']};charset=utf8mb4", $config['db_username'], $config['db_password']);
} catch ( PDOException $e ){
    print $e->getMessage();
}

function check_page_is_exist() {
    global $path, $db;

    if ( is_home() ) {
        $query = $db->query("SELECT * FROM pages WHERE page_type = 'homepage'")->fetch(PDO::FETCH_ASSOC);
    } else {
        $query = $db->query("SELECT * FROM pages WHERE page_slug = '{$path}'")->fetch(PDO::FETCH_ASSOC);
    }

    if ( !$query ) {
        header("Location: " . home_url());
        die();
    }

    return $query;
}

// Minify HTML
function minify_html($html) {
    // Gereksiz boşlukları ve satır sonlarını kaldır
    $search = [
        '/\>[^\S ]+/s',   // > karakterinden sonraki boşlukları siler
        '/[^\S ]+\</s',   // < karakterinden önceki boşlukları siler
        '/(\s)+/s',       // Fazla boşlukları tek bir boşluk haline getirir
    ];

    $replace = [
        '>',
        '<',
        '\\1',
    ];

    return preg_replace($search, $replace, $html);
}

function is_home() {
    global $path;

    if ( empty($path) || !isset($path) ) {
        return true;
    }

    return false;
}

function current_url() {
    return "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
}

function home_url() {
    global $config;
    return "https://$_SERVER[HTTP_HOST]";
}

function get_meta_title_and_desc() {
    global $path, $config, $db;

    $meta_title = null;
    $meta_desc = null;
    $image_url = null;

    $query = check_page_is_exist();
    if ( $query ){
        // print_r($query);
        $created_at = new DateTime($query['created_at']);
        $updated_at = new DateTime($query['updated_at'] ? $query['updated_at']: $query['created_at']);
        $image_url = "/" . ltrim($query['page_image'], '/');
        $page_title = $query['page_title'];
        $page_content = $query['page_content'];
        $seo_description = $query['seo_description'];

        if ( is_home() ) {
            // $meta_title = sprintf('%1$s - %1$s Giriş - %1$s Deneme Bonusu', $config['site_name'] );
            $meta_title = $page_title;
            $meta_desc = isset($seo_description) && $seo_description != '' ? $seo_description: sprintf('%1$s, sektörün lideri olarak en iyi deneyimi sunar. %1$s giriş için güncel bilgilere hemen erişin ve deneme bonusu fırsatını yakalayın.', $config['site_name'] );
        } else {
            $meta_title = sprintf('%1$s - %2$s', $page_title, $config['site_name'] );
            $meta_desc = isset($seo_description) && $seo_description != '' ? $seo_description: get_excerpt($page_content);
        }
    }
    $meta_desc = str_replace('{{SITE_NAME}}', $config['site_name'], $meta_desc);

    $o = '';
    $o .= "<title>{$meta_title}</title>" . PHP_EOL;
    $o .= "<meta name=\"description\" content=\"{$meta_desc}\" />" . PHP_EOL;
    $o .= "<meta name=\"copyright\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta name=\"author\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta name=\"publisher\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta name=\"OWNER\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta property=\"og:locale\" content=\"tr_TR\" />" . PHP_EOL;
    $o .= "<meta property=\"og:type\" content=\"website\" />" . PHP_EOL;
    $o .= "<meta property=\"og:title\" content=\"{$meta_title}\" />" . PHP_EOL;
    $o .= "<meta property=\"og:description\" content=\"{$meta_desc}\" />" . PHP_EOL;
    $o .= "<meta property=\"og:url\" content=\"" . current_url() . "\" />" . PHP_EOL;
    $o .= "<meta property=\"og:site_name\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta property=\"og:updated_time\" content=\"" . $updated_at->format(DateTime::ATOM) . "\" />" . PHP_EOL;
    $o .= $image_url != null ? "<meta property=\"og:image\" content=\"{$image_url}\" />" . PHP_EOL: null;
    $o .= $image_url != null ? "<meta property=\"og:image:secure_url\" content=\"{$image_url}\" />" . PHP_EOL: null;
    $o .= "<meta property=\"og:image:width\" content=\"1024\" />" . PHP_EOL;
    $o .= "<meta property=\"og:image:height\" content=\"1024\" />" . PHP_EOL;
    $o .= "<meta property=\"og:image:alt\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta property=\"og:image:type\" content=\"image/" . array_reverse(explode('.', $image_url))[0] . "\" />" . PHP_EOL;
    $o .= "<meta property=\"article:published_time\" content=\"" . $created_at->format(DateTime::ATOM) . "\" />" . PHP_EOL;
    $o .= "<meta property=\"article:modified_time\" content=\"" . $updated_at->format(DateTime::ATOM) . "\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:card\" content=\"summary_large_image\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:title\" content=\"{$meta_title}\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:description\" content=\"{$meta_desc}\" />" . PHP_EOL;
    // $o .= "<meta name=\"twitter:creator\" content=\"@betpas\" />" . PHP_EOL;
    $o .= $image_url != null ? "<meta name=\"twitter:image\" content=\"{$image_url}\" />" . PHP_EOL: null;
    $o .= "<meta name=\"twitter:label1\" content=\"Yazan\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:data1\" content=\"{$config['site_name']}\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:label2\" content=\"Okuma süresi\" />" . PHP_EOL;
    $o .= "<meta name=\"twitter:data2\" content=\"1 dakika\" />" . PHP_EOL;

    return $o;
}

function get_blogs($args = []) {
    global $db;

    $limit = "";
    if ( isset($args['limit']) && $args['limit'] > 0 ) {
        $limit = "LIMIT {$args['limit']}";
    }

    $results = $db->query("SELECT * FROM pages WHERE page_type = 'content_page' $limit")->fetchAll(PDO::FETCH_ASSOC);

    // Filtrelenmiş sonuçları saklayacağımız dizi
    $uniqueResults = [];

    // Benzersiz page_slug değerlerine göre filtreleme
    foreach ($results as $row) {
        $pageSlug = $row['page_slug'];
        
        // Her benzersiz page_slug için yalnızca ilk kaydı eklemek için:
        if (!isset($uniqueResults[$pageSlug])) {
            $uniqueResults[$pageSlug] = $row;
        }

        // Eğer yalnızca son kaydı almak isterseniz yukarıdaki if'i kaldırıp aşağıdakini kullanın:
        // $uniqueResults[$pageSlug] = $row;
    }

    return $uniqueResults;
}

function get_pages() {
    global $db;

    $results = $db->query("SELECT * FROM pages WHERE page_type NOT IN ('homepage', 'backlink', 'content_page', 'affiliate')")->fetchAll(PDO::FETCH_ASSOC);

    // Filtrelenmiş sonuçları saklayacağımız dizi
    $uniqueResults = [];

    // Benzersiz page_slug değerlerine göre filtreleme
    foreach ($results as $row) {
        $pageSlug = $row['page_slug'];
        
        // Her benzersiz page_slug için yalnızca ilk kaydı eklemek için:
        if (!isset($uniqueResults[$pageSlug])) {
            $uniqueResults[$pageSlug] = $row;
        }

        // Eğer yalnızca son kaydı almak isterseniz yukarıdaki if'i kaldırıp aşağıdakini kullanın:
        // $uniqueResults[$pageSlug] = $row;
    }

    return $uniqueResults;
}

function get_backlink() {
    global $db;

    $result = $db->query("SELECT page_content FROM pages WHERE page_type = 'backlink' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    return $result['page_content'];
}

function get_cache($cache_file) {
    // Cache dosyası mevcutsa ve 1 saatten (3600 saniyeden) daha yeni ise cache'den veri al
    if (file_exists($cache_file) && (time() - filemtime($cache_file) < 3600)) {
        return file_get_contents($cache_file);
    }
    return false; // Cache yoksa veya süresi dolmuşsa false döner
}

function set_cache($cache_file, $content) {
    // Cache dosyasını oluştur ve içeriği yaz
    file_put_contents($cache_file, $content);
}

function purge_cache() {
    // Kök dizindeki 'cache' klasörünün yolu
    $directory = __DIR__ . '/cache'; // Geçerli dizindeki 'cache' klasörü

    // Klasörün mevcut olup olmadığını kontrol et
    if (!is_dir($directory)) {
        echo "Hata: '$directory' klasörü mevcut değil.";
        exit;
    }

    // Klasördeki tüm dosya ve klasörleri tarama
    $files = scandir($directory);

    if ($files === false) {
        echo "Hata: '$directory' klasöründeki dosyalar okunamadı.";
        exit;
    }

    // 'index.html' dışındaki dosyaları sil
    foreach ($files as $file) {
        // '.' ve '..' özel dizinlerini atla
        if ($file === '.' || $file === '..' || $file === 'index.html') {
            continue;
        }

        $filePath = $directory . DIRECTORY_SEPARATOR . $file;

        // Dosya veya klasör olup olmadığını kontrol et ve sil
        if (is_file($filePath)) {
            if (!unlink($filePath)) {
                echo "$file dosyası silinemedi.<br>";
            }
        } elseif (is_dir($filePath)) {
            echo "$file bir klasör, silme işlemi yapılmadı.<br>";
        }
    }

    // echo "Silme işlemi tamamlandı.";
}

function get_excerpt($content, $length = 140) {
    // HTML etiketlerini temizle
    $clean_content = strip_tags($content);

    // Metnin ilk 140 karakterini al
    if (mb_strlen($clean_content) > $length) {
        $excerpt = mb_substr($clean_content, 0, $length) . '...'; // Karakter sınırını aşarsa "..." ekle
    } else {
        $excerpt = $clean_content; // Eğer içerik zaten kısa ise direkt döndür
    }

    return $excerpt;
}

function slugify($text, string $divider = '-') {

    $tr = array('ç', 'Ç', 'ğ', 'Ğ', 'ı', 'İ', 'ö', 'Ö', 'ş', 'Ş', 'ü', 'Ü');
    $en = array('c', 'C', 'g', 'G', 'i', 'I', 'o', 'O', 's', 'S', 'u', 'U');
    $text = str_replace($tr, $en, $text);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = str_replace(' ', '-', $text);

    // replace non letter or digits by divider
    $text = preg_replace('~[^\pL\d]+~u', $divider, $text);

    // transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);

    // remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);

    // trim
    $text = trim($text, $divider);

    // remove duplicate divider
    $text = preg_replace('~-+~', $divider, $text);

    // lowercase
    $text = strtolower($text);

    if (empty($text)) {
        return 'n-a';
    }

    return $text;
}
