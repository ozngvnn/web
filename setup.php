<?php
function p($par = null)
{
    static $data = null;

    if ($data === null) {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $raw = file_get_contents('php://input');

        if (stripos($contentType, 'application/json') !== false) {
            $json = json_decode($raw, true);
            $data = is_array($json) ? $json : [];
        } elseif (!empty($_POST)) {
            $data = $_POST;
        } elseif (stripos($contentType, 'application/x-www-form-urlencoded') !== false) {
            parse_str($raw, $parsed);
            $data = $parsed;
        } else {
            $data = [];
        }
    }

    if ($par === null) {
        return $data;
    }

    return $data[$par] ?? null;
}

function getVal($key)
{
    $val = p($key);
    return $val !== null && $val !== '' ? $val : null;
}

$response = [];

function unzip()
{
    $response = [
        "status" => "error",
        "method" => null,
        "message" => null,
        "output" => null
    ];
    $zipFile = __DIR__ . '/files.zip';
    $extractTo = __DIR__;
    $selfFile = __FILE__;

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive;
        if ($zip->open($zipFile) === TRUE) {
            $zip->extractTo($extractTo);
            $zip->close();

            $response["status"] = "success";
            $response["method"] = "ZipArchive";
            $response["message"] = "Zip başarıyla çıkartıldı.";
        } else {
            $response["message"] = "ZipArchive zip dosyasını açamadı.";
        }
    } else {
        $availableFunctions = [];
        $checkFunctions = ['exec', 'shell_exec', 'system', 'passthru'];
        $disabled = explode(',', ini_get('disable_functions'));

        foreach ($checkFunctions as $func) {
            if (function_exists($func) && is_callable($func) && !in_array($func, $disabled)) {
                $availableFunctions[] = $func;
            }
        }

        if (!empty($availableFunctions)) {
            $cmd = "unzip -o " . escapeshellarg($zipFile) . " -d " . escapeshellarg($extractTo);
            $method = $availableFunctions[0];
            $output = $method($cmd);

            $response["status"] = "success";
            $response["method"] = $method;
            $response["message"] = "Zip shell komutu ile çıkarıldı.";
            $response["output"] = $output;
        } else {
            $response["message"] = "Ne ZipArchive mevcut ne de izin verilen shell fonksiyonları var.";
        }
    }

    return $response;
}

function configInit()
{

    $config = [
        'analytics_id' => getVal('analytics_id'),
        'analytics_data_stream_id' => getVal('analytics_data_stream_id'),
        'version' => getVal('version'),
        'root_url' => getVal('root_url'),
        'site_url' => getVal('site_url'),
        'site_name' => getVal('site_name'),
        'short_link' => getVal('short_link'),
        'db_hostname' => getVal('db_hostname'),
        'db_database' => getVal('db_database'),
        'db_username' => getVal('db_username'),
        'db_password' => getVal('db_password'),
        'apikey' => getVal('api_key'),
    ];

    $configFileContent = "<?php\nreturn " . var_export($config, true) . ";\n";

    $configFileDir = __DIR__ . "/config.php";

    $result = file_put_contents($configFileDir, $configFileContent);

    return $result !== false;
}

function sqlInit()
{
    $content = file_get_contents(__DIR__ . '/dump.sql');
    $replaced = str_replace(
        ['{{SITE_URL}}', '{{SITE_NAME}}', '{{SITE_EMAIL}}', '{{SHORT_LINK}}'],
        [getVal("site_url"), getVal("site_name"), getVal("site_email"), getVal("short_link")],
        $content
    );
    $result = file_put_contents(__DIR__ . '/dump.sql', $replaced);
    return $result !== false;
}

function databaseInit()
{

    $host = getVal('db_hostname');
    $dbname = getVal('db_database');
    $user = getVal('db_username');
    $pass = getVal('db_password');

    $dumpFile = __DIR__ . "/dump.sql";

    if (!file_exists($dumpFile)) {
        return ["success" => false, "error" => "dump.sql bulunamadı"];
    }

    try {
        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $sql = file_get_contents($dumpFile);

        try {
            $pdo->exec($sql);
            return ["success" => true, "method" => "exec"];
        } catch (PDOException $e) {
            $lines = explode("\n", $sql);
            $query = '';
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                    continue;
                }

                $query .= $line . "\n";

                if (substr(trim($query), -1) === ';') {
                    try {
                        $pdo->query($query);
                    } catch (PDOException $qe) {
                        return [
                            "success" => false,
                            "error" => "SQL hatası: " . $qe->getMessage(),
                            "query" => $query
                        ];
                    }
                    $query = '';
                }
            }

            return ["success" => true, "method" => "query"];
        }

    } catch (PDOException $e) {
        return ["success" => false, "error" => $e->getMessage()];
    }
}

function robotsInit()
{
    $filePath = __DIR__ . '/robots.txt';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    if (file_exists($filePath)) {
        return [
            "success" => true,
            "message" => "robots.txt zaten mevcut."
        ];
    }

    $content = "User-agent: *\n"
        . "Disallow: /admin\n"
        . "Allow: /\n"
        . "Sitemap: https://{$host}/sitemap.xml";

    $fileHandle = @fopen($filePath, "w");
    if (!$fileHandle) {
        return [
            "success" => false,
            "message" => "robots.txt oluşturulamadı (fopen hatası)."
        ];
    }

    $bytesWritten = fwrite($fileHandle, $content);
    fclose($fileHandle);

    if ($bytesWritten !== false && $bytesWritten === strlen($content)) {
        return [
            "success" => true,
            "message" => "robots.txt başarıyla oluşturuldu."
        ];
    }

    return [
        "success" => false,
        "message" => "robots.txt yazılamadı."
    ];
}


function cleanup()
{
    @unlink(__DIR__ . '/dump.sql');
    @unlink(__DIR__ . '/files.zip');
    @unlink(__DIR__ . '/setup.php');
    @unlink(__DIR__ . '/index.html');

    return [
        "status" => true
    ];
}

if (isset($_GET['process'])) {
    $process = $_GET['process'];

    switch ($process) {
        case "full_setup":
            $response["unzip"] = unzip();
            $response["config"] = configInit();
            $response['sqlInit'] = sqlInit();
            $response['databaseInit'] = databaseInit();
            $response['robotsInit'] = robotsInit();

            break;

        default:
            if (function_exists($process)) {
                $response[$process] = $process();
            } else {
                $response["error"] = "Geçersiz process: {$process}";
            }
    }
} else {
    $response["error"] = "process parametresi eksik.";
}

header('Content-Type: application/json');
echo json_encode($response);