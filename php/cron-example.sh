#!/bin/bash

# Komari Agent PHP - Cron 示例脚本
# 
# 使用方法：
# 1. 复制此文件到合适的位置
# 2. 修改下面的配置参数
# 3. 添加到 crontab：
#    crontab -e
#    */5 * * * * /path/to/cron-example.sh

# ====== 配置参数 ======
# Komari 服务器地址
KOMARI_SERVER="https://dash.mercu.pp.ua"

# 认证令牌（请修改为你自己的令牌）
KOMARI_TOKEN="7VB2LPgRbZGlCXTcdYsEWf"

# PHP 可执行文件路径
PHP_BIN="/usr/bin/php"

# 脚本路径（请修改为实际路径）
SCRIPT_PATH="/path/to/komari-agent-php.php"

# 日志文件路径
LOG_FILE="/var/log/komari-agent.log"

# 日志级别 (0=关闭Debug, 1=基本信息, 2=详细信息)
LOG_LEVEL=1

# ====== 执行脚本 ======
$PHP_BIN "$SCRIPT_PATH" \
  --http-server "$KOMARI_SERVER" \
  --token "$KOMARI_TOKEN" \
  --log-level $LOG_LEVEL \
  --log-file "$LOG_FILE" \
  2>&1 | while IFS= read -r line; do
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $line"
  done >> "$LOG_FILE"

# 可选：限制日志文件大小（保留最后 1000 行）
if [ -f "$LOG_FILE" ]; then
  tail -n 1000 "$LOG_FILE" > "$LOG_FILE.tmp" && mv "$LOG_FILE.tmp" "$LOG_FILE"
fi
