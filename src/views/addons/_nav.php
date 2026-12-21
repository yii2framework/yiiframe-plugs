<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yiiframe\plugs\services\MarketService;

echo $this->render('_style');
// Bootstrap 3 的远程弹窗显示后仍可能保留 aria-hidden。
$this->registerJs(<<<'JS'
$('#ajaxModal').on('show.bs.modal.pm', function () {
    $(this).removeAttr('aria-hidden').attr({'role': 'dialog', 'aria-modal': 'true'});
}).on('hidden.bs.modal.pm', function () {
    $(this).attr('aria-hidden', 'true').removeAttr('aria-modal');
});
JS
);
$logged = (bool)MarketService::token();
$member = MarketService::member();
$tabs = ['market' => '插件市场', 'index' => '已安装', 'local' => '本地插件'];
if ($logged) {
    $tabs += ['my-orders' => '我的订单', 'my-uploads' => '我的上传'];
}
$active = $active === 'view' ? 'market' : $active;
$upgrades = $upgrades ?? MarketService::upgrades();
?>
<header class="pm pm-head">
    <div class="pm-brand">
        <svg width="30" height="32" viewBox="0 0 30 32" aria-hidden="true">
            <path fill="#3162e9" d="M15 0 29 8 15 16 1 8Z"/>
            <path fill="#6da9ff" d="M1 10 14 17.5V32L1 24.5Z"/>
            <path fill="#1c40af" d="M29 10 16 17.5V32L29 24.5Z"/>
            <path fill="white" d="m15 5 5 3-5 3-5-3Z"/>
        </svg>插件中心
    </div>
    <nav class="pm-nav" aria-label="插件管理">
        <?php foreach ($tabs as $key => $label): ?>
            <?= Html::a($label, ['/plugs/addons/' . $key], [
                'class' => 'pm-tab' . ($key === $active ? ' on' : ''),
                'aria-current' => $key === $active ? 'page' : null,
            ]) ?>
        <?php endforeach; ?>
    </nav>
    <div class="pm-account">
        <?php if ($upgrades): ?>
            <?= Html::a(count($upgrades) . ' 个可升级', ['/plugs/addons/market', 'state' => 'upgrade'], ['class' => 'pm-upgrade-pill']) ?>
        <?php endif; ?>
        <?php if ($logged): ?>
            <details class="pm-user">
                <summary><?= Html::encode($member['username'] ?? '市场账号') ?> ▾</summary>
                <?= Html::beginForm(['/plugs/member/unbind'], 'post') ?>
                    <button class="pm-btn danger" type="submit">解除账号绑定</button>
                <?= Html::endForm() ?>
            </details>
            <a class="pm-btn primary" href="<?= Url::to(['/plugs/addons/upload']) ?>"><i class="fa fa-upload"></i>上传插件</a>
        <?php else: ?>
            <a class="pm-btn primary" href="<?= Url::to(['/plugs/member/binding']) ?>" data-toggle="modal" data-target="#ajaxModal"><i class="fa fa-user"></i>绑定账号</a>
        <?php endif; ?>
    </div>
</header>
