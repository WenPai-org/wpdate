# 文派日历（WPDate）代理执行契约

- 仓元真源：`wenpai-plugin.json`（`slug=wpdate` / `version=2.1.1` / `channel=wenpai` / `multisite_profile=M3`）。
- 文档链接规范：插件内所有面向用户的文档与帮助链接统一指向 `https://wpcy.com/document`（文档写作源位于 `docs.cocobook.com`，经 `wpdocs` 渲染至 `wpcy.com`）。
- 统一验证门禁入口：
  - 语法与套件规范检查：`bash scripts/gate.sh lint`
  - 离线单元与契约测试：`bash scripts/gate.sh test`
  - 白名单候选包构建校验：`bash scripts/gate.sh package`
  - 全量门禁一键校验：`bash scripts/gate.sh verify-all`
- 代码与目录红线：
  - 单业务 PHP 文件保持 `<=500L` 模块化拆分，禁止堆砌巨型类。
  - 严禁修改 `lib/wenpai-admin-ui/`（保持 `VENDOR_MANIFEST.sha256` 校验 100% 完整）；严禁暂存 `vendor/`、`node_modules/`、`.codegraph/`、`build/` 或 `__pycache__/`。
  - 多站点配置与缓存遵循 `M3` 画像规范，卸载脚本保持单站与多站点双模式净度。
- 本仓专属红线：前台保持零外部请求，多站点全网激活与子站继承保持零报错（Keep frontend zero external calls and multisite network activation clean）。
