<?php

use yii\helpers\FileHelper;
use yiiframe\plugs\services\AddonsService;
use yiiframe\plugs\services\Catalog;
use yiiframe\plugs\services\Framework;
use yiiframe\plugs\services\Inventory;
use yiiframe\plugs\services\PackService;
use yiiframe\plugs\services\PackageDeployment;
use yiiframe\plugs\services\PluginOperation;

// 只使用临时文件和 Yii 的内存缓存，不加载站点配置、数据库或会员账号。
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = $argv[1] ?? dirname(__DIR__, 3);
$loader = require $root . '/vendor/autoload.php';
$sourceDir = realpath(dirname(__DIR__) . '/src');
$loader->setPsr4('yiiframe\\plugs\\', [$sourceDir]);
$loader->addClassMap([Framework::class => $sourceDir . '/services/Framework.php']);
require $root . '/vendor/yiisoft/yii2/Yii.php';
Yii::setAlias('@common', $root . '/common');
Yii::setAlias('@yiiframe/plugs', dirname(__DIR__) . '/src');
$dir = sys_get_temp_dir() . '/plugs-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
new yii\console\Application([
    'id' => 'test', 'basePath' => $dir, 'runtimePath' => $dir,
    'components' => [
        'cache' => ['class' => yii\caching\ArrayCache::class],
        'debris' => new class {
            public function version() { return ['version' => '3.2.0']; }
        },
    ],
]);
Yii::setAlias('@addons', $dir . '/addons');
$count = 0;
function check($condition, string $title)
{
    global $count;
    if (!$condition) {
        throw new RuntimeException($title);
    }
    ++$count;
}
function archiveForTest(string $file, array $entries)
{
    $zip = new ZipArchive();
    $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('Demo/AddonConfig.php', 'new');
    foreach ($entries as $entry) {
        $zip->addFromString($entry, 'example');
    }
    $zip->close();
}

try {
    foreach (['3.2.0', '3.10.0', '4.2.0', '4.10.3'] as $version) {
        check(Framework::supported($version), $version);
    }
    foreach (['2.9.0', '3.1.99', '4.0.0', '4.1.99', '5.0.0', '4.2', '3.2.0-rc1', ''] as $version) {
        check(!Framework::supported($version), '拒绝 ' . $version);
    }
    check(Framework::accepts('YiiFrame3,YiiFrame4', '3.2.0', 2), '双分支声明');
    check(!Framework::accepts('YiiFrame4', '3.2.0'), '分支不匹配');
    check(!Framework::accepts('YiiFrame3', '3.2.0', 1), '旧版范围');
    check(!Framework::accepts('YiiFrame4.1', '4.2.0'), '分支小版本不匹配');
    $row = [
        'name' => 'Demo', 'title' => '查询示例', 'price' => 10, 'group' => 'daily',
        'terminals' => ['admin', ['code' => 'api'], 'api', 'other'],
        'versions' => [
            ['version' => '3.0.0', 'yiiframe' => 'YiiFrame4'],
            ['version' => '2.0.0', 'status' => 0],
            ['version' => '1.2.0'], ['version' => '1.10.0'], ['version' => '1.2.0'],
        ],
    ];
    check(array_column(Framework::releases($row, '3.2.0'), 'version') === ['1.10.0', '1.2.0'], '排序去重和过滤');
    check(Framework::releases($row, '4.2.0')[0]['version'] === '3.0.0', '4.x 发布版本');
    check(!Framework::releases(['version' => '1.0.0', 'versions' => []], '3.2.0'), '禁止回退到不适用版本');
    $rows = Catalog::normalize([$row, $row, ['name' => 'Bad/Name'] + $row, ['name' => 'Free', 'price' => 0] + $row], '3.2.0');
    check(count($rows) === 2 && $rows[0]['terminals'] === ['admin','api'], '目录去重与终端');
    foreach ($rows as $i => &$record) {
        $record += ['installed' => !$i, 'upgrade' => !$i, 'local_version' => '1.0.0'];
    }
    unset($record);
    $query = Catalog::search($rows, ['keyword' => '查询', 'terminal' => 'api', 'state' => 'upgrade', 'price' => 'pay']);
    check($query['total'] === 1 && $query['list'][0]['name'] === 'Demo', '组合筛选');
    $query = Catalog::search($rows, ['sort' => 'price', 'per-page' => 1, 'page' => 19, 'keyword' => ['bad']]);
    check($query['page'] === 2 && $query['list'][0]['name'] === 'Demo', '分页边界及非法输入');
    check(Inventory::missing(['depend' => 'Pay, Notify,Demo', 'name' => 'Demo'], ['Pay']) === ['Notify'], '缺少依赖');
    foreach ([['name' => 'Demo'], ['name' => 'Demo', 'depend' => null, 'brief_introduction' => null]] as $legacy) {
        $normalized = Inventory::normalizeInfo($legacy);
        check($normalized === ['name' => 'Demo', 'depend' => '', 'brief_introduction' => ''], '兼容未声明字段和数据库空值');
    }
    $declared = ['name' => 'Demo', 'depend' => 'Webuploader,Notify', 'brief_introduction' => '插件简介'];
    check(Inventory::normalizeInfo($declared) === $declared, '保留依赖声明和简介');
    check(Inventory::missing(Inventory::normalizeInfo($declared), ['Notify']) === ['Webuploader'], '不能绕过依赖检查');
    check(!AddonsService::isValidName('../Demo') && !AddonsService::isValidName(['Demo']), '非法插件标识');

    $zip = $dir . '/example.zip';
    foreach (['../outside', 'Other/file', 'Demo/../file', 'Demo/dir\\file', 'Demo/.license', 'Demo/addonconfig.php'] as $path) {
        archiveForTest($zip, [$path]);
        $rejected = false;
        try {
            PackageDeployment::extract('Demo', $zip, $dir . '/out');
        } catch (RuntimeException $e) {
            $rejected = $e->getCode() === 422;
        }
        check($rejected && !is_dir($dir . '/out'), '提前拒绝 ' . $path);
    }
    $live = Yii::getAlias('@addons/Demo');
    mkdir($live, 0700, true);
    file_put_contents($live . '/AddonConfig.php', 'original');
    file_put_contents($live . '/.license', 'secret');
    file_put_contents($live . '/.env', 'secret');
    $pack = PackService::pack('Demo');
    $reader = new ZipArchive();
    check($reader->open($pack) === true && $reader->numFiles === 1 && $reader->locateName('Demo/AddonConfig.php') !== false, '上传包排除本地凭证');
    $reader->close();
    archiveForTest($zip, []);
    $failed = false;
    try {
        PackageDeployment::apply('Demo', ['file' => $zip], function () use ($live) {
            check(file_get_contents($live . '/AddonConfig.php') === 'new', '切换目录');
            throw new RuntimeException('expected');
        });
    } catch (RuntimeException $e) {
        $failed = $e->getMessage() === 'expected';
    }
    check($failed && file_get_contents($live . '/AddonConfig.php') === 'original' && is_file($live . '/.license'), '恢复旧目录及授权文件');
    check(!is_file($zip) && !glob(dirname($live) . '/.market-*'), '清理下载与暂存文件');
    $lock = fopen(AddonsService::getAddonsBackupDir() . 'market.lock', 'c');
    flock($lock, LOCK_EX);
    $blocked = false;
    try {
        PluginOperation::run('Demo', function () {});
    } catch (RuntimeException $e) {
        $blocked = $e->getCode() === 423;
    } finally {
        fclose($lock);
    }
    check($blocked, '站点写锁');
    foreach (array_merge(get_declared_classes(), get_declared_interfaces()) as $type) {
        if (strpos($type, 'yiiframe\\plugs\\') === 0) {
            $path = realpath((new ReflectionClass($type))->getFileName());
            if (strpos($path, $sourceDir . DIRECTORY_SEPARATOR) !== 0) {
                throw new RuntimeException('测试加载了其他副本 ' . $type);
            }
        }
    }
    echo "通过 {$count} 项检查\n";
} finally {
    FileHelper::removeDirectory($dir);
}
