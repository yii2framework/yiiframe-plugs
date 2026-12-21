<?php
use yii\helpers\Html;
use yii\helpers\Url;

$localOnly = !empty($plug['local_only']);
$selectable = array_values(array_filter($versions, function ($item) use ($installed) {
    return !$installed || version_compare($item['version'], $installed, '>=');
}));
?>
<div class="pm-dh-side">
    <div class="pm-price <?= $free ? 'free' : '' ?>"><?= $priceText ?></div>
    <?php if ($preview): ?>
        <span class="pm-btn primary lg disabled"><?= $free || !empty($plug['purchased']) ? '安装 v' . Html::encode($latest) : '购买 ' . $priceText ?></span>
    <?php elseif ($localOnly): ?>
        <?php if ($local['problem']): ?>
            <div class="pm-alert warn"><?= Html::encode($local['problem']) ?></div>
        <?php elseif ($installed !== null): ?>
            <span class="pm-btn lg disabled">已安装</span>
        <?php elseif (!$missing): ?>
            <button type="button" class="pm-btn primary lg" onclick='plugsPost(<?= json_encode(Url::to(['/plugs/addons/install'])) ?>, {name: <?= $nameJs ?>, installData: 1}, "安装本地插件？", <?= \yii\helpers\Json::htmlEncode((string)$plug['title']) ?>)'>安装本地插件</button>
        <?php endif; ?>
    <?php elseif (!$versions): ?>
        <span class="pm-btn lg disabled">当前框架暂无可用版本</span>
    <?php elseif (!$logged): ?>
        <a class="pm-btn primary lg" href="<?= Url::to(['/plugs/member/binding']) ?>" data-toggle="modal" data-target="#ajaxModal">绑定市场账号</a>
        <div class="pm-dh-note">绑定后可查询已购授权、购买和安装插件</div>
    <?php elseif (!$free && empty($plug['purchased'])): ?>
        <a class="pm-btn primary lg" href="<?= Url::to(['/plugs/addons/purchase', 'name' => $plug['name']]) ?>" data-toggle="modal" data-target="#ajaxModal">购买 <?= $priceText ?></a>
        <?php if (!empty($plug['other_domains'])): ?>
            <div class="pm-dh-note">已在 <?= Html::encode(implode('、', $plug['other_domains'])) ?> 购买。可单独购买或
                <a class="pm-link" href="javascript:;" onclick="<?= $installed !== null ? 'plugsLicense(' . Html::encode($nameJs) . ')' : 'pmInstall(false)' ?>">换绑到本站</a>，换绑后原域名停用。
            </div>
        <?php else: ?>
            <div class="pm-dh-note">微信扫码支付，按站点根域名授权</div>
        <?php endif; ?>
    <?php elseif (!$selectable): ?>
        <span class="pm-btn lg disabled">本站版本高于市场版本</span>
    <?php elseif (!$missing): ?>
        <select class="pm-select" id="pm-version" aria-label="选择安装版本">
            <?php foreach ($selectable as $i => $v): ?>
                <option value="<?= Html::encode($v['version']) ?>">v<?= Html::encode($v['version']) ?><?= $i === 0 ? '（最新）' : '' ?><?= $installed === $v['version'] ? '（已安装）' : '' ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" id="pm-install" class="pm-btn primary lg" onclick="pmInstall(<?= $installed ? 'true' : 'false' ?>)"><?= !$installed ? '安装' : ($canUpgrade ? '升级' : '重新安装') ?></button>
        <?php if ($local['code_version']): ?><div class="pm-dh-note">将备份并替换本地插件目录，请先备份数据库。</div><?php endif; ?>
    <?php endif; ?>
    <?php if (!$preview && $missing): ?>
        <div class="pm-alert warn">请先安装并启用
            <?php foreach ($missing as $i => $d): ?><?= $i ? '、' : '' ?><?= Html::a(Html::encode($d['title']), ['/plugs/addons/view', 'name' => $d['name']], ['class' => 'pm-link']) ?><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!$preview && $installed !== null): ?>
        <button class="pm-btn danger sm" type="button" onclick='plugsPost(<?= json_encode(Url::to(['/plugs/addons/un-install'])) ?>, {name: <?= $nameJs ?>}, "确认卸载插件吗？", "可能删除插件业务数据和数据表，操作不可撤销，请先备份。")'>卸载</button>
    <?php endif; ?>
</div>
