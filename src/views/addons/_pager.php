<?php
use yii\helpers\Html;
if ($pages <= 1) { return; }
$link = function ($number, $text) use ($mode, $params, $page) {
    return Html::a($text, ['/plugs/addons/' . $mode, 'page' => $number] + $params, [
        'aria-current' => $number === $page ? 'page' : null,
    ]);
};
?>
<nav class="pm-pager" aria-label="插件分页">
    <?= $page > 1 ? $link($page - 1, '上一页') : '' ?>
    <?php for ($i = 1; $i <= $pages; ++$i): ?>
        <?php if ($i === 1 || $i === $pages || abs($i - $page) <= 1): ?>
            <?= $link($i, $i) ?>
        <?php elseif ($i === 2 || $i === $pages - 1): ?><span>…</span><?php endif; ?>
    <?php endfor; ?>
    <?= $page < $pages ? $link($page + 1, '下一页') : '' ?>
</nav>
