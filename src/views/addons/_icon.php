<?php
use yii\helpers\Html;
use yiiframe\plugs\common\AddonHelper;

$src = $plugin['logo'] ?? '';
if (!preg_match('~^https?://~i', $src)) {
    $src = is_file(Yii::getAlias('@addons/' . $plugin['name'] . '/icon.jpg')) ? AddonHelper::getAddonIcon($plugin) : '';
}
?>
<span class="pm-icon" aria-hidden="true">
    <?= Html::encode(mb_substr($plugin['title'], 0, 1)) ?>
    <?php if ($src): ?>
        <?= Html::img($src, ['alt' => '', 'loading' => 'lazy', 'referrerpolicy' => 'no-referrer', 'onerror' => 'this.remove()']) ?>
    <?php endif; ?>
</span>
