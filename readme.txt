=== WPDate ===
Contributors: wenpai, wpcy
Tags: calendar, lunar, holidays, solar-terms, workdays
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 2.1.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

文派日历（WPDate）为 WordPress 提供精准中国农历、二十四节气、相对时间美化、前台日历小工具与国务院法定节假日及调休补班计算服务。

== Description ==

文派日历（WPDate）面向中文 WordPress 站点、电商独立站与多站点站群，提供 1900–2100 年中国公农历转换、二十四节气天文推算、安全文章日期美化、三大双栖前台日历挂件，以及中国国务院法定节假日与周末调休补班计算接口。

核心特性：

* 1900–2100 公农历与二十四节气：完整保留闰月标识（如「闰六月」）、干支生肖、动态腊月廿九/三十除夕判定与北京时间太阳视黄经节气。
* 国务院法定节假日与周末调休补班：内置 2026–2027 官方节假日快照，支持从文派公共日历网关（`https://api.wpcy.com/date/v1` 主源与 `https://api.wpcy.net/date/v1` 海外镜像）自动校验 SHA-256 同步，断网零依赖可用。
* 三大前台双栖挂件（同时支持古腾堡原生区块、经典侧栏小工具与短代码）：
  * 今日日历卡片：`wpdate/today-card` / `[wpdate_today_card]`（可选按需加载月度现代黄历宜忌分片，内置整页静态缓存跨午夜东八区日期校准）。
  * 紧凑迷你月历：`wpdate/mini-calendar` / `[wpdate_calendar]`（客户端无刷新翻月，避免搜索引擎抓取动态翻页链接）。
  * 假期倒计时与店铺营业提示条：`wpdate/holiday-banner` / `[wpdate_holiday_banner]`（支持 WooCommerce 商品页假期物流提示与站点自定义停发日期区间覆写）。
* 港澳台与海外华人站点适配：支持切换纯农历节气模式（隐藏中国大陆周末调休角标）与 `zh_TW` / `zh_HK` 繁体历法专名。
* 开发者 PHP 与 REST 接口：提供 `/wp-json/wpdate/v1/day`、`/workdays`、`/year/{year}`、`/month/{year}/{month}` 与 `wpdate_is_workday()`、`wpdate_add_work_hours()` 等函数。

产品主页与在线万年历：[https://wpcy.com/date](https://wpcy.com/date)

== Installation ==

1. 上传 `wpdate` 目录至 `/wp-content/plugins/` 并激活插件。
2. 前往 WordPress 后台「设置 → 文派日历」配置文章日期美化、网关线路或自定义休班区间。
3. 在古腾堡编辑器搜索「文派日历」或在「外观 → 小工具」中添加日历卡片、迷你月历或假期提示横幅。

== Changelog ==

= 2.1.1 =
* 新增：补齐完整 `languages/wpdate-calendar.pot` 多语言翻译模板，覆盖后台配置页、前台日历挂件与状态诊断文案。
* 优化：同步插件头部元数据、版本常量与候选发行包校验规则至 2.1.1，支持从 `updates.wenpai.net` 平滑升级。

= 2.1.0 =
* 新增：三大前台双栖组件（今日日历卡片、紧凑迷你月历、假期倒计时与店铺营业提示横幅），同时支持古腾堡区块、经典小工具与短代码。
* 新增：整页静态缓存跨午夜东八区（Asia/Shanghai）客户端日期自动校准与无刷新月历翻页。
* 新增：按需从公共静态网关拉取月度现代黄历宜忌分片并缓存 30 天，主插件保持轻量不捆绑大词库。
* 新增：站点自定义休/班日期区间覆写（适配电商提前停发快递与店庆休假）、港澳台纯农历模式与简繁历法专名自动适配。
* 新增：接入 `updates.wenpai.net` 标准更新器与白名单打包校验脚本。

= 2.0.0 =
* 重构：模块化架构升级，完整覆盖 1900–2100 农历位图、动态除夕与太阳视黄经二十四节气。
* 新增：内置 2026–2027 中国国务院法定节假日与调休补班快照，支持 `api.wpcy.com/date/v1` 与 `api.wpcy.net/date/v1` 主备校验同步。
* 新增：`/wp-json/wpdate/v1/*` REST 路由与 `wpdate_is_workday()`、`wpdate_add_work_hours()` 等开发者函数。
* 修复：彻底消除旧版日期过滤器对 `<time datetime>`、RSS 与 REST 结构化数据的 HTML 标签污染及全局后台样式冲突。

= 1.0.0 =
* 初始版本发布，支持基础文章农历日期显示与 `[lunar_date]` 短代码。
