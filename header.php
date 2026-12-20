<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MBG Kec.Limboro</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<?php $__asset_v = @filemtime(__DIR__.'/../assets/style.css') ?: time(); ?>
<link href="/bgn/assets/style.css?v=<?php echo $__asset_v; ?>" rel="stylesheet">
</head>
<body>
