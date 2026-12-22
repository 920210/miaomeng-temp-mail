# 喵盟风格临时邮箱 · 一键部署说明

基于 [kasteckis/TempFastMail](https://github.com/kasteckis/TempFastMail)（GPL-3.0）二次开发，完整复刻「喵盟临时邮箱」核心玩法：

- 中文黑金「暗夜橘猫」主题，站点名称/标语可通过 `.env` 自定义
- 免注册即用、验证码自动识别 + 一键复制
- 邮箱**免注册找回**（输入地址即可），邮箱地址**永不过期**
- 邮件约 48 小时自动清理
- **LINUX DO Connect** OAuth2 登录（未登录也能用）
- 登录用户默认 **10 个私人邮箱**：自定义前缀、仅本人可见、删除不返还额度、已删除的可随时「复活」
- 管理后台（EasyAdmin）：域名、邮箱、邮件、用户、博客管理

---

## 1. 准备

- 一台能跑 Docker / Docker Compose 的服务器（Linux 推荐）
- 一个托管在 **Cloudflare** 的域名（用来免费收信）
- 可选：在 <https://connect.linux.do/dash/sso> 申请的 **LINUX DO Connect** 应用

## 2. 配置环境变量（`.env`）

```dotenv
# 站点访问地址，必须是外网可访问的最终地址（影响 OAuth 回调、canonical）
DEFAULT_URI=https://tfm.example.com

# 随机密钥（务必修改，可用 openssl rand -hex 32 生成）
APP_SECRET=请替换为随机字符串

# 站点品牌
SITE_NAME=喵盟临时邮箱
SITE_TAGLINE=喵天下第一好！喵统一宇宙！
ADMIN_CONTACT=

# 私人邮箱额度（默认 10）
PRIVATE_EMAIL_QUOTA=10

# 收信 API 鉴权 key（与 Cloudflare Email Worker 里配置的一致）
CREATE_RECEIVED_EMAIL_API_AUTHORIZATION_KEY=请替换为随机字符串

# 邮件保留小时数（只清邮件，地址永不过期）
DELETE_EMAILS_AND_INBOXES_OLDER_THAN_HOURS=48

# 首次启动自动创建的后台管理员（只在系统里一个用户都没有时生效）
ADMIN_EMAIL=admin@admin.dev
ADMIN_PASSWORD=请改成强密码

# LINUX DO Connect（不填则站点仍可免登录使用，只是不显示登录按钮）
LINUXDO_CLIENT_ID=你的client_id
LINUXDO_CLIENT_SECRET=你的client_secret
# 留空时默认为 DEFAULT_URI + /connect/linuxdo/callback
LINUXDO_REDIRECT_URI=

# Centrifugo 实时连接（前后端一致即可）
CENTRIFUGO_API_KEY=请替换为随机字符串

# 防滥用限速（管理员登录后自动不限速；设为 false 可关闭）
RATE_LIMIT_ENABLED=true
# 匿名用户（按客户端 IP）
RATE_LIMIT_CREATE_ANON_PER_MINUTE=5
RATE_LIMIT_RESTORE_ANON_PER_MINUTE=10
# 普通登录用户 ROLE_USER 的默认值（后台“限速设置”可改，单个用户可在“用户”编辑页单独覆盖）
RATE_LIMIT_CREATE_USER_PER_MINUTE=8
RATE_LIMIT_RESTORE_USER_PER_MINUTE=30
```

> 注意：`.env` 里 `DEFAULT_URI`、`LINUXDO_REDIRECT_URI` 必须与浏览器最终访问的地址完全一致（http/https、端口、结尾不加 `/`）。  
> LINUX DO Connect 应用的回调地址填写：`https://你的域名/connect/linuxdo/callback`。

## 3. 启动

```bash
docker compose up -d --build
```

首次构建会安装 PHP 依赖、编译前端资源，需要几分钟。启动后：

- 前台：`http://服务器IP:8080`（或你映射的 `APP_PORT`，生产建议前面套 Nginx/Caddy + HTTPS）
- 后台：`/admin`，用 `.env` 里的 `ADMIN_EMAIL` / `ADMIN_PASSWORD` 登录
- 首次启动会自动建表（`doctrine:schema:update --force`）

常用命令：

```bash
docker compose logs -f app        # 看日志
docker compose up -d --build     # 改代码/配置后重建
docker compose restart app       # 重启
```

## 4. 接入 Cloudflare Email Worker 收信

1. 把域名添加到 Cloudflare。
2. 打开该域名的 **Email → Email Routing**，点击启用并按提示添加 MX / TXT 记录。
3. 部署 Cloudflare Email Worker（把收到的邮件 POST 到本站）：参考
   <https://github.com/kasteckis/cloudflare-email-worker-html-parser>。
   Worker 里需要把目标 URL 设为 `https://你的域名/api/email`，并给请求加上 HTTP 头
   `Authorization: <CREATE_RECEIVED_EMAIL_API_AUTHORIZATION_KEY 的值>`（与原版收信接口一致）。
4. 在 **Email Routing → Routing rules** 新建规则，把 **Catch-All** 邮件转发给这个 Worker。
5. 打开本站，在后台 **域名管理（Domains）** 里添加你的收信域名并设为启用。

之后给任意 `xxx@你的域名` 发邮件，就能在页面上看到并自动提取验证码。

## 5. 部署后自检清单

- [ ] 打开首页能自动生成地址，点「复制」有效
- [ ] 发一封测试邮件到该地址，5-10 秒内出现在收件箱，验证码高亮/可复制
- [ ] 点「免注册找回」输入该地址 → 能恢复收件箱
- [ ] 点「使用 LINUX DO 登录」→ 授权后回到首页显示「已登录」
- [ ] 登录后生成带自定义前缀的私人邮箱，额度显示 `X/10`
- [ ] 退出登录后访问该私人邮箱的收件箱 API → 返回 403（仅本人可见）
- [ ] 匿名、普通登录用户分别按不同阈值限速 → 超限返回 429；管理员登录后不再受限
- [ ] 删除一个私人邮箱 → 显示「已删除」，额度不返还；点「复活」可恢复
- [ ] 用普通账号访问 `/admin` → 无权限；管理员账号可进入

## 6. 限速说明

- **匿名用户（按客户端 IP）**：
  - `POST /api/email-box`：固定默认每分钟 **5 次**（可用 `.env` 的 `RATE_LIMIT_CREATE_ANON_PER_MINUTE` 调整）
  - `POST /api/email-box/restore`：默认每分钟 **10 次**
- **普通登录用户 `ROLE_USER`（按账号 ID，多设备/换 IP 共享账号额度）**：
  - `POST /api/email-box`：默认每分钟 **8 次**，管理员可在后台 **「用户」→ 编辑某个普通用户 → 每分钟生成邮箱上限** 单独设置（留空/0 用全局默认）；也可在后台 **「限速设置」** 修改所有普通用户的默认值
  - `POST /api/email-box/restore`：默认每分钟 **30 次**，可在后台 **「限速设置」** 修改
- **管理员账号 `ROLE_ADMIN`**（通过 `/login` 用 `ADMIN_EMAIL` / `ADMIN_PASSWORD` 登录）：**不限速**
- 超限返回 HTTP `429`，响应头带 `Retry-After`（秒），JSON：`{"error":"操作过于频繁，请 N 秒后再试。","code":4290}`
- 限速计数器存在 `var/share/rate_limit`，单容器多进程共享；不需要可在 `.env` 设 `RATE_LIMIT_ENABLED=false`

## 7. 功能接口速查

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/email-box` | 生成地址，body 可带 `prefix`、`domain`（登录后） |
| POST | `/api/email-box/restore` | 按 `email` 找回邮箱 |
| POST | `/api/email-box/validate` | 校验 uuid + email |
| GET | `/api/email-box/{uuid}/emails` | 邮件列表（含 `verification_code`） |
| GET | `/api/email-box/{uuid}/email/{emailUuid}` | 邮件详情（含 `verification_code`） |
| DELETE | `/api/email-box/{uuid}` | 删除自己的私人邮箱（软删除，不返还额度） |
| POST | `/api/email-box/{uuid}/revive` | 复活已删除的私人邮箱（恢复原槽位，不额外消耗额度） |
| GET | `/api/account/email-boxes` | 我的私人邮箱列表 + 额度 |
| GET | `/connect/linuxdo` | LINUX DO Connect 登录入口 |
| GET | `/connect/linuxdo/callback` | OAuth 回调 |

## 8. 许可

原项目为 **GNU GPL-3.0**。二次修改与分发需保留 GPL-3.0 许可并向用户提供对应源码。
