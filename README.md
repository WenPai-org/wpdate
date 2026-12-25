<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".wordpress-org/og-1200x630-dark.png">
    <source media="(prefers-color-scheme: light)" srcset=".wordpress-org/og-1200x630.png">
    <img alt="文派日历（WPDate）" src=".wordpress-org/og-1200x630.png" width="100%">
  </picture>
</p>

# 文派日历（WPDate v2.1）

**文派日历（WPDate）** 面向中文 WordPress 站点、电商独立站与企业站群，提供 1900 至 2100 年中国农历、二十四节气、相对时间美化、三大双栖前台日历挂件，以及中国国务院法定节假日与周末调休补班计算服务。

## 核心能力

1. **公农历与二十四节气引擎（1900–2100）**
   - 覆盖 1900-01-31 至 2100-12-31 公农历转换，完整输出闰月标识（如「闰六月」）、干支纪年、生肖属相与动态除夕（自动识别腊月廿九小月除夕与腊月三十）。
   - 采用太阳视黄经天文算法（锁定 `Asia/Shanghai` 北京时间）精确判定二十四节气。
   - 安全装饰文章可见日期，自动跳过 `<time datetime>`、RSS 订阅、REST API 与结构化数据上下文，并支持相对时间美化。

2. **中国国务院法定节假日与调休补班服务**
   - 内置 `data/holiday-cn-2026.json` 与 `data/holiday-cn-2027.json` 官方节假日快照，断网或内网环境零外部依赖即可运行。
   - 支持从文派统一公共静态网关 `https://api.wpcy.com/date/v1/`（主源）与 `https://api.wpcy.net/date/v1/`（海外镜像）同步更新，自动执行 SHA-256 校验、JSON 格式断言与 WP Transient 缓存，异常时自动回退本地内置快照。

3. **公共 PHP 函数、短代码与 WordPress REST 路由**
   - **PHP 开发者函数**：
     - `wpdate_get_day_info( ?string $date = null ): ?array`
     - `wpdate_is_workday( ?string $date = null ): bool`
     - `wpdate_is_holiday( ?string $date = null ): bool`
     - `wpdate_is_makeup_workday( ?string $date = null ): bool`
     - `wpdate_next_workday( ?string $date = null, int $offset = 1 ): ?string`
     - `wpdate_count_workdays( string $start_date, string $end_date ): int`
     - `wpdate_add_work_hours( string $start_datetime, float $hours, array $schedule = [] ): ?string`
     - `wpdate_diff_work_hours( string $start_datetime, string $end_datetime, array $schedule = [] ): ?float`
   - **WordPress REST 路由**：
     - `GET /wp-json/wpdate/v1/day?date=2026-02-14`（亦支持 `/wp-json/wpdate/v1/day/2026-02-14`）
     - `GET /wp-json/wpdate/v1/workdays?start=2026-02-14&end=2026-02-28`
     - `GET /wp-json/wpdate/v1/workdays?start_datetime=2026-02-14%2016:30:00&add_hours=2`
     - `GET /wp-json/wpdate/v1/year/2026`
     - `GET /wp-json/wpdate/v1/month/2026/2`
   - **短代码**：
     - `[lunar_date post_id="" format="%date% (%lunar%)" date=""]`（向后兼容 v1.0）
     - `[wpdate_today]`、`[wpdate_workday_badge]`、`[wpdate_relative]`、`[wpdate_calendar year="2026" month="2"]`

4. **公共静态日历构建器（`scripts/build-public-api.py`）**
   - 基于 `data/holiday-cn-*.json` 编译生成可直接部署至静态存储与边缘缓存网络的 `meta.json`、`manifest.json`、`cn/2026.json`、`cn/2027.json`、`cn/latest.json`、`cn/holidays.ics` 与 `cn/holidays-off-only.ics`。

## 本地自测

```bash
# 1. PHP 语法与离线单元测试
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/test-wpdate-v2.php

# 2. 构建并校验公共静态日历产物
python3 scripts/build-public-api.py --output-dir /tmp/wpdate-public-v1
```

## 相关链接

- **产品主页**：[https://wpcy.com/date](https://wpcy.com/date)
- **文派叶子**：[https://wpcy.com](https://wpcy.com)
- **文派开源**：[https://wenpai.org](https://wenpai.org)
- **代码仓库**：[https://github.com/WenPai-org/wpdate-calendar](https://github.com/WenPai-org/wpdate-calendar)

Copyright © 2025–2026 WPCY.COM · 文派（广州）科技有限公司 · GPL v2 or later
