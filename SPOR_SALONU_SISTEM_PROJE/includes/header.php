<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($sayfa_basligi ?? 'Panel'); ?> | GymTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Ortak tasarım: renk değişkenleri, hareketli arka plan ve "Arka Plan" seçim paneli -->
    <link rel="stylesheet" href="../assets/css/kinetix.css">
    <!-- Panel düzeni: kenar menü, kartlar, tablolar, formlar, mesajlar -->
    <link rel="stylesheet" href="../assets/css/panel.css">
    <!-- localStorage'daki görünüm tercihini (renk, animasyon) okuyup uygular -->
    <script src="../assets/js/arka-plan.js"></script>
</head>

<body class="panel-govde rol-<?php echo e($_SESSION['kullanici']['rol'] ?? ''); ?>">