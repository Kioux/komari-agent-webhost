# PHP 版本更新日志

## [1.0.0] - 2024-01-13

### ✨ 新增功能

#### 核心功能
- ✅ 创建了完整的 PHP 版本监控探针 (`php/komari-agent-php.php`)
- ✅ 零依赖设计，纯 PHP 7.0+ 实现
- ✅ 支持持续运行模式和单次运行模式（用于 cron）
- ✅ 完整的系统信息采集功能

#### 系统监控
- ✅ **基础信息采集**（每 5 分钟上报一次）：
  - 操作系统信息（名称、版本、内核）
  - CPU 信息（型号、核心数）
  - 内存总量和交换分区总量
  - 磁盘总容量
  - 公网 IPv4/IPv6 地址
  - 系统架构
  - 虚拟化类型检测（Docker、KVM 等）

- ✅ **实时监控数据**（可配置间隔）：
  - CPU 使用率
  - 内存使用情况（RAM + Swap）
  - 磁盘使用情况（支持物理磁盘去重）
  - 网络实时速率（上传/下载）
  - 网络累计流量
  - TCP/UDP 连接数
  - 系统负载（1/5/15 分钟）
  - 运行进程数
  - 系统运行时间

#### 配置选项
- ✅ 支持命令行参数：
  - `--http-server`: 服务器地址
  - `--token`: 认证令牌
  - `--interval`: 上报间隔
  - `--log-level`: 日志级别（0-2）
  - `--one-shot`: 单次运行模式
  - `--help`: 帮助信息

- ✅ 支持环境变量配置：
  - `KOMARI_HTTP_SERVER`
  - `KOMARI_TOKEN`
  - `KOMARI_INTERVAL`
  - `KOMARI_LOG_LEVEL`
  - `KOMARI_ONE_SHOT`

#### 工具和文档
- ✅ 交互式运行脚本 (`php/example-run.sh`)
  - 8 种运行模式选择
  - 进程管理（启动、停止、查看状态）
  - 日志查看
  - Cron 任务配置生成

- ✅ 完整的文档：
  - `README-PHP.md`: PHP 版本完整使用说明
  - `php/README.md`: PHP 目录概述
  - `php/EXAMPLES.md`: 详细使用示例（10+ 场景）
  - 主 `README.md` 已更新，包含 PHP 版本介绍

- ✅ 使用示例覆盖多种场景：
  - 开发/测试环境
  - 生产环境后台运行
  - Cron 定时任务
  - systemd 服务
  - Docker 容器
  - 进程监控和自动重启
  - 日志轮转
  - 多服务器配置
  - cPanel/Plesk 面板配置

#### 兼容性
- ✅ 跨平台支持（Linux 和 Windows）
- ✅ 优雅降级（函数不可用时自动降级）
- ✅ 虚拟网卡过滤（排除 lo, docker, veth 等）
- ✅ 物理磁盘去重（避免重复计算分区）

#### 安全性
- ✅ 移除远程命令执行功能（适合虚拟主机环境）
- ✅ 移除远程终端功能（虚拟主机限制）
- ✅ 仅提供监控数据采集和上报功能

### 📋 技术实现

#### 架构设计
- 单文件实现（32KB）
- 面向对象设计（`KomariAgentPHP` 类）
- 模块化方法（每个功能独立方法）
- 清晰的配置管理
- 完善的错误处理

#### 数据采集方法
- 优先使用 PHP 内置函数（`php_uname()`, `sys_getloadavg()`, `disk_*_space()`）
- 必要时使用 `shell_exec()` 执行系统命令
- 解析 `/proc/*` 文件（Linux）
- 使用 `wmic` 命令（Windows）
- 网络信息通过多个公共 API 获取

#### HTTP 通信
- 使用 `file_get_contents()` 发送 HTTP 请求
- JSON 数据格式
- 与 Python 版本保持一致的数据结构
- 基础信息和实时数据分离上报

### 🆚 与 Python 版本对比

| 特性 | Python 版本 | PHP 版本 |
|------|------------|---------|
| 依赖项 | ✅ 需要 aiohttp、websockets、psutil | ✅ 零依赖 |
| 系统监控 | ✅ 完整支持 | ✅ 完整支持 |
| WebSocket 实时通信 | ✅ 支持 | ❌ 不支持（HTTP 轮询） |
| 远程命令执行 | ✅ 支持 | ❌ 不支持（安全考虑） |
| 远程终端 | ✅ 支持 | ❌ 不支持（虚拟主机限制） |
| 适用环境 | VPS、独立服务器 | 虚拟主机、共享主机 |
| 运行要求 | Python 3.7+ | PHP 7.0+ |

### 📂 文件结构

```
komari-agent-webhost/
├── php/
│   ├── komari-agent-php.php    # 主监控脚本 (32KB)
│   ├── example-run.sh          # 交互式运行脚本 (5KB)
│   ├── EXAMPLES.md             # 详细使用示例
│   ├── README.md               # PHP 目录说明
│   └── test-syntax.py          # 语法测试脚本
├── README-PHP.md               # PHP 版本完整文档
├── CHANGELOG-PHP.md            # 本文件
├── .gitignore                  # Git 忽略文件
└── README.md                   # 主项目文档（已更新）
```

### 🎯 适用场景

1. **站长公益主机**：通常只支持 PHP，不支持 Python
2. **共享虚拟主机**：资源受限，无法安装依赖
3. **受限环境**：无 root 权限，无法安装系统包
4. **快速部署**：无需安装依赖，上传即用
5. **定时监控**：通过 cron 定期执行

### 🚀 快速开始

```bash
# 1. 下载脚本
wget https://raw.githubusercontent.com/liming2038/komari-agent-webhost/main/php/komari-agent-php.php

# 2. 直接运行（前台）
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token YOUR_TOKEN

# 3. 后台运行
nohup php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token YOUR_TOKEN \
  > komari.log 2>&1 &

# 4. Cron 任务（添加到 crontab）
*/5 * * * * /usr/bin/php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN --one-shot >> /path/to/komari.log 2>&1
```

### 📝 注意事项

1. **PHP 版本**：需要 PHP 7.0 或更高版本
2. **PHP 配置**：
   - `allow_url_fopen` 需要启用（用于网络请求）
   - `shell_exec()` 建议可用（用于采集系统信息）
3. **权限**：脚本需要读取 `/proc/*` 文件的权限（Linux）
4. **网络**：需要能够访问监控服务器

### 🔄 未来计划

- [ ] 支持更多的系统信息采集
- [ ] 优化网络请求性能
- [ ] 添加数据缓存机制
- [ ] 支持更多的 PHP 版本
- [ ] 提供预编译的 phar 包
- [ ] 添加更多的配置选项
- [ ] 支持自定义数据采集插件

### 🙏 致谢

- 原项目：[GenshinMinecraft/komari-monitor-rs](https://github.com/GenshinMinecraft/komari-monitor-rs)
- Python 版本：[liming2038/komari-agent-webhost](https://github.com/liming2038/komari-agent-webhost)
- Komari 文档：[komari-document.pages.dev](https://komari-document.pages.dev/dev/agent.html)

---

**开发者**: liming2038  
**许可证**: 遵循原项目许可证  
**基础原则**: 不是有贡献就可以对普通用户指指点点，普通用户使用开源项目也有平等发声权力，不能打着维护原作者的旗号来贬低他人，远离饭圈文化。在平等、互相尊重基础上的使用本项目。
