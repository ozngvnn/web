<?php
include 'core.php';

// Cache dosyası ismini belirle (her URL için farklı bir dosya adı olsun)
global $path;
// $request_uri = trim($_SERVER['REQUEST_URI'], '/');
$request_uri = isset($path) && !empty($path) ? $path: 'home'; // Örneğin "/iletisim"
$cache_directory = __DIR__ . '/cache'; // __DIR__ geçerli çalışma dizinini temsil eder
$cache_file = "{$cache_directory}/{$request_uri}-" . md5($request_uri) . ".html"; // Cache dosyası: cache/iletisim.html

if ( is_dir($cache_directory) ) {

    // Mevcut izinleri kontrol et
    $desired_permissions = 0755; // yazma izni
    $current_rermissions = fileperms($cache_directory) & 0777; // Sadece izin bitlerini al

    if ($current_rermissions !== $desired_permissions) {
        // İzinleri güncelle
        chmod($cache_directory, $desired_permissions);
    }

    // Cache kontrolü: Cache varsa cache'den oku ve sayfayı göster
    if ( $cache_content = get_cache($cache_file)) {
        echo $cache_content;
        exit; // Cache var ise sayfa gösterildikten sonra çıkılır
    }
}

// Eğer cache yoksa veritabanından içerik çek ve sayfayı oluştur
ob_start(); // Çıktıyı yakalamaya başla


$query = $db->query("SELECT * FROM pages WHERE page_type = 'homepage'")->fetch(PDO::FETCH_ASSOC);
if ( $query ){
    // print_r($query);
    $created_at = new DateTime($query['created_at']);
    $updated_at = new DateTime($query['updated_at'] ? $query['updated_at']: $query['created_at']);
    $image_url = "/" . ltrim($query['page_image'], '/');
    $meta_desc = isset($query['seo_description']) && $query['seo_description'] != '' ? $query['seo_description']: sprintf('%1$s, sektörün lideri olarak en iyi deneyimi sunar. %1$s giriş için güncel bilgilere hemen erişin ve deneme bonusu fırsatını yakalayın.', $config['site_name'] );
}
?>
<!DOCTYPE html>
<html ⚡ lang="tr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo get_meta_title_and_desc(); ?>
    <link rel="canonical" href="<?php echo current_url(); ?>" />
    <link rel="icon" type="image/png" href="/favicon.jpg" />

    <!-- Css -->
    <style amp-custom>
        <?php include __DIR__ . "/css/core.css"; ?>
        a#notification-bar,
        a#register-btn {
            background-color: #a3f330;
            color: #222222;
        }
        a#notification-bar:hover,
        a#register-btn:hover {
            background-color: #8cd025;
        }
    </style>
    <style amp-boilerplate>body{-webkit-animation:-amp-start 8s steps(1,end) 0s 1 normal both;-moz-animation:-amp-start 8s steps(1,end) 0s 1 normal both;-ms-animation:-amp-start 8s steps(1,end) 0s 1 normal both;animation:-amp-start 8s steps(1,end) 0s 1 normal both}@-webkit-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-moz-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-ms-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@-o-keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}@keyframes -amp-start{from{visibility:hidden}to{visibility:visible}}</style><noscript><style amp-boilerplate>body{-webkit-animation:none;-moz-animation:none;-ms-animation:none;animation:none}</style></noscript>
    <script async src="https://cdn.ampproject.org/v0.js"></script>
    <script async custom-element="amp-analytics" src="https://cdn.ampproject.org/v0/amp-analytics-0.1.js"></script>

    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "Organization",
            "image": "<?php echo $image_url; ?>",
            "url": "<?php echo home_url(); ?>",
            "logo": "<?php echo $image_url; ?>",
            "name": "<?php echo $config['site_name']; ?>",
            "description": "<?php echo $meta_desc; ?>",
            "email": "destek@<?php echo $config['site_url']; ?>"
        }
    </script>

    <script type="application/ld+json">
        {
            "@context": "https://schema.org/",
            "@type": "WebSite",
            "name": "<?php echo $config['site_name']; ?>",
            "alternateName": "<?php echo $config['site_name']; ?> Giriş",
            "url": "<?php echo home_url(); ?>",
            "potentialAction": {
                "@type": "SearchAction",
                "target": "<?php echo home_url(); ?>/?s={search_term_string}",
                "query-input": "required name=search_term_string"
            }
        }
    </script>

    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "LocalBusiness",
            "name": "<?php echo $config['site_name']; ?>",
            "url": "<?php echo home_url(); ?>",
            "logo": "<?php echo $image_url; ?>",
            "image": "<?php echo $image_url; ?>",
            "address": {
                "@type": "PostalAddress",
                "streetAddress": "Kuştepe, Mecidiyeköy Yolu Cd. No:12",
                "addressLocality": "İstanbul",
                "addressRegion": "Şişli",
                "postalCode": "34381",
                "addressCountry": "TR"
            },
            "telephone": "+90 850 555 0 444"
        }
    </script>

</head>
<body class="bg-slate-100 text-base text-black">

    <!-- Analytics -->
    <amp-analytics type="gtag" data-credentials="include">
        <script type="application/json">
            {
                "vars" : {
                    "gtag_id": "<?php echo $config['analytics_data_stream_id']; ?>",
                    "config" : {
                        "<?php echo $config['analytics_data_stream_id']; ?>": { "groups": "default" }
                    }
                }
            }
        </script>
    </amp-analytics>

    <!-- Header -->
    <input type="checkbox" id="offcanvas-menu" on="change:AMP.setState({ offcanvas_menu: (event.checked ? true : false) })" [checked]="offcanvas_menu" class="hidden" />
    <header class="py-5 bg-white">
        <div class="container flex items-center justify-between">
            <!-- Header Left -->
            <div class="flex gap-4 items-center">
                <!-- Header Logo -->
                <a href="<?php echo home_url(); ?>" rel="home" class="flex text-3xl font-bold"><?php echo $config['site_name']; ?></a>
            </div>

            <!-- Header Menu -->
            <?php /* ?>
            <nav class="hidden lg:inline">
                <ul class="flex items-center gap-1">
                    <li><a href="<?php echo $config['short_link']; ?>" class="flex py-2 px-4 font-semibold">Giriş Yap</a></li>
                    <li><a href="<?php echo $config['short_link']; ?>" class="flex py-2 px-4 font-semibold" id="register-btn">Kayıt Ol</a></li>
                </ul>
            </nav>
            <?php */ ?>

            <?php /* ?>
            <!-- Navigation Hamburger -->
            <label for="offcanvas-menu" class="p-3 bg-slate-200 lg:hidden">
                <svg viewBox="0 0 512 512" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16px" height="16px"><path d="M0 96c0-13.255 10.745-24 24-24h464c13.255 0 24 10.745 24 24s-10.745 24-24 24H24c-13.255 0-24-10.745-24-24zm0 160c0-13.255 10.745-24 24-24h464c13.255 0 24 10.745 24 24s-10.745 24-24 24H24c-13.255 0-24-10.745-24-24zm0 160c0-13.255 10.745-24 24-24h464c13.255 0 24 10.745 24 24s-10.745 24-24 24H24c-13.255 0-24-10.745-24-24z"></path></svg>
                <svg viewBox="0 0 512 512" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16px" height="16px"><path d="M71.029 71.029c9.373-9.372 24.569-9.372 33.942 0L256 222.059l151.029-151.03c9.373-9.372 24.569-9.372 33.942 0 9.372 9.373 9.372 24.569 0 33.942L289.941 256l151.03 151.029c9.372 9.373 9.372 24.569 0 33.942-9.373 9.372-24.569 9.372-33.942 0L256 289.941l-151.029 151.03c-9.373 9.372-24.569 9.372-33.942 0-9.372-9.373-9.372-24.569 0-33.942L222.059 256 71.029 104.971c-9.372-9.373-9.372-24.569 0-33.942z"></path></svg>
            </label>
            <?php */ ?>

        </div>
    </header>

    <!-- Mobile Menu -->
    <div id="mobile-menu__wrapper" class="mb-5">
        <nav class="hidden">
            <ul class="flex flex-col bg-white w-full">
                <li><a href="<?php echo home_url(); ?>" class="flex py-2 px-4 font-semibold border-t-2 border-solid border-slate-200 hover:text-blue"><?php echo $config['site_name']; ?></a></li>
            </ul>
        </nav>
    </div>

    <!-- Notification Bar -->
    <?php /* ?>
    <a href="<?php echo $config['short_link']; ?>" target="_blank" id="notification-bar" class="flex items-center justify-center text-center gap-2 py-4 px-5 font-bold text-xl md:text-2xl lg:text-3xl uppercase">
        <span><svg aria-hidden="true" role="img" height="1em" width="1em" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M173.898 439.404l-166.4-166.4c-9.997-9.997-9.997-26.206 0-36.204l36.203-36.204c9.997-9.998 26.207-9.998 36.204 0L192 312.69 432.095 72.596c9.997-9.997 26.207-9.997 36.204 0l36.203 36.204c9.997 9.997 9.997 26.206 0 36.204l-294.4 294.401c-9.998 9.997-26.207 9.997-36.204-.001z"></path></svg></span>
        <span><?php echo $config['site_name']; ?> Giriş İçin Tıkla!</span>
    </a>
    <?php */ ?>

    <!-- Banners -->
    <?php
        $affiliate = $db->query("SELECT * FROM pages WHERE page_type = 'affiliate'")->fetch(PDO::FETCH_ASSOC);
        if ( $affiliate ) {
    ?>
    <div id="header-bottom-banners" class="mb-5">
        <div class="container grid md:grid-cols-2 gap-4">
            <!-- <div class=" w-full h-auto"></div> -->
            <?php echo $affiliate['page_content']; ?>
        </div>
    </div>
    <?php } ?>

    <!-- Main -->
    <main class="container mb-5">

        <!-- Content Wrapper -->
        <div class="grid lg:grid-cols-10 gap-5">
            <!-- Content -->
            <?php

                if ( !empty($path) && isset($path) ) {
                    $query = $db->query("SELECT * FROM pages WHERE page_slug = '{$path}'")->fetch(PDO::FETCH_ASSOC);

                    if ( $query ){

                        // print_r($query);
                        $created_at = new DateTime($query['created_at']);
                        $updated_at = new DateTime($query['updated_at'] ? $query['updated_at']: $query['created_at']);
                        $image_url = "/" . ltrim($query['page_image'], '/');
                    }
                }
                

            ?>
            <div class="post-content lg:col-span-7 bg-white p-5" itemscope itemtype="https://schema.org/Article">

                <!-- Banner -->
                <?php /* ?>
                <?php if ( $image_url != null ) { ?>
                    <amp-img data-hero width="1792" height="580" src="<?php echo $image_url; ?>" alt="<?php echo $config['site_name']; ?>" class="flex mb-5 w-full h-auto object-contain" layout="intrinsic">
                        <amp-img fallback data-hero width="1792" height="580" src="<?php echo $image_url; ?>" alt="<?php echo $config['site_name']; ?>" class="flex w-full h-auto object-contain" layout="intrinsic"></amp-img>
                    </amp-img>
                <?php } ?>
                <?php */ ?>

                <meta itemprop="image" content="<?php echo $image_url; ?>" />

                <meta itemprop="datePublished" content="<?php echo $created_at->format(DateTime::ATOM); ?>" />
                <meta itemprop="dateModified" content="<?php echo $updated_at->format(DateTime::ATOM); ?>" />

                <span itemprop="author" itemscope itemtype="https://schema.org/Person">
                    <meta itemprop="url" content="<?php echo home_url(); ?>" />
                    <meta itemprop="name" content="<?php echo $config['site_name']; ?>" />
                </span>

                <?php
                    $content = str_replace(
                        [
                            '{{SITE_NAME}}',
                            '{{SITE_EMAIL}}',
                        ],
                        [
                            $config['site_name'],
                            "<a href=\"mailto:destek@{$config['site_url']}\">destek@{$config['site_url']}</a>",
                        ],
                        $query['page_content']
                    );
                    if ( $query['page_type'] == 'faq_page' ) {

                    } else if ( $query['page_type'] == 'static_page' ) {
                        echo "<h1 itemprop=\"headline\">{$config['site_name']}</h1>";
                        echo "<div itemprop=\"text\">{$content}</div>";
                    } else {
                        echo $content;
                    }
                ?>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-3 bg-[#e7e7e7] p-5">
                <h2 class="font-bold text-black text-3xl leading-none mb-5">Son Yazılar</h2>

                <ul class="wp-block-latest-posts__list wp-block-latest-posts">
                    <?php
                        $blogs = get_blogs();
                        if ( count($blogs) > 0 ) {
                            foreach ($blogs as $blog) {
                                echo "<li><a class=\"py-1 inline-flex text-black hover:text-blue underline\" href=\"" . home_url() . "/{$blog['page_slug']}\"><h3>{$blog['page_title']}</h3></a></li>";
                            }
                        }
                    ?>
                </ul>
            </div>

        </div>

    </main>

    <!-- Footer -->
    <footer class="bg-[#111] text-white">
        <div class="container py-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">

            <!-- Contact -->
            <div class="">
                <div class="font-bold text-4xl mb-4"><?php echo $config['site_name']; ?></div>

                <ul class="footer-menu">
                    <li>Kuştepe, Mecidiyeköy Yolu Cd. No:12, 34381 Şişli/İstanbul</li>
                    <li>destek@<?php echo $config['site_url']; ?></li>
                    <li>+90 850 555 0 444</li>
                </ul>

            </div>

            
            <!-- Contact -->
            <div class="">
                <div class="text-xl font-semibold mb-2">Site Haritası</div>
                <nav>
                    <?php
                        $pages = get_pages();

                        if ( count($pages) > 0 ) {
                            echo "<ul class=\"footer-menu\">";
                            foreach ($pages as $page) {
                                echo "<li><a href=\"" . home_url() . "/{$page['page_slug']}\">{$page['page_title']}</a></li>";
                            }
                            echo "</ul>";
                        }
                    ?>
                </nav>
            </div>

            <!-- Contact -->
            <div class="sm:col-span-2">
                <div class="text-xl font-semibold mb-2">Sayfalar</div>
                <nav>
                    <?php
                        $pages = get_blogs(['limit' => 10]);

                        if ( count($pages) > 0 ) {
                            echo "<ul class=\"footer-menu sm:grid-cols-2\">";
                            foreach ($pages as $page) {
                                echo "<li><a href=\"" . home_url() . "/{$page['page_slug']}\">{$page['page_title']}</a></li>";
                            }
                            echo "</ul>";
                        }
                    ?>
                </nav>
            </div>
        </div>

        <div class="border-t border-solid border-white/20">
            <div class="container flex flex-col sm:flex-row gap-2 items-center justify-center sm:justify-between w-full text-sm py-4">
                <span>© <?php printf('%s %s',  $config['site_name'], date('Y')); ?></span>
                <span>İletişim: <a href="https://cutt.ly/betseo" target="_blank" rel="nofollow">Bet SEO</a></span>
            </div>
        </div>

        <div class="container flex items-center justify-center sm:justify-start flex-wrap gap-1 w-full text-sm pb-4 text-white/40"><?php echo get_backlink(); ?></div>

    </footer>

</body>
</html>
<?php

// Sayfa içeriğini cache dosyasına yaz
$cache_content = minify_html(ob_get_contents()); // Çıktıyı yakala
set_cache($cache_file, $cache_content); // Cache'e yaz

ob_end_flush(); // Çıktıyı gönder ve buffer'ı kapat

?>