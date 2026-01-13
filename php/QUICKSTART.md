# 快速入门指南 - Komari Agent PHP

> 5 分钟内开始使用 Komari Agent PHP 监控探针

## 🎯 前提条件

- ✅ PHP 7.0 或更高版本
- ✅ 网络访问（能够连接到监控服务器）
- ✅ 基本的命令行操作知识

## 📝 步骤 1：获取脚本

### 方式 A：从 GitHub 下载

```bash
# 克隆整个仓库
git clone https://github.com/liming2038/komari-agent-webhost.git
cd komari-agent-webhost/php

# 或者只下载 PHP 脚本
wget https://raw.githubusercontent.com/liming2038/komari-agent-webhost/main/php/komari-agent-php.php
```

### 方式 B：通过浏览器下载

1. 访问：https://github.com/liming2038/komari-agent-webhost
2. 进入 `php` 目录
3. 点击 `komari-agent-php.php`
4. 点击 "Raw" 按钮
5. 右键保存文件

## 📝 步骤 2：验证 PHP 环境

```bash
# 检查 PHP 版本
php -v

# 应该看到类似输出：
# PHP 7.4.3 (cli) ...

# 检查必要的 PHP 配置
php -i | grep allow_url_fopen
# 应该显示: allow_url_fopen => On => On

# 检查 shell_exec 是否可用
php -r "echo shell_exec('echo test');"
# 应该输出: test
```

## 📝 步骤 3：配置参数

你需要准备以下信息：

1. **服务器地址**：https://dash.mercu.pp.ua
2. **认证令牌**：7VB2LPgRbZGlCXTcdYsEWf（示例，请使用你自己的令牌）

## 📝 步骤 4：测试运行

```bash
# 单次运行测试（推荐首次使用）
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --log-level 2 \
  --one-shot

# 如果看到类似输出，说明运行成功：
# 正在检查运行环境...
# ✅ PHP 版本: 7.4.3
# ✅ 函数 shell_exec 可用
# ...
# [2024-01-13 10:00:00] [INFO] 上报基础信息到: https://...
# [2024-01-13 10:00:01] [INFO] 基础信息上报成功
```

## 📝 步骤 5：选择运行模式

### 模式 A：持续运行（推荐用于 VPS）

```bash
# 后台运行
nohup php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf \
  --interval 5 \
  > komari.log 2>&1 &

# 查看日志
tail -f komari.log

# 停止运行
pkill -f komari-agent-php.php
```

### 模式 B：Cron 定时任务（推荐用于虚拟主机）

```bash
# 1. 编辑 crontab
crontab -e

# 2. 添加以下行（每 5 分钟执行一次）
*/5 * * * * /usr/bin/php /home/user/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token 7VB2LPgRbZGlCXTcdYsEWf --one-shot >> /home/user/komari.log 2>&1

# 3. 保存并退出

# 4. 查看 cron 任务
crontab -l

# 5. 查看日志
tail -f /home/user/komari.log
```

### 模式 C：使用交互式脚本（最简单）

```bash
# 1. 添加执行权限
chmod +x example-run.sh

# 2. 运行脚本
./example-run.sh

# 3. 根据菜单选择运行方式
```

## ✅ 验证运行状态

### 方法 1：查看进程

```bash
# 查看是否在运行
ps aux | grep komari-agent-php

# 应该看到类似输出：
# user  12345  0.1  0.5  123456  12345 ?  S  10:00  0:00 php komari-agent-php.php ...
```

### 方法 2：查看日志

```bash
# 查看日志文件
tail -20 komari.log

# 成功的日志应该包含：
# [INFO] 基础信息上报成功
# [INFO] 实时数据上报成功
```

### 方法 3：查看监控面板

1. 登录 Komari 监控面板：https://dash.mercu.pp.ua
2. 检查是否显示服务器数据
3. 查看 CPU、内存、网络等监控图表

## 🔧 常见问题

### 问题 1：PHP 命令找不到

```bash
# 查找 PHP 路径
which php
# 或
whereis php

# 如果没有 php，尝试：
which php7
which php8
```

### 问题 2：网络连接失败

```bash
# 测试网络连接
curl -I https://dash.mercu.pp.ua

# 测试 PHP 网络功能
php -r "var_dump(file_get_contents('https://dash.mercu.pp.ua'));"
```

### 问题 3：权限不足

```bash
# 给脚本添加执行权限
chmod +x komari-agent-php.php

# 确保日志目录可写
mkdir -p logs
chmod 755 logs
```

### 问题 4：shell_exec 被禁用

```bash
# 检查禁用函数列表
php -i | grep disable_functions

# 如果 shell_exec 被禁用，联系主机商解除限制
# 或者使用其他采集方法（脚本会自动降级）
```

## 📊 下一步

- 📖 阅读完整文档：[README-PHP.md](../README-PHP.md)
- 📚 查看更多示例：[EXAMPLES.md](EXAMPLES.md)
- 🔧 调整配置参数以满足需求
- 📈 在监控面板查看数据
- 🌟 给项目点个 Star：https://github.com/liming2038/komari-agent-webhost

## 💡 提示

1. **首次运行**：建议使用 `--log-level 2` 查看详细信息
2. **生产环境**：使用 `--log-level 0` 减少日志输出
3. **虚拟主机**：优先使用 cron 定时任务模式
4. **VPS 服务器**：可以使用持续运行模式或 systemd 服务
5. **调试问题**：使用 `--one-shot` 单次运行查看错误信息

## 🆘 需要帮助？

- 📖 查看详细文档：[README-PHP.md](../README-PHP.md)
- 💬 提交 Issue：https://github.com/liming2038/komari-agent-webhost/issues
- 📚 查看项目文档：https://komari-document.pages.dev/dev/agent.html

---

**恭喜！** 🎉 你已经成功运行了 Komari Agent PHP 监控探针。
