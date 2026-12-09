<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Document') ?> · PSDA</title>
<link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/fontawesome/css/all.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/documents.css')) ?>">
</head>
<body>
<div class="doc-toolbar no-print">
  <span><?= e($pageTitle ?? '') ?></span>
  <span><button type="button" data-print><i class="fa-solid fa-download"></i> Enregistrer en PDF ou imprimer</button></span>
</div>
<?= $content ?>
<script src="<?= e(asset('vendor/qrcode.min.js')) ?>"></script>
<script src="<?= e(asset('js/documents.js')) ?>"></script>
</body>
</html>
