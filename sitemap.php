<?php
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim(getenv('EXPLOREHUB_BASE_URL') ?: ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/');
$urls = [
    ['loc'=>$base.'/', 'changefreq'=>'weekly', 'priority'=>'1.0'],
    ['loc'=>$base.'/public/program-prioritas.php', 'changefreq'=>'weekly', 'priority'=>'0.8'],
    ['loc'=>$base.'/public/maps.html', 'changefreq'=>'monthly', 'priority'=>'0.7'],
];
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
  <url><loc><?= htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') ?></loc><changefreq><?= $url['changefreq'] ?></changefreq><priority><?= $url['priority'] ?></priority></url>
<?php endforeach; ?>
</urlset>
