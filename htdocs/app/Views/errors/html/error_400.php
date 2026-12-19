<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?php echo lang('Errors.badRequest'); ?></title>
    <?php $rootCssVersion = file_exists(FCPATH . 'assets/css/global/root.css') ? filemtime(FCPATH . 'assets/css/global/root.css') : '1'; $errorCssVersion = file_exists(FCPATH . 'assets/css/global/error-400.css') ? filemtime(FCPATH . 'assets/css/global/error-400.css') : '1'; ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/root.css?v=' . $rootCssVersion); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/global/error-400.css?v=' . $errorCssVersion); ?>">

    
</head>

<body>
    <div class="wrap">
        <h1>400</h1>

        <p>
            <?php if (ENVIRONMENT !== 'production') { ?>
            <?php echo nl2br(esc($message)); ?>
            <?php } else { ?>
            <?php echo lang('Errors.sorryBadRequest'); ?>
            <?php } ?>
        </p>
    </div>
</body>

</html>