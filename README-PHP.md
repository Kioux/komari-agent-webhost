# Komari Agent PHP 版本使用说明

这是 **komari-agent-webhost** 项目的 PHP 版本监控探针，专为不支持 Python 依赖安装的虚拟主机（如站长公益主机）设计。

## ✨ 特性

- 🚀 **零依赖**：纯 PHP 实现，无需安装任何扩展或第三方库
- 📊 **完整监控**：采集 CPU、内存、磁盘、网络等系统信息
- 🔄 **灵活运行**：支持持续运行模式和单次运行模式（cron）
- 🌐 **跨平台**：支持 Linux 和 Windows 系统
- 📝 **详细日志**：可配置的日志级别，方便调试
- ⚡ **轻量高效**：资源占用少，适合虚拟主机环境

## 📋 系统要求

- **PHP 版本**：PHP 7.0 或更高
- **PHP 配置**：
  - `allow_url_fopen` 已启用（用于网络请求）
  - `shell_exec()` 或 `exec()` 可用（用于采集系统信息）
- **网络访问**：PHP 进程能够访问外网

## 📦 安装

### 1. 下载脚本

```bash
# 克隆仓库
git clone https://github.com/liming2038/komari-agent-webhost.git
cd komari-agent-webhost/php

# 或者直接下载 PHP 脚本
wget https://raw.githubusercontent.com/liming2038/komari-agent-webhost/main/php/komari-agent-php.php
```

### 2. 添加执行权限（Linux）

```bash
chmod +x komari-agent-php.php
```

## 🚀 使用方法

### 方式一：持续运行模式

适用于有 SSH 访问权限的环境，脚本会持续运行并定期上报数据。

```bash
# 前台运行
php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf

# 后台运行（推荐）
nohup php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  > komari.log 2>&1 &

# 查看日志
tail -f komari.log
```

### 方式二：Cron 定时任务模式

适用于虚拟主机环境，通过 cron 定时执行。

```bash
# 编辑 crontab
crontab -e

# 添加以下行（每分钟执行一次）
* * * * * /usr/bin/php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /path/to/komari.log 2>&1

# 或者每 5 分钟执行一次
*/5 * * * * /usr/bin/php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /path/to/komari.log 2>&1
```

### 方式三：使用环境变量

```bash
# 设置环境变量
export KOMARI_HTTP_SERVER="https://dash.mercu.pp.ua"
export KOMARI_TOKEN="7VB2LPgRbZGlCXTcdYsEWf"
export KOMARI_INTERVAL="5.0"
export KOMARI_LOG_LEVEL="1"

# 运行脚本
php komari-agent-php.php
```

## ⚙️ 命令行选项

| 参数 | 描述 | 环境变量 | 默认值 |
|------|------|----------|--------|
| `--http-server <url>` | **服务器地址**（必须） | `KOMARI_HTTP_SERVER` | - |
| `--token <token>` | **认证令牌**（必须） | `KOMARI_TOKEN` | - |
| `--interval <sec>` | 实时数据上报间隔（秒） | `KOMARI_INTERVAL` | 5.0 |
| `--log-level <level>` | 日志级别（0-2） | `KOMARI_LOG_LEVEL` | 0 |
| `--one-shot` | 单次运行模式 | `KOMARI_ONE_SHOT=true` | false |
| `--help`, `-h` | 显示帮助信息 | - | - |

### 日志级别说明

- `0`：关闭 Debug 日志，仅显示错误（默认）
- `1`：显示基本信息（启动、上报成功/失败等）
- `2`：显示详细数据传输日志（包括完整的 JSON 数据）

## 📊 监控数据

### 基础信息（每 5 分钟上报一次）

- 操作系统信息（名称、版本、内核版本）
- CPU 信息（型号、核心数）
- 内存总量
- 磁盘总容量
- 公网 IPv4/IPv6 地址
- 虚拟化类型（Docker、KVM 等）
- 系统架构

### 实时监控数据（按配置间隔上报）

- **CPU**：使用率
- **内存**：总量、已用
- **交换分区**：总量、已用
- **磁盘**：总容量、已用
- **网络**：实时上传/下载速率、累计流量
- **连接数**：TCP/UDP 连接数
- **系统负载**：1分钟、5分钟、15分钟平均负载
- **进程数**：当前运行进程数
- **运行时间**：系统启动时长

## 🔧 配置示例

### 示例 1：开发环境（详细日志）

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --interval 1 \
  --log-level 2
```

### 示例 2：生产环境（后台运行）

```bash
nohup php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --interval 5 \
  --log-level 0 \
  > /var/log/komari-agent.log 2>&1 &
```

### 示例 3：Cron 任务（虚拟主机）

```bash
# crontab 条目
*/5 * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/user/logs/komari.log 2>&1
```

## 🆚 与 Python 版本的区别

| 特性 | Python 版本 | PHP 版本 |
|------|------------|---------|
| 依赖项 | 需要 aiohttp、websockets、psutil | 无需任何依赖 |
| WebSocket 实时通信 | ✅ 支持 | ❌ 不支持（HTTP 轮询） |
| 远程命令执行 | ✅ 支持 | ❌ 不支持（安全考虑） |
| 远程终端 | ✅ 支持 | ❌ 不支持（虚拟主机限制） |
| 系统信息采集 | ✅ 完整支持 | ✅ 完整支持 |
| 定期数据上报 | ✅ 支持 | ✅ 支持 |
| 运行环境 | Python 3.7+ | PHP 7.0+ |
| 适用场景 | VPS、独立服务器 | 虚拟主机、共享主机 |

**说明**：PHP 版本专注于监控数据采集和上报，不实现远程控制功能，更适合受限的虚拟主机环境。

## 🐛 故障排查

### 1. 无法执行 shell 命令

**问题**：显示 "shell_exec() 函数不可用"

**解决**：
- 检查 PHP 配置：`php -i | grep disable_functions`
- 如果 `shell_exec` 被禁用，联系主机商解除限制
- 部分系统信息可能无法采集

### 2. 网络请求失败

**问题**：上报数据失败

**解决**：
- 检查 `allow_url_fopen` 是否启用：`php -i | grep allow_url_fopen`
- 检查服务器 URL 是否正确
- 检查令牌是否有效
- 测试网络连接：`curl https://dash.mercu.pp.ua`

### 3. 权限问题

**问题**：无法读取系统文件（如 /proc/meminfo）

**解决**：
- 确保 PHP 进程有足够的权限
- 某些虚拟主机可能限制文件访问
- 脚本会自动降级到可用的方法

### 4. Cron 任务不执行

**问题**：定时任务没有运行

**解决**：
- 检查 crontab 语法：`crontab -l`
- 使用完整路径：`/usr/bin/php` 和脚本路径
- 检查日志文件权限
- 测试手动执行：`php /path/to/komari-agent-php.php --one-shot`

## 📝 日志示例

### 正常运行日志

```
正在检查运行环境...
✅ PHP 版本: 7.4.3
✅ 函数 shell_exec 可用
✅ 函数 exec 可用
✅ 函数 file_get_contents 可用
✅ 函数 json_encode 可用
✅ 网络访问 (allow_url_fopen) 已启用
✅ 环境检查通过

[2024-01-13 10:00:00] [INFO] Komari Agent PHP komari-agent-php-1.0.0 启动
[2024-01-13 10:00:00] [INFO] 服务器: https://dash.mercu.pp.ua
[2024-01-13 10:00:00] [INFO] 上报间隔: 5 秒
[2024-01-13 10:00:05] [INFO] 上报基础信息到: https://dash.mercu.pp.ua/api/clients/uploadBasicInfo?token=***
[2024-01-13 10:00:06] [INFO] 基础信息上报成功
```

## 🔐 安全建议

1. **保护令牌**：不要在公开的代码或日志中暴露认证令牌
2. **日志文件**：定期清理日志文件，避免占用过多磁盘空间
3. **权限控制**：限制脚本文件的访问权限（chmod 700）
4. **虚拟主机环境**：PHP 版本已移除远程命令执行功能，更加安全

## 💡 使用技巧

### 1. 后台进程管理

```bash
# 查看运行中的进程
ps aux | grep komari-agent-php

# 停止进程
pkill -f komari-agent-php

# 或者使用 PID
kill <PID>
```

### 2. 日志轮转

```bash
# 使用 logrotate 管理日志
# 创建 /etc/logrotate.d/komari-agent
/var/log/komari-agent.log {
    daily
    rotate 7
    compress
    missingok
    notifempty
}
```

### 3. 监控脚本运行状态

```bash
# 创建监控脚本
#!/bin/bash
if ! pgrep -f "komari-agent-php.php" > /dev/null; then
    echo "Komari Agent 未运行，正在重启..."
    nohup php /path/to/komari-agent-php.php \
      --http-server https://dash.mercu.pp.ua \
      --token 7VB2LPgRbZGlCXTcdYsEWf \
      > /var/log/komari-agent.log 2>&1 &
fi

# 添加到 crontab（每5分钟检查一次）
*/5 * * * * /path/to/check-komari.sh
```

## 🌟 常见应用场景

### 场景 1：站长公益主机

站长公益主机通常只支持 PHP，不支持 Python 或其他语言。

```bash
# 通过 cPanel 或 Plesk 添加 Cron 任务
*/5 * * * * /usr/bin/php /home/username/public_html/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN --one-shot >> /home/username/logs/komari.log 2>&1
```

### 场景 2：共享虚拟主机

共享主机通常限制后台进程，使用 cron 模式更合适。

```bash
# 每分钟执行一次
* * * * * /usr/local/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN --one-shot
```

### 场景 3：VPS 服务器

如果有完整的 SSH 访问权限，可以使用持续运行模式。

```bash
# 使用 systemd 管理服务
# 创建 /etc/systemd/system/komari-agent.service
[Unit]
Description=Komari Agent PHP
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/opt/komari
ExecStart=/usr/bin/php /opt/komari/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN
Restart=always

[Install]
WantedBy=multi-user.target

# 启动服务
systemctl enable komari-agent
systemctl start komari-agent
systemctl status komari-agent
```

## 📞 支持与反馈

- **GitHub 仓库**：https://github.com/liming2038/komari-agent-webhost
- **问题反馈**：https://github.com/liming2038/komari-agent-webhost/issues
- **文档**：https://komari-document.pages.dev/dev/agent.html

## 📄 许可证

本项目基于原 komari-monitor 项目开发，遵循相同的开源协议。

## 🙏 致谢

- 原项目：[GenshinMinecraft/komari-monitor-rs](https://github.com/GenshinMinecraft/komari-monitor-rs)
- 文档：[Komari Documentation](https://komari-document.pages.dev/dev/agent.html)

---

**基础原则**：不是有贡献就可以对普通用户指指点点，普通用户使用开源项目也有平等发声权力，不能打着维护原作者的旗号来贬低他人，远离饭圈文化。在平等、互相尊重基础上的使用本项目。
