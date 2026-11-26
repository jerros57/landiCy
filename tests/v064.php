<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\Importer;
use LandiCy\ScriptPreview;
$count = 0;
function check064(bool $value, string $label): void {
    global $count;
    if (!$value) throw new RuntimeException($label);
    $count++;
    echo "PASS $label\n";
}
$root = sys_get_temp_dir().'/landicy-preview-064-'.bin2hex(random_bytes(6));
mkdir($root.'/source/components', 0700, true);
mkdir($root.'/source/img', 0700);
try {
    $pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
    file_put_contents($root.'/source/img/logo.png', $pixel);
    file_put_contents($root.'/source/components/header.html', '<header><img src="img/logo.png" alt="Logo"></header>');
    file_put_contents($root.'/source/index.html', '<title>Preview</title><div id="header-container"></div><h1>Preview</h1>');
    $manifest = Importer::prepareDirectory($root.'/storage', 1, $root.'/source', '');
    Importer::attach($root.'/storage', $manifest['token'], 1, 1);
    $html = ScriptPreview::html($root.'/storage', 1, 'index.html', 'synthetic-nonce');
    check064(str_contains($html, 'data:image/png;base64,'), 'Main preview embeds its logo');
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $script = $document->getElementsByTagName('script')->item(0)->textContent;
    $prefix = 'window.LANDICY_SNAPSHOT=';
    $end = strpos($script, ';// SPDX-License-Identifier:');
    check064($end !== false, 'Resource model is present');
    $model = json_decode(substr($script, strlen($prefix), $end-strlen($prefix)), true, 32, JSON_THROW_ON_ERROR);
    check064(!str_contains($model['resources']['components/header.html'], 'base64,'), 'Fetched component does not duplicate bitmap payload');
    check064(str_contains($model['resources']['components/header.html'], 'action=import-file'), 'Fetched component retains an explicit private resource reference');
    check064($model['assets']['img/logo.png'] === 'data:image/png;base64,'.base64_encode($pixel), 'Exact logo bytes remain available to the sandbox');
    check064(!str_contains($html, 'allow-same-origin'), 'Preview does not enable shared origin');
    echo "$count preview PHP checks PASS\n";
} finally {
    Importer::remove($root);
}
