<?php
use yii\helpers\Html;
?>
<?= Html::beginForm(['/plugs/member/binding'], 'post', ['id' => 'pm-binding', 'class' => 'pm']) ?>
<div class="modal-header">
    <h4 class="modal-title">绑定插件市场账号</h4>
    <button type="button" class="close" data-dismiss="modal" aria-label="关闭">×</button>
</div>
<div class="modal-body">
    <div class="form-group">
        <?= Html::activeLabel($model, 'username', ['label' => '账号']) ?>
        <?= Html::activeTextInput($model, 'username', ['class' => 'form-control', 'placeholder' => '电子邮箱或用户名', 'required' => true, 'autocomplete' => 'username', 'maxlength' => 120]) ?>
    </div>
    <div class="form-group">
        <?= Html::activeLabel($model, 'password') ?>
        <?= Html::activePasswordInput($model, 'password', ['class' => 'form-control', 'required' => true, 'autocomplete' => 'current-password']) ?>
    </div>
    <?= Html::activeHiddenInput($model, 'group', ['value' => 'app']) ?>
    <a class="pm-link" target="_blank" rel="noopener noreferrer" href="https://www.yiiframe.com/lostpwd/">忘记密码</a>
    <a class="pm-link" target="_blank" rel="noopener noreferrer" style="margin-left:15px" href="https://www.yiiframe.com/register/">注册市场账号</a>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-default" data-dismiss="modal">取消</button>
    <button class="btn btn-primary" type="submit">确认绑定</button>
</div>
<?= Html::endForm() ?>
