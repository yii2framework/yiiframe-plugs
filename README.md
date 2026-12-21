# YiiFrame 插件中心

## 1.2.1

本批从 1.2.0 重构市场客户端和安装流程。兼容 YiiFrame 3.x 从 3.2.0 起，4.x 从 4.2.0 起。其他主版本、预发布版本和不完整的版本号不会进入市场。框架版本取自 YiiFrame 的 debris 组件。插件自身使用独立的三段版本号。

### 发布说明

发布版的核心 PHP 代码经过静态混淆。保留公开接口、Yii 控制器和路由、模型属性、方法参数、视图及样式。运行时无需额外 Loader。源码备份的密码仅用于恢复归档，不参与运行。

### 接入方式

PHP 7.3 及以上，使用框架项目已有的 Yii 2、Guzzle、mbstring、ZIP、OpenSSL、二维码和迁移组件。保留后台 plugs 模块、路由引导、权限配置和现有 controllerMap。应用应提供数据库、会话、缓存、可写的后台 runtime 与 addons 目录。生产环境请将 plugsAuthHost 指向可信的 HTTPS 授权站 API 根地址，并保持 CSRF 校验开启。

此项目通过 Composer path 仓库管理源码。vendor/yii2framework/yiiframe-plugs 由 Composer 映射到 packages/yiiframe-plugs。同步到另一套 YiiFrame 时，将本目录放至该项目的 packages/yiiframe-plugs，合并下列仓库到 repositories 首位，并将 require 中 yii2framework/yiiframe-plugs 的约束改为 1.2.1。

~~~json
{
  "type": "path",
  "url": "packages/yiiframe-plugs",
  "options": {
    "versions": {"yii2framework/yiiframe-plugs": "1.2.1"},
    "reference": "config"
  }
}
~~~

在目标项目单独执行 composer update yii2framework/yiiframe-plugs，核对锁文件。保留 packages 目录随应用部署，更新后清理应用缓存并刷新长期运行的 PHP 进程。客户端本身无新增表或迁移。旧版本恢复时一并恢复原 composer.json、composer.lock 和对应依赖目录。

### 界面与业务流程

本地插件可以省略 `depend` 和 `brief_introduction`。读取本地配置、安装、升级和重载时，缺失或为 NULL 的这两个字段统一按空字符串处理。列表也兼容旧库里的 NULL，查看列表不会写回数据库。已声明的依赖仍按原规则检查。旧站即使数据库默认值为 NULL，也无需改表才能安装插件。

- 市场支持分类、关键字、价格、终端、安装状态、排序和卡片或列表视图。进入详情后返回可保留筛选和页码。已安装与本地目录显示依赖、代码版本差异、启停与升级提示。
- 市场按授权站、站点及完整框架版本区分缓存。市场请求失败时可查看最近 24 小时的公开目录，重新查询本地状态。安装前仍会在线核对版本与授权。分类和可升级提示通常缓存 10 分钟。
- 会员令牌保存在服务端会话。绑定后可以查询订单、扫码付款、查看上传和提交审核。上传包只有一个以插件标识命名的根目录。排除本地授权文件、私钥文件及运行目录。提交前请自行检查业务配置和示例数据。
- 兼容按插件名访问的详情页。授权站需要提供 plug/v1/default 下的详情、分类、订单和上传接口。在线安装使用 api=2，要求同源下载地址和 SHA-256。授权站对外域名及协议须与 plugsAuthHost 一致。老接口可提供部分浏览信息。
- 插件标识为字母开头的 1 至 40 个英文字母、数字或下划线。版本优先取适用当前分支的发布记录。历史未声明框架的本地包仍允许管理员检查安装。新包请明确写入 yiiframe，双分支为 YiiFrame3,YiiFrame4。仅适用于这两条新分支的版本在授权站审核时选 frame_scope=2。

### 接口变更与恢复

- 修改站点统一使用 POST 并校验登录、操作权限和 CSRF。旧的通用增删改接口已移除。ajax-update 接收 name 和 status（0 或 1）。install 接收 name 和 installData（1 为新装，0 为同版本重载）。upgrade-local 完成迁移后会重载菜单和权限。un-install 会检查已安装的反向依赖。账号解绑的 GET 仅显示确认页。
- 在线安装使用 remote-install，参数为 name、version 以及可选的 rebind。服务层建议调用 PluginOperation::remote。旧的直接解压入口 AddonsService::unzip 已删除。下载、校验、暂存和目录替换由 PackageDeployment 处理。ZIP 上限 50 MB，解压后上限 256 MB，最多 20000 项。拒绝目录穿越、重复路径、符号链接和包内授权文件。本站写操作通过后台 runtime/addons/market.lock 互斥，多节点需要共享支持文件锁的存储并统一部署代码。
- 同版本重装也会替换本地目录。升级前请备份数据库、原插件文件和授权文件，暂停相关任务。自动备份目录为后台 runtime/addons 下的插件名加时间戳目录，含 files.zip 及能从插件模型识别出的表的迁移快照。请限制备份目录的访问并设置保留期限。自动快照不覆盖所有业务数据。
- 迁移仅执行高于已安装版本且不超过目标版本的步骤，排序去重。普通数据变更与版本登记共用事务，线上切换异常时尝试恢复旧目录。MySQL DDL、外部服务调用及插件自行提交的事务可能无法回滚。遇到异常请暂停操作，检查后台日志、实际表结构和安装版本，必要时成套恢复数据库与插件目录，清缓存后再复核。若目录恢复失败，保留的 .market-* 暂存目录中可能有旧副本。禁止直接在线降级。

### 验证

在已安装项目依赖的根目录运行以下命令。自动检查不读取站点账号，不依赖远程服务或数据库。

~~~sh
php packages/yiiframe-plugs/tests/run.php
composer validate --no-check-publish
~~~

发布前分别在 3.2.0、4.2.0 隔离库验证安装和升级、依赖拦截、版本过滤、停用后升级、恢复旧目录及订单授权。检查两套后台的手机和桌面布局。正式付款、签发授权与审核上架需在受控环境另行验证。
