# Komari Agent PHP 使用示例

本文档提供了各种场景下的详细使用示例。

## 🚀 快速开始

### 1. 基本测试

```bash
# 检查 PHP 版本
php -v

# 查看帮助信息
php komari-agent-php.php --help

# 单次运行测试（验证连接）
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2 \
  --one-shot
```

### 2. 使用示例脚本

```bash
# 给脚本添加执行权限
chmod +x example-run.sh

# 运行示例脚本（交互式菜单）
./example-run.sh
```

## 📋 详细示例

### 示例 1：开发/测试环境

**场景**：开发环境，需要详细的调试信息

```bash
# 前台运行，显示详细日志
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --interval 1 \
  --log-level 2
```

**说明**：
- `--interval 1`: 每秒上报一次（仅用于测试）
- `--log-level 2`: 显示所有调试信息
- 按 `Ctrl+C` 停止

### 示例 2：生产环境（后台运行）

**场景**：VPS/独立服务器，需要持续监控

```bash
# 后台运行，输出到日志文件
nohup php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --interval 5 \
  --log-level 1 \
  > /var/log/komari-agent.log 2>&1 &

# 保存 PID
echo $! > /var/run/komari-agent.pid

# 查看实时日志
tail -f /var/log/komari-agent.log

# 停止进程
kill $(cat /var/run/komari-agent.pid)
```

### 示例 3：使用环境变量

**场景**：配置信息敏感，不想在命令行暴露

```bash
# 设置环境变量
export KOMARI_HTTP_SERVER="https://dash.mercu.pp.ua"
export KOMARI_TOKEN="7VB2LPgRbZGlCXTcdYsEWf"
export KOMARI_INTERVAL="5"
export KOMARI_LOG_LEVEL="1"

# 运行（无需命令行参数）
php komari-agent-php.php
```

**或者创建 .env 文件**：

```bash
# 创建 komari.env
cat > komari.env << 'EOF'
export KOMARI_HTTP_SERVER="https://dash.mercu.pp.ua"
export KOMARI_TOKEN="7VB2LPgRbZGlCXTcdYsEWf"
export KOMARI_INTERVAL="5"
export KOMARI_LOG_LEVEL="1"
EOF

# 加载环境变量并运行
source komari.env && php komari-agent-php.php
```

### 示例 4：Cron 定时任务

**场景**：虚拟主机环境，通过 cron 定期执行

#### 方式 A：每分钟执行一次

```bash
# 编辑 crontab
crontab -e

# 添加以下行
* * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/user/logs/komari.log 2>&1
```

#### 方式 B：每 5 分钟执行一次

```bash
*/5 * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/user/logs/komari.log 2>&1
```

#### 方式 C：每小时执行一次

```bash
0 * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/user/logs/komari.log 2>&1
```

#### 查找 PHP 路径

```bash
# 查找 PHP 可执行文件的完整路径
which php

# 可能的输出：
# /usr/bin/php
# /usr/local/bin/php
# /opt/php/bin/php
```

### 示例 5：使用 systemd 服务（Linux）

**场景**：VPS 服务器，希望开机自启动

#### 步骤 1：创建服务文件

```bash
sudo nano /etc/systemd/system/komari-agent.service
```

#### 步骤 2：添加以下内容

```ini
[Unit]
Description=Komari Agent PHP Monitoring Service
After=network.target
Documentation=https://github.com/liming2038/komari-agent-webhost

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/opt/komari
ExecStart=/usr/bin/php /opt/komari/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --interval 5 --log-level 1
Restart=always
RestartSec=10
StandardOutput=append:/var/log/komari-agent.log
StandardError=append:/var/log/komari-agent.log

# 安全限制
PrivateTmp=true
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
```

#### 步骤 3：启动服务

```bash
# 重新加载 systemd 配置
sudo systemctl daemon-reload

# 启用服务（开机自启动）
sudo systemctl enable komari-agent

# 启动服务
sudo systemctl start komari-agent

# 查看状态
sudo systemctl status komari-agent

# 查看日志
sudo journalctl -u komari-agent -f

# 停止服务
sudo systemctl stop komari-agent

# 重启服务
sudo systemctl restart komari-agent
```

### 示例 6：Docker 容器

**场景**：在 Docker 容器中运行

#### 创建 Dockerfile

```dockerfile
FROM php:7.4-cli

# 安装必要的系统工具
RUN apt-get update && apt-get install -y \
    procps \
    net-tools \
    iproute2 \
    && rm -rf /var/lib/apt/lists/*

# 复制脚本
COPY komari-agent-php.php /app/komari-agent-php.php

WORKDIR /app

# 设置环境变量
ENV KOMARI_HTTP_SERVER=""
ENV KOMARI_TOKEN=""
ENV KOMARI_INTERVAL="5"
ENV KOMARI_LOG_LEVEL="1"

# 运行脚本
CMD ["php", "komari-agent-php.php"]
```

#### 构建和运行

```bash
# 构建镜像
docker build -t komari-agent-php .

# 运行容器
docker run -d \
  --name komari-agent \
  -e KOMARI_HTTP_SERVER="https://dash.mercu.pp.ua" \
  -e KOMARI_TOKEN="7VB2LPgRbZGlCXTcdYsEWf" \
  -e KOMARI_INTERVAL="5" \
  -e KOMARI_LOG_LEVEL="1" \
  komari-agent-php

# 查看日志
docker logs -f komari-agent

# 停止容器
docker stop komari-agent

# 删除容器
docker rm komari-agent
```

### 示例 7：进程监控和自动重启

**场景**：确保脚本持续运行，崩溃后自动重启

#### 创建监控脚本

```bash
cat > /usr/local/bin/check-komari.sh << 'EOF'
#!/bin/bash

# 检查 Komari Agent 是否运行
if ! pgrep -f "komari-agent-php.php" > /dev/null; then
    echo "[$(date)] Komari Agent 未运行，正在重启..." >> /var/log/komari-monitor.log
    
    # 启动脚本
    nohup php /opt/komari/komari-agent-php.php \
        --http-server https://dash.mercu.pp.ua \
        --token 7VB2LPgRbZGlCXTcdYsEWf \
        --interval 5 \
        --log-level 1 \
        > /var/log/komari-agent.log 2>&1 &
    
    echo "[$(date)] Komari Agent 已重启，PID: $!" >> /var/log/komari-monitor.log
else
    echo "[$(date)] Komari Agent 正在运行" >> /var/log/komari-monitor.log
fi
EOF

# 添加执行权限
chmod +x /usr/local/bin/check-komari.sh
```

#### 添加到 crontab（每 5 分钟检查一次）

```bash
crontab -e

# 添加以下行
*/5 * * * * /usr/local/bin/check-komari.sh
```

### 示例 8：日志轮转

**场景**：防止日志文件占用过多磁盘空间

#### 创建 logrotate 配置

```bash
sudo nano /etc/logrotate.d/komari-agent
```

#### 添加以下内容

```
/var/log/komari-agent.log {
    daily
    rotate 7
    compress
    delaycompress
    missingok
    notifempty
    create 0644 www-data www-data
    postrotate
        # 可选：重启服务
        # systemctl reload komari-agent
    endscript
}
```

#### 测试配置

```bash
# 测试 logrotate 配置
sudo logrotate -d /etc/logrotate.d/komari-agent

# 强制执行轮转
sudo logrotate -f /etc/logrotate.d/komari-agent
```

### 示例 9：多服务器配置

**场景**：管理多个服务器，每个服务器使用不同的令牌

#### 创建配置目录结构

```bash
mkdir -p /opt/komari/configs
```

#### 为每个服务器创建配置文件

```bash
# 服务器 1
cat > /opt/komari/configs/server1.env << EOF
KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
KOMARI_TOKEN=token_for_server1
KOMARI_INTERVAL=5
KOMARI_LOG_LEVEL=1
EOF

# 服务器 2
cat > /opt/komari/configs/server2.env << EOF
KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
KOMARI_TOKEN=token_for_server2
KOMARI_INTERVAL=5
KOMARI_LOG_LEVEL=1
EOF
```

#### 创建启动脚本

```bash
cat > /opt/komari/start-all.sh << 'EOF'
#!/bin/bash

for config in /opt/komari/configs/*.env; do
    server_name=$(basename "$config" .env)
    echo "Starting Komari Agent for $server_name..."
    
    # 加载配置并启动
    (
        source "$config"
        nohup php /opt/komari/komari-agent-php.php \
            > "/var/log/komari-$server_name.log" 2>&1 &
        echo $! > "/var/run/komari-$server_name.pid"
    )
done

echo "All Komari Agents started"
EOF

chmod +x /opt/komari/start-all.sh
```

### 示例 10：虚拟主机面板（cPanel/Plesk）

**场景**：通过 cPanel 或 Plesk 面板配置

#### cPanel 配置

1. 登录 cPanel
2. 找到 "Cron Jobs"（计划任务）
3. 在 "Command" 输入框中输入：
   ```
   /usr/bin/php /home/username/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/username/logs/komari.log 2>&1
   ```
4. 设置执行频率（例如：每 5 分钟）
5. 点击 "Add New Cron Job"

#### Plesk 配置

1. 登录 Plesk
2. 进入 "Scheduled Tasks"（计划任务）
3. 点击 "Add Task"
4. 选择 "Run a PHP script"
5. 输入脚本路径和参数：
   ```
   /home/username/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot
   ```
6. 设置执行频率
7. 点击 "OK"

## 🔧 故障排查

### 1. 检查脚本语法

```bash
# 检查 PHP 语法错误
php -l komari-agent-php.php
```

### 2. 测试网络连接

```bash
# 测试服务器连接
curl -I https://dash.mercu.pp.ua

# 测试 PHP 网络功能
php -r "var_dump(file_get_contents('https://dash.mercu.pp.ua'));"
```

### 3. 查看详细错误信息

```bash
# 以最高日志级别运行
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2 \
  --one-shot
```

### 4. 检查进程

```bash
# 查找运行中的进程
ps aux | grep komari-agent-php

# 查看进程详细信息
ps -fp $(pgrep -f komari-agent-php)
```

### 5. 检查日志文件

```bash
# 查看最近的日志
tail -n 100 /var/log/komari-agent.log

# 实时查看日志
tail -f /var/log/komari-agent.log

# 搜索错误
grep -i error /var/log/komari-agent.log
```

## 📊 性能优化

### 1. 调整上报间隔

```bash
# 降低上报频率（节省资源）
--interval 10  # 每 10 秒一次

# 提高上报频率（更实时）
--interval 1   # 每秒一次（不推荐生产环境）
```

### 2. 减少日志输出

```bash
# 生产环境使用最低日志级别
--log-level 0
```

### 3. 使用 Cron 模式（虚拟主机）

```bash
# 单次运行模式，资源占用更少
--one-shot
```

## 🔐 安全建议

### 1. 保护配置文件

```bash
# 限制配置文件权限
chmod 600 komari.env

# 限制脚本权限
chmod 700 komari-agent-php.php
```

### 2. 使用专用用户

```bash
# 创建专用用户
sudo useradd -r -s /bin/false komari

# 以专用用户运行
sudo -u komari php komari-agent-php.php ...
```

### 3. 不要在日志中暴露令牌

```bash
# 日志文件权限
chmod 600 /var/log/komari-agent.log
```

---

更多信息请参考 [README-PHP.md](../README-PHP.md)
