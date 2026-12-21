<?php
use yii\helpers\Url;
use yii\helpers\Html;
use yiiframe\plugs\services\Catalog;

$this->title = '插件市场';
$this->params['breadcrumbs'][] = ['label' => $this->title];
$controls = compact('mode','all','params','filter','total','page','pages','groups','key','counts','choices');
?>
<?= $this->render('_nav', compact('upgrades') + ['active' => 'market']) ?>
<div class="pm">
    <?php if ($error): ?>
        <div class="pm-alert warn" role="alert"><?= Html::encode($error) ?> <?= Html::a('重试', ['market'] + $params, ['class' => 'pm-link']) ?></div>
    <?php endif; ?>
    <?= $this->render('_filters', $controls) ?>
    <?php if (!$list): ?>
        <div class="pm-card-box pm-empty">
            <i class="fa fa-puzzle-piece"></i>
            <?php if ($error): ?>
                暂时无法获取市场目录。<?= Html::a('查看本地插件', ['local'], ['class' => 'pm-link']) ?>
            <?php elseif ($all): ?>
                没有符合条件的插件。<?= Html::a('清除筛选', ['market'], ['class' => 'pm-link']) ?>
            <?php else: ?>暂无适用于当前框架的插件。<?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="pm-grid <?= $filter['layout'] === 'list' ? 'pm-list' : '' ?>">
    <?php foreach ($list as $p): ?>
        <?php $free = (float)$p['price'] <= 0; ?>
        <a class="pm-card" href="<?= Html::encode(Url::to(['view', 'name' => $p['name'], 'back' => $params + ['page' => $page]])) ?>">
            <div class="pm-card-top">
                <?= $this->render('_icon', ['plugin' => $p]) ?>
                <div class="pm-card-title">
                    <h2 title="<?= Html::encode($p['title']) ?>"><?= Html::encode($p['title']) ?></h2>
                    <span class="pm-sub"><?= Html::encode($p['name']) ?> · v<?= Html::encode($p['version']) ?></span>
                </div>
                <?php if ($p['upgrade']): ?><span class="pm-status update">可升级</span>
                <?php elseif ($p['installed']): ?><span class="pm-status">已安装</span>
                <?php elseif (!$free && !empty($p['purchased'])): ?><span class="pm-status">已购买</span><?php endif; ?>
            </div>
            <p class="pm-card-brief"><?= Html::encode($p['description'] ?: '查看插件详情与安装要求') ?></p>
            <div class="pm-card-tags">
                <span class="pm-tag blue"><?= Html::encode($p['category']) ?></span>
                <?php foreach ($p['terminals'] as $t): ?>
                    <?php if ($t !== 'admin'): ?><span class="pm-tag"><?= Catalog::TERMINALS[$t] ?></span><?php endif; ?>
                <?php endforeach; ?>
                <?php if ($p['demo_types']): ?><span class="pm-tag purple">在线演示</span><?php endif; ?>
            </div>
            <div class="pm-card-foot">
                <span><?= Html::encode($p['merchant']) ?> · <?= number_format($p['views']) ?> 次下载</span>
                <strong class="pm-price <?= $free ? 'free' : '' ?>"><?= $free ? '免费' : '¥' . rtrim(rtrim(number_format((float)$p['price'], 2, '.', ','), '0'), '.') ?></strong>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
    <?= $this->render('_pager', $controls) ?>
</div>
