<?php
declare(strict_types=1);

$flash = get_flash();
if ($flash !== null) : ?>
    <div class="alert alert-<?= e($flash['type']); ?> mt-3 mb-0" role="alert" id="msg">
        <?= e($flash['message']); ?>
    </div>
<?php endif;
