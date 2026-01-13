# PHP 版本项目结构

本文档描述了 Komari Agent PHP 版本的项目结构和文件说明。

## 📁 目录结构

```
komari-agent-webhost/
├── php/                              # PHP 版本目录
│   ├── komari-agent-php.php          # 主监控脚本 (33KB)
│   ├── example-run.sh                # 交互式运行脚本 (5.2KB)
│   ├── EXAMPLES.md                   # 详细使用示例 (11KB)
│   ├── QUICKSTART.md                 # 快速入门指南 (5KB)
│   ├── README.md                     # PHP 目录说明 (843B)
│   ├── PROJECT-STRUCTURE.md          # 本文件
│   └── test-syntax.py                # 语法测试工具 (2.9KB)
├── py/                               # Python 版本目录
│   └── komari-agent-python.py        # Python 监控脚本
├── README.md                         # 主项目文档 (已更新)
├── README-PHP.md                     # PHP 版本完整文档 (11KB)
├── CHANGELOG-PHP.md                  # PHP 版本更新日志 (6.4KB)
├── .gitignore                        # Git 忽略配置
└── LICENSE                           # 许可证文件
```

## 📄 文件说明

### 核心文件

#### `komari-agent-php.php`
- **大小**: 33KB
- **语言**: PHP 7.0+
- **依赖**: 无
- **功能**: 主监控脚本，包含完整的系统监控功能
- **类结构**:
  ```
  class KomariAgentPHP
    - 配置管理
    - 系统信息采集（CPU、内存、磁盘、网络等）
    - HTTP 通信
    - 日志记录
    - 主运行循环
  ```
- **运行模式**:
  - 持续运行模式（无限循环）
  - 单次运行模式（--one-shot）

### 工具脚本

#### `example-run.sh`
- **大小**: 5.2KB
- **语言**: Bash
- **功能**: 交互式菜单脚本
- **提供功能**:
  1. 前台运行
  2. 后台运行
  3. 单次运行测试
  4. 查看运行状态
  5. 停止后台进程
  6. 查看日志
  7. 生成 Cron 配置
  8. 退出

#### `test-syntax.py`
- **大小**: 2.9KB
- **语言**: Python 3
- **功能**: PHP 语法验证工具
- **用法**: `python3 test-syntax.py komari-agent-php.php`

### 文档文件

#### `README.md` (PHP 目录)
- **大小**: 843B
- **内容**: PHP 目录概述和快速链接

#### `EXAMPLES.md`
- **大小**: 11KB
- **内容**: 详细使用示例
- **包含场景**:
  1. 开发/测试环境
  2. 生产环境（后台运行）
  3. 使用环境变量
  4. Cron 定时任务
  5. systemd 服务
  6. Docker 容器
  7. 进程监控和自动重启
  8. 日志轮转
  9. 多服务器配置
  10. 虚拟主机面板（cPanel/Plesk）

#### `QUICKSTART.md`
- **大小**: 5KB
- **内容**: 5 分钟快速入门指南
- **步骤**:
  1. 获取脚本
  2. 验证 PHP 环境
  3. 配置参数
  4. 测试运行
  5. 选择运行模式

#### `PROJECT-STRUCTURE.md`
- **本文件**
- **内容**: 项目结构和文件说明

### 根目录文档

#### `README-PHP.md`
- **大小**: 11KB
- **内容**: PHP 版本完整使用说明
- **章节**:
  - 特性介绍
  - 系统要求
  - 安装步骤
  - 使用方法
  - 配置选项
  - 监控数据
  - 故障排查
  - 常见应用场景

#### `CHANGELOG-PHP.md`
- **大小**: 6.4KB
- **内容**: PHP 版本更新日志
- **包含**:
  - 版本历史
  - 新增功能
  - 技术实现
  - 与 Python 版本对比

#### `README.md` (根目录)
- **已更新**: 添加了 PHP 版本介绍
- **内容**: 
  - 项目简介
  - 两个版本对比
  - 快速开始（Python + PHP）
  - Python 版本详细文档

## 🔧 代码结构

### `komari-agent-php.php` 内部结构

```php
#!/usr/bin/env php
<?php

// 主类
class KomariAgentPHP {
    // 常量
    const VERSION = 'komari-agent-php-1.0.0';
    const BASIC_INFO_INTERVAL = 300;
    
    // 配置属性
    private $config = [...];
    private $lastBasicInfoReport = 0;
    private $lastNetworkStats = [...];
    
    // 核心方法
    public function __construct($config);
    public function run();
    
    // 信息采集
    public function collectBasicInfo();      // 基础信息
    public function collectRealtimeInfo();   // 实时信息
    
    // 系统信息方法
    private function getCPUName();
    private function getCPUCores();
    private function getCPUUsage();
    private function getMemoryInfo();
    private function getDiskInfo();
    private function getNetworkInterfaces();
    private function getNetworkStats();
    private function getConnectionCount();
    private function getProcessCount();
    private function getLoadAverage();
    private function getPublicIP($version);
    private function getVirtualization();
    
    // 上报方法
    public function reportBasicInfo();
    public function reportRealtimeInfo();
    private function httpPost($url, $data);
    
    // 工具方法
    private function log($message, $level, $debugLevel);
    private function execCommand($command);
    private function getBootTime();
    private function getPhysicalDevice($device);
}

// 辅助函数
function parseArgs();                // 解析命令行参数
function parseEnv();                 // 解析环境变量
function mergeConfig($cli, $env);    // 合并配置
function showHelp();                 // 显示帮助
function checkEnvironment();         // 环境检查
function main();                     // 主入口

// 运行
if (php_sapi_name() === 'cli') {
    main();
}
```

## 📊 数据流

```
1. 启动
   ├─> 环境检查
   ├─> 解析配置（CLI + ENV）
   └─> 创建 KomariAgentPHP 实例

2. 运行
   ├─> 上报基础信息 (POST /api/clients/uploadBasicInfo)
   │   ├─> 采集系统基础信息
   │   └─> HTTP POST JSON 数据
   │
   └─> 循环（或单次）
       ├─> 检查是否需要上报基础信息（每5分钟）
       ├─> 采集实时监控信息
       ├─> 上报实时信息 (POST /api/clients/report)
       └─> 等待间隔时间

3. 数据采集
   ├─> PHP 内置函数（优先）
   │   ├─> php_uname()
   │   ├─> sys_getloadavg()
   │   └─> disk_*_space()
   │
   └─> Shell 命令（必要时）
       ├─> cat /proc/*
       ├─> ps, ss, netstat
       └─> ip, ifconfig
```

## 🔄 运行模式

### 持续运行模式
```
Start → Upload Basic Info → Loop Start → Collect Realtime Data 
→ Report Realtime Data → Sleep (interval) → Check Basic Info Time
→ Upload Basic Info (if needed) → Loop Back
```

### 单次运行模式 (--one-shot)
```
Start → Upload Basic Info → Collect Realtime Data 
→ Report Realtime Data → Exit
```

## 📝 配置优先级

```
1. 命令行参数（最高优先级）
   --http-server, --token, --interval, --log-level, --one-shot

2. 环境变量
   KOMARI_HTTP_SERVER, KOMARI_TOKEN, KOMARI_INTERVAL, 
   KOMARI_LOG_LEVEL, KOMARI_ONE_SHOT

3. 默认值（最低优先级）
   interval: 5.0
   log_level: 0
   one_shot: false
```

## 🔌 API 端点

### 基础信息上报
- **URL**: `{server}/api/clients/uploadBasicInfo?token={token}`
- **方法**: POST
- **Content-Type**: application/json
- **频率**: 每 5 分钟一次

### 实时数据上报
- **URL**: `{server}/api/clients/report?token={token}`
- **方法**: POST
- **Content-Type**: application/json
- **频率**: 可配置（默认 5 秒）

## 🎯 设计原则

1. **零依赖**: 不依赖任何 PHP 扩展或第三方库
2. **优雅降级**: 函数不可用时自动降级
3. **跨平台**: 支持 Linux 和 Windows
4. **安全性**: 移除远程控制功能
5. **易用性**: 提供多种运行和配置方式
6. **可维护性**: 清晰的代码结构和注释

## 📈 未来扩展

可能的扩展方向：
- 插件系统（自定义数据采集）
- 配置文件支持（.ini/.yaml）
- 数据缓存机制
- 更多的系统信息采集
- Web 界面配置
- phar 打包发布

---

**版本**: 1.0.0  
**最后更新**: 2024-01-13  
**维护者**: liming2038
