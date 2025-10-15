<?php

if ( !isset($_POST) || !isset($_POST['apikey'])  ) {
    echo json_encode([ 'result' => false, 'message' => 'Hata oluştu. Err #1' ]);
    die;
}


include 'core.php';

$config = include('config.php');

if ( $_POST['apikey'] != $config['apikey'] ) {
    echo json_encode([ 'result' => false, 'message' => 'Hata oluştu. Err #2' ]);
    die;
}

if ( !isset($_POST['title']) || !isset($_POST['content']) || !isset($_POST['link']) || !isset($_POST['image']) || !isset($_POST['content_type']) || !isset($_POST['seo_description']) ) {
    echo json_encode([ 'result' => false, 'message' => 'Hata oluştu. Err #3' ]);
    die;
}

// Databsae Connect
try {
    $db = new PDO("mysql:host={$config['db_hostname']};dbname={$config['db_database']};charset=utf8mb4", $config['db_username'], $config['db_password']);
} catch ( PDOException $e ){
    print $e->getMessage();
}

if ( !isset($_POST) || !isset($_POST['apikey'])  ) {
    echo json_encode([ 'result' => false, 'message' => $_POST ]);
    die;
}

$title = isset($_POST['title']) ? $_POST['title']: null;
$content = isset($_POST['content']) ? $_POST['content']: null;
$link = isset($_POST['link']) ? $_POST['link']: null;
$image = isset($_POST['image']) ? $_POST['image']: null;
$content_type = isset($_POST['content_type']) ? $_POST['content_type']: null;
$seo_description = isset($_POST['seo_description']) ? $_POST['seo_description']: null;
/**
 * Content Types;
 * - homepage
 * - content_page
 * - faq_page
 */
$remote_id = isset($_POST['remote_id']) ? $_POST['remote_id']: null;

if ( $remote_id != null && $remote_id > 0 ) {
    $query = $db->prepare("UPDATE pages SET page_title = :page_title, page_slug = :page_slug, page_content = :page_content, seo_description = :seo_description, page_image = :page_image WHERE page_id = :page_id");
    $update = $query->execute([
        "page_title" => $title,
        "page_slug" => $link,
        "page_content" => $content,
        "seo_description" => $seo_description,
        "page_image" => $image,
        "page_id" => $remote_id,
    ]);

    if ( $update ){
        purge_cache();
        echo json_encode([ 'result' => true, 'data' => [ 'remote_id' => $remote_id, 'type' => 'update' ] ]);
        die;
    } else {
        echo json_encode([ 'result' => false, 'message' => 'İçerik güncellenirken hata oluştu.' ]);
        die;    
    }
} else {

    $query = $db->query("SELECT * FROM pages WHERE page_slug = '$link'")->fetch(PDO::FETCH_ASSOC);
    if ( $query ){
        $query = $db->prepare("UPDATE pages SET page_title = :page_title, page_content = :page_content, seo_description = :seo_description, page_image = :page_image, page_type = :page_type WHERE page_slug = :page_slug");
        $update = $query->execute([
            "page_title" => $title,
            "page_slug" => $link,
            "page_content" => $content,
            "seo_description" => $seo_description,
            "page_image" => $image,
            "page_type" => $content_type,
        ]);
    
        if ( $update ){
            purge_cache();
            echo json_encode([ 'result' => true, 'data' => [ 'page_slug' => $link, 'type' => 'update' ] ]);
            die;
        } else {
            echo json_encode([ 'result' => false, 'message' => 'İçerik güncellenirken hata oluştu.' ]);
            die;    
        }
    } else {
        $query = $db->prepare("INSERT INTO pages SET page_title = :page_title, page_slug = :page_slug, page_content = :page_content, seo_description = :seo_description, page_image = :page_image, page_type = :page_type");
        $insert = $query->execute([
            "page_title" => $title,
            "page_slug" => $link,
            "page_content" => $content,
            "seo_description" => $seo_description,
            "page_image" => $image,
            "page_type" => $content_type,
        ]);
    
        if ( $insert ){
            purge_cache();
            echo json_encode([ 'result' => true, 'data' => [ 'remote_id' => $db->lastInsertId(), 'type' => 'insert' ] ]);
            die;
        } else {
            echo json_encode([ 'result' => false, 'message' => 'İçerik eklenirken hata oluştu.' ]);
            die;    
        }
    }

}

echo json_encode([ 'result' => false, 'message' => 'Nerdesin ?' ]);
die;