<?php
use yii\helpers\Html;
use yiiframe\plugs\services\Catalog;

$this->title = $plug['title'];
$get = Yii::$app->request->get();
$origins = ['market' => '插件市场', 'index' => '已安装', 'local' => '本地插件'];
$origin = Catalog::param($get, 'origin');
$origin = isset($origins[$origin]) ? $origin : 'market';
$back = [$origin];
foreach (['keyword','group','cate','price','state','terminal','sort','layout','page','per-page'] as $field) {
    $value = Catalog::param((array)($get['back'] ?? []), $field);
    if ($value !== '') {
        $back[$field] = $value;
    }
}
$this->params['breadcrumbs'][] = ['label' => $origins[$origin], 'url' => $back];
$this->params['breadcrumbs'][] = ['label' => Html::encode($this->title)];
?>
<?= $this->render('_nav', ['active' => $origin]) ?>
<div class="pm" style="margin:-4px 0 12px">
    <?= Html::a('‹ 返回' . $origins[$origin], $back, ['class' => 'pm-link']) ?>
    <?php if ($error !== ''): ?>
        <div class="pm-alert warn" style="margin-top:10px"><?= Html::encode($error) ?> 当前显示本地插件信息。</div>
    <?php endif; ?>
</div>
<?= $this->render('_detail', ['plug' => $plug, 'local' => $local, 'preview' => false]) ?>
<?= $this->render('_js') ?>
