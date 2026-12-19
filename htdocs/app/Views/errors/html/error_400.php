<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?php echo lang('Errors.badRequest'); ?></title>

    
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