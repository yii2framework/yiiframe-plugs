<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yiiframe\plugs\services\LicenseService;
$config = [
    'name' => $name,
    'create' => Url::to(['create-order']),
    'query' => Url::to(['query-order']),
    'qr' => Url::to(['qrcode']),
    'csrf' => [Yii::$app->request->csrfParam => Yii::$app->request->getCsrfToken()],
];
?>
<div class="pm" id="pm-purchase">
    <div class="modal-header">
        <h4 class="modal-title">确认购买</h4>
        <button type="button" class="close" data-dismiss="modal" aria-label="关闭">×</button>
    </div>
    <div class="modal-body">
        <table class="pm-kv">
            <tr><td>插件</td><td><?= Html::encode($detail['title'] . ' · ' . $name) ?></td></tr>
            <tr><td>订单金额</td><td class="pm-price">¥<?= number_format((float)$detail['price'], 2) ?></td></tr>
            <tr><td>当前站点</td><td><?= Html::encode($model->domain) ?></td></tr>
        </table>
        <div class="pm-alert info"><?= LicenseService::isDevHost($model->domain)
            ? '当前为开发站点，首次在正式域名安装时绑定授权。'
            : '订单将绑定到根域名 ' . Html::encode(LicenseService::rootDomain($model->domain)) . '，请确认域名无误。' ?></div>
        <div style="text-align:center">
            <img class="pm-qr" alt="微信支付二维码" width="185" height="185" style="display:none">
            <p role="status" aria-live="polite"></p>
        </div>
    </div>
    <div class="modal-footer">
        <button class="pm-btn" type="button" data-dismiss="modal">关闭</button>
        <button class="pm-btn primary" type="button" id="pm-create">生成微信付款码</button>
        <button class="pm-btn primary" type="button" id="pm-query" style="display:none">刷新支付状态</button>
    </div>
</div>
<script>
(function ($, cfg) {
    var root = $('#pm-purchase'), status = root.find('[role=status]'), create = root.find('#pm-create');
    var query = root.find('#pm-query'), timer, trade, attempts = 0, closed = false, waiting = false;
    function post(route, data) {
        return $.ajax({url: route, type: 'POST', data: $.extend({}, cfg.csrf, data), dataType: 'json', timeout: 20000});
    }
    function check() {
        if (closed || waiting || !trade) { return; }
        clearTimeout(timer);
        waiting = true;
        query.prop('disabled', true);
        post(cfg.query, {out_trade_no: trade}).done(function (r) {
            if (closed) { return; }
            if (+r.code === 200) {
                status.text('支付成功，正在刷新授权…');
                location.reload();
            } else if (+r.code === 201 && ++attempts < 60) {
                status.text('请使用微信扫码支付，正在等待付款。');
                timer = setTimeout(check, 3000);
            } else {
                status.text(+r.code === 201 ? '尚未确认付款，请手动刷新支付状态。' : r.message);
            }
        }).fail(function () { status.text('查询失败，请手动刷新支付状态。'); })
        .always(function () { waiting = false; query.prop('disabled', false); });
    }
    root.closest('.modal').one('hide.bs.modal', function () { closed = true; clearTimeout(timer); });
    query.on('click', check);
    create.on('click', function () {
        create.prop('disabled', true);
        status.text('正在创建订单…');
        post(cfg.create, {name: cfg.name, price: <?= Json::htmlEncode((string)$detail['price']) ?>}).done(function (r) {
            if (closed) { return; }
            if (+r.code !== 200) {
                status.text(r.message || '暂时无法下单。');
                return;
            }
            var url = Array.isArray(r.data) ? r.data[0] : r.data;
            try { trade = new URL(url).searchParams.get('out_trade_no'); } catch (e) {}
            if (!trade) { status.text('未取得订单号，请核对我的订单后再试。'); return; }
            create.hide();
            query.show();
            root.find('.pm-qr').on('error', function () { status.text('付款码加载失败，请稍后重试。'); })
                .attr('src', cfg.qr + (cfg.qr.indexOf('?') < 0 ? '?' : '&') + 'url=' + encodeURIComponent(url)).show();
            status.text('请使用微信扫码支付，正在等待付款。');
            timer = setTimeout(check, 3000);
        }).fail(function () { status.text('下单结果未知，请核对我的订单，避免重复付款。'); });
    });
})(jQuery, <?= Json::htmlEncode($config) ?>);
</script>
