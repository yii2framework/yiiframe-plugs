<?php
use yii\helpers\Url;
use yii\helpers\Html;
use yiiframe\plugs\services\LicenseService;
use yiiframe\plugs\services\MarketService;

$installed = $mode === 'index';
$this->title = $installed ? '已安装' : '本地插件';
$this->params['breadcrumbs'][] = ['label' => $this->title];
$controls = compact('mode','all','params','filter','total','page','pages','groups','key','counts','choices');
$button = function ($label, $action, $name, $message, $params = [], $class = '') {
    return Html::button(Html::encode($label), [
        'class' => 'pm-btn sm ' . $class, 'data-url' => Url::to(['/plugs/addons/' . $action]),
        'data-payload' => ['name' => $name] + $params, 'data-confirm-text' => $message,
    ]);
};
?>
<?= $this->render('_nav', compact('upgrades') + ['active' => $mode]) ?>
<div class="pm">
    <?= $this->render('_filters', $controls) ?>
    <?php if (!$list): ?>
        <div class="pm-card-box pm-empty">
            <i class="fa fa-cube"></i>
            <?php if ($all): ?>没有符合条件的插件。<?= Html::a('清除筛选', [$mode], ['class' => 'pm-link']) ?>
            <?php elseif ($installed): ?>尚未安装插件。<?= Html::a('浏览插件市场', ['market'], ['class' => 'pm-link']) ?>
            <?php else: ?>没有待安装的插件。将插件目录放入 addons 后刷新此页。<?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="pm-inventory">
        <?php foreach ($list as $p): ?>
            <?php
            $name = $p['name'];
            $enabled = !empty($p['status']);
            $detail = ['view', 'name' => $name, 'origin' => $mode, 'back' => $params + ['page' => $page]];
            $license = $installed && $p['code'] ? LicenseService::status($name) : null;
            ?>
            <article class="pm-row">
                <div class="pm-summary">
                    <?= $this->render('_icon', ['plugin' => $p]) ?>
                    <div>
                        <h2><?= Html::a(Html::encode($p['title']), $detail) ?></h2>
                        <span class="pm-sub"><?= Html::encode($name . ' · ' . $p['category'] . ' · ' . $p['author']) ?></span>
                        <p><?= Html::encode($p['description'] ?? '') ?></p>
                    </div>
                </div>
                <div class="pm-version">
                    <b>v<?= Html::encode($p['version'] ?: '—') ?></b>
                    <?php if ($installed && $p['code'] && $p['code'] !== $p['version']): ?>
                        <span class="pm-sub">本地代码 v<?= Html::encode($p['code']) ?></span>
                    <?php endif; ?>
                    <?php if (isset($upgrades[$name])): ?>
                        <?= Html::a('市场新版 v' . Html::encode($upgrades[$name][1]), $detail, ['class' => 'pm-link']) ?>
                    <?php endif; ?>
                    <?php if (!empty($p['depend'])): ?><span class="pm-sub">依赖 <?= Html::encode($p['depend']) ?></span><?php endif; ?>
                </div>
                <div class="pm-health">
                    <?php if ($installed): ?>
                        <span class="pm-status <?= $enabled ? '' : 'off' ?>"><?= $enabled ? '已启用' : '已停用' ?></span>
                        <?php if ($license): ?>
                            <span class="<?= $license['ok'] ? 'pm-sub' : 'pm-no' ?>"><?= Html::encode($license['message']) ?></span>
                            <?php if (!$license['ok']): ?>
                                <?php if (MarketService::token()): ?>
                                    <button class="pm-btn sm" type="button" onclick="plugsLicense(<?= Html::encode(json_encode($name)) ?>)">激活授权</button>
                                <?php else: ?>
                                    <?= Html::a('绑定账号后激活', ['/plugs/member/binding'], ['class' => 'pm-link', 'data-toggle' => 'modal', 'data-target' => '#ajaxModal']) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="pm-sub"><?= Html::encode(str_replace(',', ' / ', $p['frames']) ?: '框架未声明') ?></span>
                    <?php endif; ?>
                    <?php if ($p['problem']): ?><span class="pm-no"><?= Html::encode($p['problem']) ?></span><?php endif; ?>
                </div>
                <div class="pm-actions">
                    <?php if (!$installed): ?>
                        <?= Html::a('详情', $detail, ['class' => 'pm-btn sm']) ?>
                        <?php if (!$p['problem']): ?>
                            <?= $button('安装', 'install', $name, '安装「' . $p['title'] . '」v' . $p['version'] . '，执行安装脚本并写入菜单与权限。', ['installData' => 1], 'primary') ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($enabled || (!$p['problem'] && !$p['localUpgrade'])): ?>
                            <?= $button($enabled ? '停用' : '启用', 'ajax-update', $name, ($enabled ? '停用后将隐藏相关菜单，保留数据。' : '启用后按现有权限显示相关菜单。'), ['status' => (int)!$enabled]) ?>
                        <?php endif; ?>
                        <?php if ($p['localUpgrade']): ?>
                            <?= $button('升级到 ' . $p['code'], 'upgrade-local', $name, '将执行升级脚本并重载配置，请先备份数据库。', [], 'primary') ?>
                        <?php elseif (!$p['problem']): ?>
                            <?= $button('重载配置', 'install', $name, '重新读取菜单和权限配置，完成后请检查角色授权。', ['installData' => 0]) ?>
                        <?php endif; ?>
                        <?= $button('卸载', 'un-install', $name, '卸载「' . $p['title'] . '」可能删除业务数据和数据表。请先备份，此操作无法撤销。', [], 'danger') ?>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
<div class="pm"><?= $this->render('_pager', $controls) ?></div>
<?= $this->render('_js') ?>
