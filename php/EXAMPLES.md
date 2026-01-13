# Komari Agent PHP 使用示例

本文档提供了在不同场景下使用 Komari Agent PHP 版本的实际示例。

## 目录

- [基础使用](#基础使用)
- [虚拟主机部署](#虚拟主机部署)
- [定时任务配置](#定时任务配置)
- [高级配置](#高级配置)

## 基础使用

### 示例 1：快速测试

最简单的使用方式，立即上报一次基础信息：

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf
```

**输出示例：**

```
[2024-01-13 15:30:00] [INFO] 启动 Komari 监控客户端 (PHP 版本)
[2024-01-13 15:30:00] [INFO] 开始推送基础信息...
[2024-01-13 15:30:02] [INFO] 基础信息上报数据:
{
  "arch": "x86_64",
  "cpu_cores": 4,
  "cpu_name": "Intel(R) Core(TM) i5-8250U CPU @ 1.60GHz",
  "disk_total": 256060514304,
  "gpu_name": "",
  "ipv4": "203.0.113.42",
  "ipv6": null,
  "mem_total": 8589934592,
  "os": "ubuntu 22.04",
  "kernel_version": "5.15.0-91-generic",
  "swap_total": 2147483648,
  "version": "komari-agent-php-1.0.0",
  "virtualization": "None"
}
[2024-01-13 15:30:03] [INFO] 基础信息推送成功
```

### 示例 2：使用环境变量

创建配置文件 `.env`（注意：不要提交到版本控制）：

```bash
export KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
export KOMARI_TOKEN=7VB2LPgRbZGlCXTcdYsEWf
export KOMARI_LOG_LEVEL=1
export KOMARI_LOG_FILE=/var/log/komari-agent.log
```

使用配置：

```bash
source .env
php komari-agent-php.php
```

### 示例 3：详细日志模式

启用详细日志，便于调试：

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2
```

## 虚拟主机部署

### 示例 4：站长公益主机部署

**场景**：在站长公益主机上部署，主机限制较多但支持 SSH 和 cron。

**步骤：**

1. **上传脚本**

通过 FTP 或 SCP 上传 `komari-agent-php.php` 到你的主机：

```bash
# 使用 SCP
scp komari-agent-php.php user@host.example.com:/home/user/scripts/

# 或通过 FTP 客户端（如 FileZilla）上传
```

2. **SSH 登录**

```bash
ssh user@host.example.com
```

3. **测试运行**

```bash
cd /home/user/scripts/
php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf
```

4. **添加 cron 任务**

```bash
crontab -e
```

添加以下行（每 5 分钟运行一次）：

```cron
*/5 * * * * /usr/bin/php /home/user/scripts/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /home/user/logs/komari.log 2>&1
```

5. **验证 cron 任务**

等待 5 分钟后检查日志：

```bash
tail -f /home/user/logs/komari.log
```

### 示例 5：通过 Web 接口触发（无 cron 支持）

**场景**：虚拟主机不支持 cron，但可以通过 Web 请求执行 PHP。

**步骤：**

1. **创建触发脚本** `trigger.php`

```php
<?php
// 安全设置：设置访问密钥
define('SECRET_KEY', 'change-this-to-your-secret-key');

// 验证密钥
if (!isset($_GET['key']) || $_GET['key'] !== SECRET_KEY) {
    http_response_code(403);
    die('Access Denied');
}

// 记录请求时间
$timestamp = date('Y-m-d H:i:s');
file_put_contents('/tmp/komari-trigger.log', "[$timestamp] Triggered\n", FILE_APPEND);

// 执行监控脚本（后台运行，不阻塞 Web 请求）
$command = '/usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /home/user/komari.log 2>&1 &';
exec($command);

echo "OK - Monitoring task started at $timestamp";
?>
```

2. **上传到网站目录**

```bash
scp trigger.php user@host.example.com:/var/www/html/cron/
```

3. **设置文件权限**

```bash
chmod 644 /var/www/html/cron/trigger.php
```

4. **使用外部监控服务定期访问**

注册一个免费的监控服务（如 [UptimeRobot](https://uptimerobot.com/)、[Pingdom](https://www.pingdom.com/)）：

- 监控类型：HTTP(s)
- URL：`https://yourhost.com/cron/trigger.php?key=change-this-to-your-secret-key`
- 检查间隔：5 分钟

### 示例 6：宝塔面板部署

**场景**：使用宝塔面板管理的虚拟主机。

**步骤：**

1. **上传脚本**

通过宝塔面板文件管理器，将 `komari-agent-php.php` 上传到 `/www/server/scripts/`

2. **添加计划任务**

在宝塔面板中：

- 导航到：计划任务
- 任务类型：Shell 脚本
- 任务名称：Komari 监控
- 执行周期：每 5 分钟
- 脚本内容：

```bash
/usr/bin/php /www/server/scripts/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf >> /www/wwwlogs/komari.log 2>&1
```

3. **保存并启用任务**

## 定时任务配置

### 示例 7：不同频率的 cron 配置

**每分钟运行（最高频率）：**

```cron
* * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token TOKEN >> /var/log/komari.log 2>&1
```

**每 5 分钟运行（推荐）：**

```cron
*/5 * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token TOKEN >> /var/log/komari.log 2>&1
```

**每 10 分钟运行：**

```cron
*/10 * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token TOKEN >> /var/log/komari.log 2>&1
```

**每小时运行：**

```cron
0 * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token TOKEN >> /var/log/komari.log 2>&1
```

**每天凌晨 2 点运行：**

```cron
0 2 * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token TOKEN >> /var/log/komari.log 2>&1
```

### 示例 8：Windows 任务计划

**创建批处理脚本** `komari-monitor.bat`：

```batch
@echo off
REM Komari Agent PHP 监控脚本
REM 每次运行记录日志

set PHP_PATH="C:\Program Files\PHP\php.exe"
set SCRIPT_PATH="C:\Users\YourName\komari-agent-php.php"
set LOG_PATH="C:\Users\YourName\logs\komari.log"
set SERVER=https://dash.mercu.pp.ua
set TOKEN=7VB2LPgRbZGlCXTcdYsEWf

echo [%date% %time%] Starting Komari Agent... >> %LOG_PATH%
%PHP_PATH% %SCRIPT_PATH% --http-server %SERVER% --token %TOKEN% >> %LOG_PATH% 2>&1
echo [%date% %time%] Finished. >> %LOG_PATH%
```

**在任务计划程序中创建任务：**

1. 打开"任务计划程序"（taskschd.msc）
2. 创建基本任务
3. 触发器：每 5 分钟重复
4. 操作：启动程序
5. 程序：`C:\Users\YourName\komari-monitor.bat`

## 高级配置

### 示例 9：使用 systemd timer（Linux）

**场景**：使用 systemd 管理定时任务，比 cron 更现代。

**创建服务文件** `/etc/systemd/system/komari-agent.service`：

```ini
[Unit]
Description=Komari Monitoring Agent (PHP)
After=network.target

[Service]
Type=oneshot
User=www-data
Group=www-data
ExecStart=/usr/bin/php /opt/komari/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf
StandardOutput=append:/var/log/komari-agent.log
StandardError=append:/var/log/komari-agent-error.log

[Install]
WantedBy=multi-user.target
```

**创建定时器文件** `/etc/systemd/system/komari-agent.timer`：

```ini
[Unit]
Description=Komari Monitoring Agent Timer
Requires=komari-agent.service

[Timer]
OnBootSec=1min
OnUnitActiveSec=5min

[Install]
WantedBy=timers.target
```

**启用和启动：**

```bash
sudo systemctl daemon-reload
sudo systemctl enable komari-agent.timer
sudo systemctl start komari-agent.timer

# 查看状态
sudo systemctl status komari-agent.timer
sudo systemctl list-timers komari-agent.timer
```

### 示例 10：Docker 容器中运行

**创建 Dockerfile**：

```dockerfile
FROM php:8.1-cli

# 安装必要的工具
RUN apt-get update && apt-get install -y \
    procps \
    net-tools \
    iproute2 \
    cron \
    && rm -rf /var/lib/apt/lists/*

# 复制脚本
COPY komari-agent-php.php /usr/local/bin/komari-agent
RUN chmod +x /usr/local/bin/komari-agent

# 设置环境变量
ENV KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
ENV KOMARI_TOKEN=7VB2LPgRbZGlCXTcdYsEWf
ENV KOMARI_LOG_LEVEL=1

# 添加 cron 任务
RUN echo "*/5 * * * * /usr/local/bin/php /usr/local/bin/komari-agent >> /var/log/komari.log 2>&1" | crontab -

# 启动 cron
CMD ["cron", "-f"]
```

**构建和运行：**

```bash
docker build -t komari-agent-php .
docker run -d --name komari-monitor komari-agent-php

# 查看日志
docker logs -f komari-monitor
```

### 示例 11：多服务器统一管理

**场景**：管理多台服务器，每台使用不同的令牌。

**创建配置目录结构：**

```
/opt/komari/
├── komari-agent-php.php
├── configs/
│   ├── server1.env
│   ├── server2.env
│   └── server3.env
└── run-all.sh
```

**配置文件示例** `server1.env`：

```bash
KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
KOMARI_TOKEN=token-for-server-1
KOMARI_LOG_FILE=/var/log/komari-server1.log
```

**运行脚本** `run-all.sh`：

```bash
#!/bin/bash

SCRIPT_DIR="/opt/komari"
CONFIG_DIR="$SCRIPT_DIR/configs"

for config in $CONFIG_DIR/*.env; do
    echo "Running with config: $config"
    source "$config"
    php "$SCRIPT_DIR/komari-agent-php.php"
done
```

**添加到 cron：**

```cron
*/5 * * * * /opt/komari/run-all.sh >> /var/log/komari-all.log 2>&1
```

### 示例 12：日志轮转

**场景**：防止日志文件过大。

**创建 logrotate 配置** `/etc/logrotate.d/komari-agent`：

```
/var/log/komari-agent.log {
    daily
    rotate 7
    compress
    delaycompress
    missingok
    notifempty
    create 0644 www-data www-data
}
```

**测试配置：**

```bash
sudo logrotate -d /etc/logrotate.d/komari-agent
```

## 故障排查示例

### 示例 13：调试模式运行

当遇到问题时，启用详细日志：

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2 \
  --log-file /tmp/komari-debug.log

# 查看日志
cat /tmp/komari-debug.log
```

### 示例 14：测试网络连接

**手动测试服务器连接：**

```bash
# 测试基础连接
curl -v https://dash.mercu.pp.ua/api/clients/uploadBasicInfo?token=7VB2LPgRbZGlCXTcdYsEWf

# 测试 POST 请求
curl -X POST https://dash.mercu.pp.ua/api/clients/uploadBasicInfo?token=7VB2LPgRbZGlCXTcdYsEWf \
  -H "Content-Type: application/json" \
  -d '{"version":"test"}'
```

### 示例 15：检查 PHP 环境

**创建测试脚本** `check-env.php`：

```php
<?php
echo "PHP Version: " . PHP_VERSION . "\n";
echo "OS: " . PHP_OS_FAMILY . "\n";
echo "\nFunction Availability:\n";
echo "- shell_exec: " . (function_exists('shell_exec') ? 'YES' : 'NO') . "\n";
echo "- exec: " . (function_exists('exec') ? 'YES' : 'NO') . "\n";
echo "- file_get_contents: " . (function_exists('file_get_contents') ? 'YES' : 'NO') . "\n";
echo "- sys_getloadavg: " . (function_exists('sys_getloadavg') ? 'YES' : 'NO') . "\n";
echo "\nFile Permissions:\n";
echo "- /tmp writable: " . (is_writable('/tmp') ? 'YES' : 'NO') . "\n";
?>
```

运行：

```bash
php check-env.php
```

## 总结

以上示例涵盖了 Komari Agent PHP 版本的各种使用场景。根据你的实际环境选择合适的部署方式：

- **有 SSH 和 cron**：使用示例 4（cron 定时任务）
- **无 cron 支持**：使用示例 5（Web 触发）
- **宝塔面板**：使用示例 6
- **Docker 环境**：使用示例 10
- **Windows 主机**：使用示例 8

如有问题，请参考主 README 文档或提交 Issue。
