# 记工

一套面向工地记工、考勤和工资结算场景的完整应用，包含：

- **移动端网页（H5）**：PHP 页面，手机浏览器直接使用。
- **Android App**：基于 uni-app x、Vue 3 和 UTS 开发，源码位于 `jigong-app`。
- **共用后端**：网页端和 App 使用同一套 PHP 接口、MySQL 数据库及账号体系，数据实时同步。

## 主要功能

- **记工**：支持点工、计件、加班、备注及现场图片。
- **流水与日历**：按时间查看记工记录和详情。
- **考勤表**：按月份、项目筛选，展示每位成员的点工、付款记录及合计。
- **项目管理**：维护项目、项目负责人及项目数据。
- **成员管理**：维护成员资料、工种、工资、头像及证件照片。
- **工资管理**：设置工种工资和每个工对应的工时。
- **付款与对账**：按成员或项目查看工钱、已付、未付，支持部分付款、全结清和付款明细。
- **共享管理**：通过共享功能协作管理数据。
- **消息中心**：查看系统消息、提交意见反馈。
- **个人中心**：修改用户名、手机号、密码和头像。
- **App 设置**：修改服务器地址，支持设备指纹解锁。

## 技术栈

| 部分 | 技术 |
| --- | --- |
| 网页端 | PHP、原生 JavaScript、HTML、CSS |
| 后端接口 | PHP PDO、PHP Session |
| 数据库 | MySQL，字符集 `utf8mb4` |
| App | uni-app x、Vue 3、UTS、`.uvue` 页面 |
| 文件上传 | PHP 本地文件存储，默认位于 `uploads` |

## 目录结构

```text
192.168.1.118/
├── index.php                 # 网页端首页
├── record.php                # 记一笔
├── attendance.php            # 考勤表
├── payment.php               # 付款
├── reconcile.php             # 对账
├── members.php               # 成员管理
├── project.php               # 项目管理
├── mine.php                  # 我的
├── install.php               # 首次安装向导
├── admin/                    # 网页端与 App 共用的后端接口
├── inc/                      # 数据库、配置、登录鉴权及数据表维护
├── css/                      # 网页端样式
├── js/                       # 网页端脚本
├── assets/                   # 字体等资源
├── images/                   # 网页端图片资源
├── uploads/                  # 头像、记工图片、证件照片等运行数据
└── jigong-app/               # Android App 源码
    ├── pages/                # App 各功能页面
    ├── static/               # App 静态资源
    ├── utils/api.uts         # 服务器地址及请求封装
    ├── manifest.json         # App 名称、版本、包名等配置
    └── pages.json            # 页面路由与底部导航
```

## 网页端安装

### 环境要求

- PHP **7.2 或更高版本**。
- PHP 扩展：`pdo_mysql`、`mbstring`、`json`、`zlib`。
- MySQL 5.7+ 或兼容的 MariaDB。
- Apache 或 Nginx，网站根目录指向本项目目录。

当前开发环境使用 PHPStudy、PHP 8.2 和 MySQL 5.7。

### 安装步骤

1. 将项目文件放到网站根目录。
2. 确保以下位置可写：
   - 网站根目录：安装程序需要生成 `install.lock`。
   - `inc`：安装程序需要生成数据库配置文件。
   - `uploads`：保存用户上传的图片。
3. 在浏览器打开：

   ```text
   http://你的服务器地址/install.php
   ```

4. 按安装向导完成环境检测、数据库配置和管理员账号设置。
   - 数据库不存在时，安装程序会尝试自动创建。
   - 数据库账号需要具有建库、建表和读写权限。
   - 安装程序会自动写入 `inc/config.php` 并生成 `install.lock`。
5. 安装完成后进入 `login.php` 登录。
6. 生产环境建议删除或重命名 `install.php` 和 `admin/install_api.php`，并保留 `install.lock`，避免重复安装。

> 已有数据的部署不要重新执行安装。请备份数据库，并直接核对 `inc/config.php` 中的连接信息。

## 主要配置

网页端配置位于 `inc/config.php`：

| 配置项 | 说明 |
| --- | --- |
| `DB_HOST` / `DB_PORT` | MySQL 地址和端口 |
| `DB_NAME` | 数据库名 |
| `DB_USER` / `DB_PASS` | 数据库账号和密码 |
| `SITE_NAME` | 站点名称 |
| `HOURS_PER_WORKDAY` | 默认多少小时计为 1 个工 |
| `UPLOAD_DIR` | 上传文件保存目录 |

数据表结构由 `inc/install_schema.sql` 初始化，`inc/schema.php` 负责后续字段补充，接口调用时会按需执行幂等检查。

## Android App 运行与打包

### 环境要求

- 安装支持 **uni-app x Android 开发**的 HBuilderX。
- 本项目使用 Vue 3 和 UTS，不是普通 Vue CLI 项目，无需在项目根目录执行 `npm install`。
- Android 包名：`com.jigong.app`。
- 最低 Android 版本：API 23（Android 6.0）。

### 运行步骤

1. 先完成网页端和后端安装，确认浏览器能够正常登录。
2. 使用 HBuilderX 打开 `jigong-app` 目录。
3. 选择“运行到手机或模拟器”中的 Android 目标进行调试。
4. 在 App 登录页点击服务器地址旁的“修改”，填写后端地址，例如：

   ```text
   http://192.168.1.118
   ```

   也可以进入“我的 → 设置”修改。地址必须以 `http://` 或 `https://` 开头，末尾无需填写具体 PHP 文件。
5. 使用网页端同一账号登录。登录后，项目、记工、考勤、付款和头像等数据与网页端共用。

App 默认服务器地址写在 `jigong-app/utils/api.uts` 的 `DEFAULT_SERVER` 中，App 内保存的服务器地址会覆盖该默认值。

### 打包注意事项

- 正式打包前修改 `manifest.json` 中的版本号、应用名称和图标。
- `manifest.json` 内如果存在本机绝对路径的图标或启动图配置，换电脑构建前需要改为项目内可访问的资源路径。
- 生产环境建议后端启用 HTTPS。
- `jigong-app/unpackage` 是编译和打包产物，不属于需要手动维护的源码。

## 后端接口

网页端和 App 共用 `admin` 下的接口：

| 文件 | 用途 |
| --- | --- |
| `auth_api.php` | 登录、注册、退出、当前用户信息 |
| `profile_api.php` | 个人资料、密码、用户头像 |
| `project_api.php` | 项目管理 |
| `member_api.php` | 成员、成员头像和证件照片 |
| `record_api.php` | 记工记录与流水 |
| `job_api.php` | 工种和工资设置 |
| `stat_api.php` | 考勤、付款、对账等统计 |
| `share_api.php` | 共享管理 |
| `message_api.php` | 消息与意见反馈 |

接口通过 PHP Session 识别登录用户。上传图片保存在 `uploads`，数据库保存相对路径；App 会根据当前服务器地址拼接完整图片 URL。

## 基本使用流程

1. 注册或登录账号。
2. 创建项目、添加工人成员并设置工种工资。
3. 在“记一笔”中录入点工或计件数据。
4. 在“流水”“日历”“考勤表”中核对记录。
5. 在“付款”中登记部分付款或全结清。
6. 在“对账”中查看应收、已付和未付数据。

## 数据备份

完整备份需要同时包含：

1. MySQL 数据库导出文件。
2. `uploads` 目录中的用户上传图片。
3. 如需保留当前环境配置，还应妥善保管 `inc/config.php`，但不要将真实密码提交到公开仓库。

## 提交 GitHub 前的检查

本项目包含本地运行配置和用户数据，公开仓库前请重点检查：

- `inc/config.php`：可能包含真实数据库密码。
- `uploads`：可能包含头像、身份证、银行卡和现场照片等隐私文件。
- `install.lock`：属于具体部署环境。
- `jigong-app/unpackage`：自动生成的编译产物，体积较大。
- 本地源码压缩包、数据库备份和调试日志：不应直接公开。
- `manifest.json`：检查本机绝对路径、证书或其他个人信息。

建议根据实际部署方式添加 `.gitignore`，例如：

```gitignore
/inc/config.php
/install.lock
/uploads/
/jigong-app/unpackage/
/jigong-app/.hbuilderx/
/基本功能app源码.zip
```

仓库根目录已提供 `.gitignore`。`inc/install_schema.sql` 是安装所需源码，不应当忽略。

注意：已经被 Git 跟踪的文件，不会因为加入 `.gitignore` 就自动停止跟踪；推送前应检查暂存区和提交历史，确认没有密码及隐私文件。
