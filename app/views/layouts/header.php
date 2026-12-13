<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (isset($pageTitle)): ?>
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($projectBaseUrl, ENT_QUOTES, 'UTF-8') ?>src/css/style.css">
    <script src="https://kit.fontawesome.com/94200745bb.js" crossorigin="anonymous"></script>
</head>
