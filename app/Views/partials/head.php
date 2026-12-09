<?php use App\Core\Env; ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($pageTitle ?? '') ? $pageTitle . ' · PSDA' : 'PSDA · Presidential Security & Diplomatic Academy') ?></title>
<meta name="description" content="<?= e($metaDescription ?? 'Académie internationale de formation en protection des hautes personnalités, sécurité institutionnelle, protocole présidentiel et diplomatique.') ?>">
<meta name="theme-color" content="#14263D">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/fontawesome/css/all.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/aos.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php foreach (($extraCss ?? []) as $css): ?>
<link rel="stylesheet" href="<?= e(asset($css)) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
