<?php
$page += [
    'title' => 'MANDAT',
    'nav'   => '',
    'css'   => [],
    'body'  => '',
    'bare'  => false,
    'js'    => [],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page['title']) ?> · MANDAT</title>
<script src="<?= asset('js/awal.js') ?>"></script>
<link rel="manifest" href="<?= url('manifest.php') ?>">
<meta name="theme-color" content="#0F2942">
<link rel="apple-touch-icon" href="<?= asset('img/ikon-192.png') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/favicon-32.png') ?>">
<link rel="icon" type="image/png" sizes="64x64" href="<?= asset('img/favicon-64.png') ?>">
<link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('css/components/motion.css') ?>">
<?php foreach ($page['css'] as $css): ?>
<link rel="stylesheet" href="<?= asset('css/' . $css . '.css') ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= asset('css/tema.css') ?>">
</head>
<body class="<?= e($page['body']) ?>" data-tz="<?= e(situs('tz_iana')) ?>" data-zona="<?= e(situs('zona_waktu')) ?>">
<div class="m">
<?php if (!$page['bare']) { require INC . '/layout/header.php'; } ?>
