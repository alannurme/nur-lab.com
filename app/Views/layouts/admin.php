<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title><?= esc($pageTitle ?? 'Command Console') ?> - <?= esc(setting('site_name', 'NUR LAB')) ?></title>

    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= esc(media_url($favicon), 'attr') ?>">
    <?php endif ?>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('assets/css/admin-style.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>">
    <script src="<?= asset_url('assets/js/csrf.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-header { margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; }
        .admin-header h1 { font-size: 2rem; margin-bottom: 0.5rem; }
        .admin-header p { color: var(--text-muted); }
    </style>
</head>
<body>
    <div class="stars-container">
      <div id="stars"></div>
      <div id="stars2"></div>
      <div id="stars3"></div>
    </div>

    <?php
    require_once APPPATH . 'Libraries/legacy/bootstrap.php';
    include APPPATH . 'Libraries/legacy/includes/sidebar.php';
    ?>

    <?= $content ?>
    <?php $this->setData(['chatArea' => 'admin']); ?>
    <?= $this->include('partials/chat_widget') ?>
    <script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
