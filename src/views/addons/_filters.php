<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yiiframe\plugs\services\MarketService;

$market = $mode === 'market';
$route = '/plugs/addons/' . $mode;
$url = function ($field, $value) use ($params, $route, $choices) {
    if ($value === '' || (isset($choices[$field]) && $value === key($choices[$field]))) {
        unset($params[$field]);
    } else {
        $params[$field] = $value;
    }
    return Url::to([$route] + $params);
};
$active = array_diff_key($params, array_flip(['sort', 'layout', 'per-page']));
?>
<section class="<?= $market ? 'pm-hero' : 'pm-tools' ?>">
    <?php if ($market): ?>
        <?= $this->render('_art') ?>
        <h1>插件市场 <span>YiiFrame <?= Html::encode(MarketService::frameworkVersion()) ?></span></h1>
    <?php else: ?>
        <h1><?= $mode === 'index' ? '已安装插件' : '本地插件' ?><small><?= $all ?></small></h1>
    <?php endif; ?>
    <?= Html::beginForm([$route], 'get', ['class' => 'pm-search', 'role' => 'search']) ?>
        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></svg>
        <?= Html::input('search', 'keyword', $filter['keyword'], [
            'placeholder' => '搜索插件名称、标识、简介或开发商', 'aria-label' => '搜索插件', 'maxlength' => 100,
        ]) ?>
        <?php foreach ($params as $k => $value): ?>
            <?= $k !== 'keyword' ? Html::hiddenInput($k, $value) : '' ?>
        <?php endforeach; ?>
        <button type="submit" class="pm-btn primary">搜索</button>
    <?= Html::endForm() ?>
</section>
<div class="pm-filters">
    <?php if ($groups): ?>
    <div class="pm-categories">
        <?php foreach (['' => $market ? '全部分类' : '全部分组'] + $groups as $id => $label): ?>
            <?= Html::a(Html::encode($label) . '<small>' . ($counts[$id] ?? $all) . '</small>', $url($key, $id), [
                'class' => (string)$id === $filter[$key] ? 'on' : '',
                'aria-current' => (string)$id === $filter[$key] ? 'true' : null,
            ]) ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="pm-bar">
        <?php foreach (['price' => '价格', 'state' => '安装状态', 'terminal' => '支持终端'] as $field => $label): ?>
            <?php if (!isset($choices[$field])) { continue; } ?>
            <select aria-label="<?= $label ?>" class="pm-select <?= $filter[$field] !== 'all' ? 'on' : '' ?>" onchange="location.assign(this.value)">
                <?php foreach ($choices[$field] as $v => $text): ?>
                    <option value="<?= Html::encode($url($field, $v)) ?>" <?= $filter[$field] === $v ? 'selected' : '' ?>><?= $text ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
        <?php if ($active): ?>
            <?= Html::a('清除筛选', [$route] + array_diff_key($params, $active), ['class' => 'pm-link']) ?>
        <?php endif; ?>
        <div class="pm-sorting">
            <select class="pm-select" aria-label="排序" onchange="location.assign(this.value)">
                <?php foreach ($choices['sort'] as $v => $text): ?>
                    <option value="<?= Html::encode($url('sort', $v)) ?>" <?= $filter['sort'] === $v ? 'selected' : '' ?>><?= $text ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($market): ?>
                <div class="pm-layout-switch">
                <?php foreach (['grid' => 'M2 2h9v9H2zM13 2h9v9h-9zM2 13h9v9H2zM13 13h9v9h-9z', 'list' => 'M2 3h20v4H2zM2 10h20v4H2zM2 17h20v4H2z'] as $v => $path): ?>
                    <a href="<?= Html::encode($url('layout', $v)) ?>" class="<?= $filter['layout'] === $v ? 'on' : '' ?>" aria-label="<?= $choices['layout'][$v] ?>视图"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="<?= $path ?>"/></svg></a>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="pm-results">
    <span>共 <b><?= $total ?></b> 个插件<?php if ($filter['keyword'] !== ''): ?> · “<?= Html::encode($filter['keyword']) ?>”<?php endif; ?></span>
    <?php if ($pages > 1): ?><span>第 <?= $page ?> / <?= $pages ?> 页</span><?php endif; ?>
</div>
