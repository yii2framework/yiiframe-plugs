<?php

use common\helpers\Url;

/* 插件市场公共脚本：带 CSRF 的 POST、安装/升级、激活授权 */
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->getCsrfToken();
?>
<style>.swal-button--buy{background:#f59e0b}.swal-button--buy:not([disabled]):hover{background:#d97706}</style>
<script type="text/javascript">
    var plugsCsrf = {param: <?= json_encode($csrfParam) ?>, token: <?= json_encode($csrfToken) ?>};

    function plugsData(data) {
        data = data || {};
        data[plugsCsrf.param] = plugsCsrf.token;
        return data;
    }

    var plugsBusy = false;
    function plugsPost(url, params, title, text) {
        if (plugsBusy) { return; }
        swal({
            title: title, text: text || '',
            buttons: {cancel: '取消', confirm: '确认'}
        }).then(function (ok) {
            if (!ok || plugsBusy) { return; }
            plugsBusy = true;
            swal({title: '正在执行', text: '请勿关闭页面', buttons: false, closeOnClickOutside: false, closeOnEsc: false});
            $.post(url, plugsData(params), null, 'json').done(function (res) {
                plugsResult(res);
            }).fail(plugsAjaxFail).always(function () { plugsBusy = false; });
        });
    }
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('.pm-actions [data-payload]');
        if (!btn) { return; }
        var data = JSON.parse(btn.dataset.payload);
        plugsPost(btn.dataset.url, data, btn.textContent + ' ' + data.name + '？', btn.dataset.confirmText);
    });

    // 给当前域名再买一份：打开购买弹窗（和详情页的“购买”按钮一样）
    function plugsBuy(name) {
        var a = $('<a style="display:none" data-toggle="modal" data-target="#ajaxModal"></a>')
            .attr('href', <?= json_encode(Url::to(['/plugs/addons/purchase'])) ?> + (<?= json_encode(strpos(Url::to(['/plugs/addons/purchase']), '?') === false ? '?' : '&') ?>) + 'name=' + encodeURIComponent(name));
        a.appendTo('body');
        a[0].click();
        a.remove();
    }

    // 409：这份订单绑在别的域名上。可以换绑过来（原域名停用），也可以给当前域名再买一份（两个站点都能用）
    function plugsResult(res, retry, name) {
        if (res.code == 200) {
            swal({title: '成功', text: res.message, icon: 'success'}).then(function () {
                location.reload();
            });
        } else if (res.code == 409 && retry) {
            var buttons = {cancel: '取消'};
            name && (buttons.buy = {text: '再买一份给当前域名', value: 'buy', className: 'swal-button--buy'});
            buttons.rebind = {text: '换绑到当前域名', value: 'rebind'};
            swal({
                title: '该订单已绑定其他域名',
                text: res.message + '\n\n换绑：把这份授权搬到当前域名，原域名上的插件会停用。'
                    + (name ? '\n再买一份：给当前域名单独购买，两个站点都能用。' : ''),
                icon: 'warning',
                buttons: buttons
            }).then(function (v) {
                v === 'rebind' && retry();
                v === 'buy' && plugsBuy(name);
            });
        } else if (res.code == 401) {
            swal({title: '请先绑定会员账号', text: res.message, icon: 'warning'}).then(function () {
                location.reload();
            });
        } else {
            swal({title: '操作失败', text: res.message || '未知错误', icon: 'error'});
        }
    }

    function plugsAjaxFail(xhr) {
        swal({title: '请求失败', text: 'HTTP ' + xhr.status + '，请查看 runtime/logs', icon: 'error'});
    }

    // 从插件市场安装 / 升级
    function plugsInstall(name, version, upgrade, rebind) {
        if (plugsBusy) { return; }
        plugsBusy = true;
        swal({
            title: upgrade ? '升级中...' : '安装中...',
            text: '请不要关闭窗口',
            buttons: false,
            closeOnClickOutside: false,
            closeOnEsc: false
        });
        $.post('<?= Url::to(['remote-install']) ?>', plugsData({name: name, version: version, rebind: rebind ? 1 : 0}), function (res) {
            plugsResult(res, rebind ? null : function () {
                plugsInstall(name, version, upgrade, true);
            }, name);
        }, 'json').fail(plugsAjaxFail).always(function () { plugsBusy = false; });
    }

    // 为当前域名激活授权
    function plugsLicense(name, rebind) {
        if (plugsBusy) { return; }
        plugsBusy = true;
        $.post('<?= Url::to(['license']) ?>', plugsData({name: name, rebind: rebind ? 1 : 0}), function (res) {
            plugsResult(res, rebind ? null : function () {
                plugsLicense(name, true);
            }, name);
        }, 'json').fail(plugsAjaxFail).always(function () { plugsBusy = false; });
    }
</script>
