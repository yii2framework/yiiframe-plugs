<?php
use yii\helpers\Html;
$this->title = '解除账号绑定';
echo $this->render('../addons/_style');
?>
<div class="pm">
    <div class="pm-card-box pm-pad">
        <h1>解除账号绑定</h1>
        <p>解除后需要重新绑定账号才能下载插件、查询订单或提交审核。</p>
        <?= Html::beginForm(['/plugs/member/unbind'], 'post') ?>
        <?= Html::a('返回市场', ['/plugs/addons/market'], ['class' => 'pm-btn']) ?>
        <button class="pm-btn danger" type="submit">确认解除</button>
        <?= Html::endForm() ?>
    </div>
</div>
