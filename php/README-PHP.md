# Komari Agent PHP 版本

PHP 版本的 Komari 监控探针，适用于限制执行二进制探针的虚拟主机环境（如站长公益主机）。

## 特性

- ✅ **无需外部依赖**：纯 PHP 实现，不需要安装任何扩展或第三方库
- ✅ **兼容性强**：支持 PHP 7.0+ 版本
- ✅ **全面监控**：采集 CPU、内存、磁盘、网络等系统信息
- ✅ **虚拟主机友好**：适配常见的虚拟主机限制环境
- ✅ **易于部署**：支持命令行参数和环境变量配置

## 系统要求

- PHP 7.0 或更高版本
- 命令行访问权限（CLI 模式）
- 允许使用 `shell_exec()` 或 `exec()` 函数（用于获取系统信息）
- 允许使用 `file_get_contents()` 函数（用于发送 HTTP 请求）
- 网络访问权限（能够连接到 Komari 服务器）

## 采集的信息

### 基础信息（每次运行上报一次）

- 操作系统名称和版本
- 系统架构
- 内核版本
- CPU 型号和核心数
- 内存总容量
- 交换空间总容量
- 磁盘总容量
- 公网 IPv4/IPv6 地址
- 虚拟化类型

### 实时信息（可选，配合 cron 定期采集）

- CPU 使用率
- 内存使用情况
- 交换空间使用情况
- 磁盘使用情况
- 网络流量统计（上传/下载速度及总量）
- 系统负载（1分钟、5分钟、15分钟）
- TCP/UDP 连接数
- 进程数量
- 系统运行时间

## 安装

### 1. 下载脚本

```bash
# 使用 wget
wget https://raw.githubusercontent.com/YOUR_REPO/komari-agent-webhost/main/php/komari-agent-php.php

# 或使用 curl
curl -O https://raw.githubusercontent.com/YOUR_REPO/komari-agent-webhost/main/php/komari-agent-php.php

# 或直接从项目仓库复制文件
cp /path/to/komari-agent-webhost/php/komari-agent-php.php /your/target/path/
```

### 2. 添加执行权限

```bash
chmod +x komari-agent-php.php
```

## 使用方法

### 基本用法

```bash
php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN
```

### 使用环境变量

```bash
export KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
export KOMARI_TOKEN=7VB2LPgRbZGlCXTcdYsEWf
php komari-agent-php.php
```

### 输出到日志文件

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-file /var/log/komari-agent.log
```

### 启用详细日志

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2
```

## 定期运行（推荐）

由于 PHP 版本不支持 WebSocket 长连接，建议使用 cron 定期运行脚本来实现持续监控。

### 使用 cron（Linux/Unix）

编辑 crontab：

```bash
crontab -e
```

添加以下任务（每分钟运行一次）：

```cron
* * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /var/log/komari-agent.log 2>&1
```

或每 5 分钟运行一次：

```cron
*/5 * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /var/log/komari-agent.log 2>&1
```

### 使用任务计划（Windows）

创建批处理文件 `komari-monitor.bat`：

```batch
@echo off
php "C:\path\to\komari-agent-php.php" --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> "C:\logs\komari-agent.log" 2>&1
```

然后在 Windows 任务计划程序中创建定时任务，定期执行此批处理文件。

## 命令行选项

| 选项 | 描述 |
|------|------|
| `--http-server <url>` | **服务器地址**（必须）。也可通过环境变量 `KOMARI_HTTP_SERVER` 设置 |
| `--token <token>` | **认证令牌**（必须）。也可通过环境变量 `KOMARI_TOKEN` 设置 |
| `--log-level <level>` | 日志级别：<br>0 = 关闭 Debug 日志<br>1 = 基本信息（默认）<br>2 = 详细信息 |
| `--log-file <file>` | 日志文件路径（可选）。未指定时输出到标准输出 |
| `--enable-realtime` | 启用实时信息推送（默认：关闭）<br>注意：PHP 版本不支持 WebSocket，实时推送需要配合 cron |
| `--help, -h` | 显示帮助信息 |

## 环境变量配置

| 环境变量 | 说明 | 默认值 |
|----------|------|--------|
| `KOMARI_HTTP_SERVER` | 服务器地址（与 `--http-server` 参数对应） | 空 |
| `KOMARI_TOKEN` | 认证令牌（与 `--token` 参数对应） | 空 |
| `KOMARI_LOG_LEVEL` | 日志级别（与 `--log-level` 参数对应） | `1` |
| `KOMARI_LOG_FILE` | 日志文件路径（与 `--log-file` 参数对应） | 空 |

## 虚拟主机部署示例

### 示例 1：基础部署

假设你的虚拟主机支持 SSH 访问和 cron：

1. 上传脚本到你的主机：

```bash
scp komari-agent-php.php user@yourhost.com:/home/user/
```

2. SSH 登录到主机：

```bash
ssh user@yourhost.com
```

3. 添加 cron 任务：

```bash
crontab -e
```

添加：

```cron
*/5 * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /home/user/komari.log 2>&1
```

### 示例 2：通过 Web 接口触发

如果虚拟主机不支持 cron，可以创建一个 PHP 文件通过 Web 请求触发：

创建 `trigger.php`：

```php
<?php
// 设置访问密钥（请修改为你自己的密钥）
define('SECRET_KEY', 'your-secret-key-here');

// 验证密钥
if (!isset($_GET['key']) || $_GET['key'] !== SECRET_KEY) {
    http_response_code(403);
    die('Forbidden');
}

// 执行监控脚本
$output = shell_exec('php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf 2>&1');

echo "<pre>$output</pre>";
?>
```

然后使用外部监控服务（如 UptimeRobot、Pingdom）定期访问：

```
https://yourhost.com/trigger.php?key=your-secret-key-here
```

### 示例 3：站长公益主机

站长公益主机通常限制较多，但仍可通过以下方式运行：

1. 通过 FTP 上传脚本到主机
2. 在主机控制面板中设置计划任务（如果支持）
3. 或使用 Web cron 服务定期访问触发脚本

## 故障排查

### 问题 1：shell_exec 或 exec 被禁用

如果看到警告：

```
警告：shell_exec() 和 exec() 函数均被禁用，某些系统信息可能无法获取
```

这意味着虚拟主机禁用了这些函数。脚本仍会尝试使用 PHP 内置函数获取基本信息，但某些详细的系统信息可能无法获取。

### 问题 2：file_get_contents 被禁用

如果看到错误：

```
错误：file_get_contents() 函数被禁用，无法发送 HTTP 请求
```

需要联系主机提供商启用此函数，或考虑使用其他主机。

### 问题 3：无法连接到服务器

检查：

1. 服务器地址是否正确（应包含 http:// 或 https://）
2. 认证令牌是否正确
3. 虚拟主机是否允许访问外部网络
4. 防火墙是否阻止了连接

### 问题 4：权限不足

如果遇到文件写入权限问题，确保：

1. 日志文件路径有写入权限
2. `/tmp` 目录有写入权限（用于保存状态文件）

## 与 Python 版本的区别

| 特性 | Python 版本 | PHP 版本 |
|------|------------|---------|
| WebSocket 实时上报 | ✅ 支持 | ❌ 不支持 |
| 远程命令执行 | ✅ 支持 | ❌ 不支持 |
| 远程终端 | ✅ 支持 | ❌ 不支持 |
| 基础信息上报 | ✅ 支持 | ✅ 支持 |
| 定期上报（cron） | ⚠️ 可选 | ✅ 推荐 |
| 外部依赖 | ⚠️ 需要安装库 | ✅ 无需依赖 |
| 虚拟主机兼容性 | ⚠️ 受限 | ✅ 良好 |

PHP 版本专为虚拟主机环境设计，功能相对简化，但更易部署。如果你的环境支持 Python 并且需要完整功能（如 WebSocket、远程控制），建议使用 Python 版本。

## 安全建议

1. **保护令牌安全**：不要在公开场合暴露你的认证令牌
2. **限制文件权限**：设置适当的文件权限，防止未授权访问

```bash
chmod 600 komari-agent-php.php
```

3. **使用 HTTPS**：确保使用 HTTPS 连接到服务器，保护数据传输安全
4. **定期更新**：关注项目更新，及时升级到最新版本

## 常见问题

**Q: PHP 版本支持 WebSocket 吗？**

A: 不支持。PHP 版本主要通过 HTTP 定期上报数据，配合 cron 实现监控。WebSocket 长连接需要使用 Python 版本。

**Q: 可以同时运行 Python 和 PHP 版本吗？**

A: 不建议。两个版本会使用相同的令牌向同一服务器上报数据，可能导致数据冲突。选择其中一个版本即可。

**Q: 网络统计数据不准确怎么办？**

A: PHP 版本的网络统计依赖于读取 `/proc/net/dev`，需要持续运行才能准确计算速率。建议通过 cron 每分钟运行一次以获得较准确的数据。

**Q: 可以在 Windows 主机上运行吗？**

A: 可以，但部分系统信息可能无法获取。PHP 版本在 Linux/Unix 环境下表现最佳。

## 贡献

欢迎提交 Issue 和 Pull Request！

## 许可证

与主项目保持一致。

## 致谢

- 感谢 [komari-monitor-rs](https://github.com/GenshinMinecraft/komari-monitor-rs) 项目
- 参考 [Komari 文档](https://komari-document.pages.dev/dev/agent.html)
