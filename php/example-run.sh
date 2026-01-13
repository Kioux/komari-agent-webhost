#!/bin/bash

# Komari Agent PHP 运行示例脚本
# 此脚本提供了多种运行方式的示例

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_SCRIPT="$SCRIPT_DIR/komari-agent-php.php"

# 配置参数
SERVER="https://dash.mercu.pp.ua"
TOKEN="7VB2LPgRbZGlCXTcdYsEWf"
INTERVAL="5"
LOG_LEVEL="1"

echo "==================================="
echo "  Komari Agent PHP 运行示例"
echo "==================================="
echo ""
echo "脚本路径: $PHP_SCRIPT"
echo "服务器: $SERVER"
echo "令牌: ${TOKEN:0:10}..."
echo ""

# 显示菜单
echo "请选择运行方式:"
echo ""
echo "1) 前台运行（测试模式，按 Ctrl+C 停止）"
echo "2) 后台运行（推荐，输出到 komari.log）"
echo "3) 单次运行（测试连接）"
echo "4) 查看运行状态"
echo "5) 停止后台进程"
echo "6) 查看日志"
echo "7) 生成 Cron 任务配置"
echo "8) 退出"
echo ""

read -p "请输入选项 [1-8]: " choice

case $choice in
    1)
        echo ""
        echo "正在前台运行 Komari Agent..."
        echo "按 Ctrl+C 停止"
        echo ""
        php "$PHP_SCRIPT" \
            --http-server "$SERVER" \
            --token "$TOKEN" \
            --interval "$INTERVAL" \
            --log-level "$LOG_LEVEL"
        ;;
    
    2)
        LOG_FILE="$SCRIPT_DIR/komari.log"
        echo ""
        echo "正在后台运行 Komari Agent..."
        echo "日志文件: $LOG_FILE"
        echo ""
        
        nohup php "$PHP_SCRIPT" \
            --http-server "$SERVER" \
            --token "$TOKEN" \
            --interval "$INTERVAL" \
            --log-level "$LOG_LEVEL" \
            > "$LOG_FILE" 2>&1 &
        
        PID=$!
        echo "进程已启动，PID: $PID"
        echo ""
        echo "查看日志: tail -f $LOG_FILE"
        echo "停止进程: kill $PID"
        ;;
    
    3)
        echo ""
        echo "正在执行单次运行测试..."
        echo ""
        php "$PHP_SCRIPT" \
            --http-server "$SERVER" \
            --token "$TOKEN" \
            --log-level 2 \
            --one-shot
        echo ""
        echo "单次运行完成"
        ;;
    
    4)
        echo ""
        echo "正在查找 Komari Agent 进程..."
        echo ""
        ps aux | grep "[k]omari-agent-php.php"
        
        if pgrep -f "komari-agent-php.php" > /dev/null; then
            echo ""
            echo "✅ Komari Agent 正在运行"
        else
            echo ""
            echo "❌ Komari Agent 未运行"
        fi
        ;;
    
    5)
        echo ""
        echo "正在停止 Komari Agent..."
        
        if pgrep -f "komari-agent-php.php" > /dev/null; then
            pkill -f "komari-agent-php.php"
            echo "✅ 进程已停止"
        else
            echo "❌ 没有找到运行中的进程"
        fi
        ;;
    
    6)
        LOG_FILE="$SCRIPT_DIR/komari.log"
        
        if [ -f "$LOG_FILE" ]; then
            echo ""
            echo "显示最近 50 行日志 (按 Ctrl+C 退出):"
            echo "================================"
            tail -f -n 50 "$LOG_FILE"
        else
            echo ""
            echo "❌ 日志文件不存在: $LOG_FILE"
        fi
        ;;
    
    7)
        echo ""
        echo "==================================="
        echo "  Cron 任务配置"
        echo "==================================="
        echo ""
        echo "将以下行添加到 crontab (运行 'crontab -e' 编辑):"
        echo ""
        echo "# Komari Agent - 每分钟执行一次"
        echo "* * * * * /usr/bin/php $PHP_SCRIPT --http-server $SERVER --token $TOKEN --one-shot >> $SCRIPT_DIR/komari.log 2>&1"
        echo ""
        echo "# Komari Agent - 每 5 分钟执行一次"
        echo "*/5 * * * * /usr/bin/php $PHP_SCRIPT --http-server $SERVER --token $TOKEN --one-shot >> $SCRIPT_DIR/komari.log 2>&1"
        echo ""
        echo "提示："
        echo "1. 根据需要选择执行频率（每分钟或每5分钟）"
        echo "2. 确保 PHP 路径正确（运行 'which php' 查看）"
        echo "3. 确保脚本路径正确"
        echo "4. 日志文件目录需要有写入权限"
        echo ""
        
        read -p "是否自动添加到 crontab? (y/n): " add_cron
        
        if [ "$add_cron" = "y" ] || [ "$add_cron" = "Y" ]; then
            # 检查是否已存在
            if crontab -l 2>/dev/null | grep -q "komari-agent-php.php"; then
                echo ""
                echo "⚠️  Cron 任务已存在"
            else
                # 添加新的 cron 任务
                (crontab -l 2>/dev/null; echo "*/5 * * * * /usr/bin/php $PHP_SCRIPT --http-server $SERVER --token $TOKEN --one-shot >> $SCRIPT_DIR/komari.log 2>&1") | crontab -
                echo ""
                echo "✅ Cron 任务已添加（每5分钟执行一次）"
                echo ""
                echo "查看当前 crontab: crontab -l"
                echo "编辑 crontab: crontab -e"
                echo "删除 crontab: crontab -r"
            fi
        fi
        ;;
    
    8)
        echo ""
        echo "退出"
        exit 0
        ;;
    
    *)
        echo ""
        echo "❌ 无效选项"
        exit 1
        ;;
esac

echo ""
