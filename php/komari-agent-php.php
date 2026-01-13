#!/usr/bin/env php
<?php

/**
 * komari-agent-php by liming2038
 * PHP 版本的 komari 监控探针，适用于不支持 Python 的虚拟主机环境
 * 
 * 基础原则：不是有贡献就可以对普通用户指指点点，普通用户使用开源项目也有平等发声权力，
 * 不能打着维护原作者的旗号来贬低他人，远离饭圈文化。
 * 在平等、互相尊重基础上的使用本项目。
 */

class KomariAgentPHP {
    const VERSION = 'komari-agent-php-1.0.0';
    const BASIC_INFO_INTERVAL = 300; // 5分钟上报一次基础信息
    
    private $config = [
        'http_server' => '',
        'token' => '',
        'interval' => 5.0,
        'log_level' => 0,
        'one_shot' => false, // 单次运行模式（用于cron）
    ];
    
    private $lastBasicInfoReport = 0;
    private $lastNetworkStats = ['rx' => 0, 'tx' => 0];
    private $lastNetworkTime = 0;
    private $totalNetworkUp = 0;
    private $totalNetworkDown = 0;
    private $bootTime = null;
    
    public function __construct($config) {
        $this->config = array_merge($this->config, $config);
        $this->config['http_server'] = rtrim($this->config['http_server'], '/');
        $this->lastNetworkTime = microtime(true);
        $this->bootTime = $this->getBootTime();
    }
    
    /**
     * 日志输出
     */
    private function log($message, $level = 'INFO', $debugLevel = 1) {
        if ($this->config['log_level'] == 0 && $level !== 'ERROR') {
            return;
        }
        
        if ($level === 'DEBUG' && $this->config['log_level'] < $debugLevel) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [{$level}] {$message}\n";
        
        if ($level === 'ERROR') {
            fwrite(STDERR, $logMessage);
        } else {
            echo $logMessage;
        }
    }
    
    /**
     * 执行 shell 命令
     */
    private function execCommand($command) {
        if (!function_exists('shell_exec')) {
            $this->log("shell_exec() 函数不可用", 'DEBUG', 1);
            return '';
        }
        
        $output = @shell_exec($command . ' 2>/dev/null');
        return $output !== null ? trim($output) : '';
    }
    
    /**
     * 获取系统启动时间
     */
    private function getBootTime() {
        if (PHP_OS_FAMILY === 'Windows') {
            return time() - 3600; // Windows 默认值
        }
        
        $uptime = $this->execCommand('cat /proc/uptime | awk \'{print $1}\'');
        if ($uptime && is_numeric($uptime)) {
            return time() - (int)$uptime;
        }
        
        return time();
    }
    
    /**
     * 获取 CPU 名称
     */
    private function getCPUName() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic cpu get name');
            $lines = explode("\n", $output);
            if (isset($lines[1])) {
                return trim($lines[1]);
            }
        } else {
            $output = $this->execCommand('cat /proc/cpuinfo | grep "model name" | head -1');
            if (preg_match('/:\s*(.+)$/', $output, $matches)) {
                return trim($matches[1]);
            }
        }
        
        return 'Unknown CPU';
    }
    
    /**
     * 获取 CPU 核心数
     */
    private function getCPUCores() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic cpu get NumberOfCores');
            $lines = explode("\n", $output);
            if (isset($lines[1]) && is_numeric(trim($lines[1]))) {
                return (int)trim($lines[1]);
            }
        } else {
            $output = $this->execCommand('nproc');
            if ($output && is_numeric($output)) {
                return (int)$output;
            }
            
            $output = $this->execCommand('cat /proc/cpuinfo | grep "processor" | wc -l');
            if ($output && is_numeric($output)) {
                return (int)$output;
            }
        }
        
        return 1;
    }
    
    /**
     * 获取 CPU 使用率
     */
    private function getCPUUsage() {
        if (PHP_OS_FAMILY === 'Windows') {
            // Windows: 使用 wmic
            $output = $this->execCommand('wmic cpu get loadpercentage');
            $lines = explode("\n", $output);
            if (isset($lines[1]) && is_numeric(trim($lines[1]))) {
                return (float)trim($lines[1]);
            }
            return 0.0;
        }
        
        // Linux: 读取 /proc/stat
        static $lastStats = null;
        
        $stat = $this->execCommand('cat /proc/stat | grep "^cpu "');
        if (!$stat) {
            return 0.0;
        }
        
        $parts = preg_split('/\s+/', $stat);
        if (count($parts) < 5) {
            return 0.0;
        }
        
        $user = (int)$parts[1];
        $nice = (int)$parts[2];
        $system = (int)$parts[3];
        $idle = (int)$parts[4];
        
        $total = $user + $nice + $system + $idle;
        $work = $user + $nice + $system;
        
        if ($lastStats === null) {
            $lastStats = ['total' => $total, 'work' => $work];
            return 0.0;
        }
        
        $totalDiff = $total - $lastStats['total'];
        $workDiff = $work - $lastStats['work'];
        
        $lastStats = ['total' => $total, 'work' => $work];
        
        if ($totalDiff == 0) {
            return 0.0;
        }
        
        $usage = ($workDiff / $totalDiff) * 100;
        return round(max(0, min(100, $usage)), 2);
    }
    
    /**
     * 获取内存信息（字节）
     */
    private function getMemoryInfo() {
        $info = [
            'ram_total' => 0,
            'ram_used' => 0,
            'swap_total' => 0,
            'swap_used' => 0,
        ];
        
        if (PHP_OS_FAMILY === 'Windows') {
            // Windows 内存信息
            $output = $this->execCommand('wmic OS get TotalVisibleMemorySize,FreePhysicalMemory');
            $lines = explode("\n", $output);
            if (isset($lines[1])) {
                $parts = preg_split('/\s+/', trim($lines[1]));
                if (count($parts) >= 2) {
                    $info['ram_total'] = (int)$parts[1] * 1024; // KB to bytes
                    $free = (int)$parts[0] * 1024;
                    $info['ram_used'] = $info['ram_total'] - $free;
                }
            }
        } else {
            // Linux 内存信息
            $output = $this->execCommand('cat /proc/meminfo');
            $lines = explode("\n", $output);
            
            $meminfo = [];
            foreach ($lines as $line) {
                if (preg_match('/^(\w+):\s+(\d+)/', $line, $matches)) {
                    $meminfo[$matches[1]] = (int)$matches[2] * 1024; // KB to bytes
                }
            }
            
            if (isset($meminfo['MemTotal'])) {
                $info['ram_total'] = $meminfo['MemTotal'];
                $info['ram_used'] = $info['ram_total'] 
                    - ($meminfo['MemFree'] ?? 0) 
                    - ($meminfo['Buffers'] ?? 0) 
                    - ($meminfo['Cached'] ?? 0);
            }
            
            if (isset($meminfo['SwapTotal'])) {
                $info['swap_total'] = $meminfo['SwapTotal'];
                $info['swap_used'] = $info['swap_total'] - ($meminfo['SwapFree'] ?? 0);
            }
        }
        
        return $info;
    }
    
    /**
     * 获取磁盘信息（字节）
     */
    private function getDiskInfo() {
        $total = 0;
        $used = 0;
        
        if (PHP_OS_FAMILY === 'Windows') {
            // Windows: 获取所有盘符
            $drives = range('C', 'Z');
            foreach ($drives as $drive) {
                $path = $drive . ':\\';
                if (@disk_total_space($path)) {
                    $diskTotal = @disk_total_space($path);
                    $diskFree = @disk_free_space($path);
                    $total += $diskTotal;
                    $used += ($diskTotal - $diskFree);
                }
            }
        } else {
            // Linux: 使用 df 命令
            $output = $this->execCommand('df -B1 -x tmpfs -x devtmpfs -x overlay -x squashfs | tail -n +2');
            $lines = explode("\n", $output);
            
            $seenDevices = [];
            foreach ($lines as $line) {
                $parts = preg_split('/\s+/', trim($line));
                if (count($parts) >= 6) {
                    $device = $parts[0];
                    
                    // 获取物理设备名
                    $physicalDevice = $this->getPhysicalDevice($device);
                    if (!$physicalDevice || isset($seenDevices[$physicalDevice])) {
                        continue;
                    }
                    
                    $seenDevices[$physicalDevice] = true;
                    
                    $diskTotal = (int)$parts[1];
                    $diskUsed = (int)$parts[2];
                    
                    $total += $diskTotal;
                    $used += $diskUsed;
                }
            }
        }
        
        return [
            'total' => $total,
            'used' => $used,
        ];
    }
    
    /**
     * 获取物理磁盘设备名
     */
    private function getPhysicalDevice($device) {
        if (PHP_OS_FAMILY === 'Windows') {
            return $device;
        }
        
        $patterns = [
            '/^(\/dev\/sd[a-z]+)\d*$/',
            '/^(\/dev\/vd[a-z]+)\d*$/',
            '/^(\/dev\/xvd[a-z]+)\d*$/',
            '/^(\/dev\/nvme\d+n\d+)p?\d*$/',
            '/^(\/dev\/mmcblk\d+)p?\d*$/',
            '/^(\/dev\/md\d+)$/',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $device, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }
    
    /**
     * 获取网络接口信息
     */
    private function getNetworkInterfaces() {
        $interfaces = [];
        
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('ipconfig');
            // 简化处理，仅获取基本信息
            preg_match_all('/IPv4.*?:\s*(\d+\.\d+\.\d+\.\d+)/', $output, $matches);
            if (isset($matches[1][0])) {
                $interfaces[] = ['ip' => $matches[1][0]];
            }
        } else {
            $output = $this->execCommand('ip -o addr show');
            $lines = explode("\n", $output);
            
            foreach ($lines as $line) {
                if (preg_match('/^\d+:\s+(\S+).*inet\s+(\S+)/', $line, $matches)) {
                    $interface = $matches[1];
                    $ip = $matches[2];
                    
                    // 排除虚拟网卡
                    $excludePatterns = ['lo', 'docker', 'veth', 'br-', 'tun', 'virbr'];
                    $excluded = false;
                    foreach ($excludePatterns as $pattern) {
                        if (strpos($interface, $pattern) !== false) {
                            $excluded = true;
                            break;
                        }
                    }
                    
                    if (!$excluded) {
                        $interfaces[] = [
                            'name' => $interface,
                            'ip' => $ip,
                        ];
                    }
                }
            }
        }
        
        return $interfaces;
    }
    
    /**
     * 获取网络统计（字节/秒）
     */
    private function getNetworkStats() {
        $currentRx = 0;
        $currentTx = 0;
        
        if (PHP_OS_FAMILY === 'Windows') {
            // Windows 暂不支持详细网络统计
            return [
                'up' => 0,
                'down' => 0,
                'total_up' => 0,
                'total_down' => 0,
            ];
        }
        
        // Linux: 读取 /proc/net/dev
        $output = $this->execCommand('cat /proc/net/dev');
        $lines = explode("\n", $output);
        
        $excludePatterns = ['lo', 'docker', 'veth', 'br-', 'tun', 'virbr'];
        
        foreach ($lines as $line) {
            if (strpos($line, ':') === false) {
                continue;
            }
            
            list($interface, $data) = explode(':', $line, 2);
            $interface = trim($interface);
            
            // 排除虚拟网卡
            $excluded = false;
            foreach ($excludePatterns as $pattern) {
                if (strpos($interface, $pattern) !== false) {
                    $excluded = true;
                    break;
                }
            }
            
            if ($excluded) {
                continue;
            }
            
            $parts = preg_split('/\s+/', trim($data));
            if (count($parts) >= 9) {
                $currentRx += (int)$parts[0]; // 接收字节
                $currentTx += (int)$parts[8]; // 发送字节
            }
        }
        
        $currentTime = microtime(true);
        
        // 第一次运行，初始化
        if ($this->lastNetworkStats['rx'] == 0) {
            $this->totalNetworkDown = $currentRx;
            $this->totalNetworkUp = $currentTx;
            $this->lastNetworkStats = ['rx' => $currentRx, 'tx' => $currentTx];
            $this->lastNetworkTime = $currentTime;
            
            return [
                'up' => 0,
                'down' => 0,
                'total_up' => $this->totalNetworkUp,
                'total_down' => $this->totalNetworkDown,
            ];
        }
        
        // 计算速率
        $timeDiff = $currentTime - $this->lastNetworkTime;
        $downSpeed = 0;
        $upSpeed = 0;
        
        if ($timeDiff > 0) {
            $downSpeed = ($currentRx - $this->lastNetworkStats['rx']) / $timeDiff;
            $upSpeed = ($currentTx - $this->lastNetworkStats['tx']) / $timeDiff;
            
            $downSpeed = max(0, $downSpeed);
            $upSpeed = max(0, $upSpeed);
        }
        
        // 更新总流量
        $this->totalNetworkDown = $currentRx;
        $this->totalNetworkUp = $currentTx;
        $this->lastNetworkStats = ['rx' => $currentRx, 'tx' => $currentTx];
        $this->lastNetworkTime = $currentTime;
        
        return [
            'up' => (int)$upSpeed,
            'down' => (int)$downSpeed,
            'total_up' => $this->totalNetworkUp,
            'total_down' => $this->totalNetworkDown,
        ];
    }
    
    /**
     * 获取 TCP/UDP 连接数
     */
    private function getConnectionCount() {
        $tcp = 0;
        $udp = 0;
        
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('netstat -n -p tcp');
            $tcp = substr_count($output, 'ESTABLISHED');
            
            $output = $this->execCommand('netstat -n -p udp');
            $udp = substr_count($output, 'UDP');
        } else {
            $output = $this->execCommand('ss -tan | grep ESTAB | wc -l');
            if ($output && is_numeric($output)) {
                $tcp = (int)$output;
            } else {
                $output = $this->execCommand('netstat -tan | grep ESTABLISHED | wc -l');
                if ($output && is_numeric($output)) {
                    $tcp = (int)$output;
                }
            }
            
            $output = $this->execCommand('ss -uan | tail -n +2 | wc -l');
            if ($output && is_numeric($output)) {
                $udp = (int)$output;
            } else {
                $output = $this->execCommand('netstat -uan | grep udp | wc -l');
                if ($output && is_numeric($output)) {
                    $udp = (int)$output;
                }
            }
        }
        
        return ['tcp' => $tcp, 'udp' => $udp];
    }
    
    /**
     * 获取进程数
     */
    private function getProcessCount() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('tasklist | find /c /v ""');
            if ($output && is_numeric($output)) {
                return (int)$output - 3; // 减去标题行
            }
        } else {
            $output = $this->execCommand('ps aux | tail -n +2 | wc -l');
            if ($output && is_numeric($output)) {
                return (int)$output;
            }
        }
        
        return 0;
    }
    
    /**
     * 获取系统负载
     */
    private function getLoadAverage() {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return [
                'load1' => round($load[0], 2),
                'load5' => round($load[1], 2),
                'load15' => round($load[2], 2),
            ];
        }
        
        if (PHP_OS_FAMILY !== 'Windows') {
            $output = $this->execCommand('cat /proc/loadavg');
            $parts = explode(' ', $output);
            if (count($parts) >= 3) {
                return [
                    'load1' => round((float)$parts[0], 2),
                    'load5' => round((float)$parts[1], 2),
                    'load15' => round((float)$parts[2], 2),
                ];
            }
        }
        
        return ['load1' => 0.0, 'load5' => 0.0, 'load15' => 0.0];
    }
    
    /**
     * 获取公网 IP
     */
    private function getPublicIP($version = 4) {
        $services = [
            4 => [
                'https://api.ipify.org',
                'https://icanhazip.com',
                'https://checkip.amazonaws.com',
                'https://ifconfig.me/ip',
            ],
            6 => [
                'https://api6.ipify.org',
                'https://icanhazip.com',
            ],
        ];
        
        foreach ($services[$version] as $service) {
            try {
                $opts = [
                    'http' => [
                        'method' => 'GET',
                        'timeout' => 5,
                        'user_agent' => self::VERSION,
                    ],
                ];
                
                $context = stream_context_create($opts);
                $ip = @file_get_contents($service, false, $context);
                
                if ($ip) {
                    $ip = trim($ip);
                    if ($version == 4 && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        return $ip;
                    } elseif ($version == 6 && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                        return $ip;
                    }
                }
            } catch (Exception $e) {
                continue;
            }
        }
        
        return null;
    }
    
    /**
     * 获取虚拟化信息
     */
    private function getVirtualization() {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'None';
        }
        
        // 检测 Docker
        if (file_exists('/.dockerenv')) {
            return 'Docker';
        }
        
        if (file_exists('/proc/1/cgroup')) {
            $content = file_get_contents('/proc/1/cgroup');
            if (strpos($content, 'docker') !== false) {
                return 'Docker';
            } elseif (strpos($content, 'lxc') !== false) {
                return 'LXC';
            }
        }
        
        if (file_exists('/proc/cpuinfo')) {
            $content = file_get_contents('/proc/cpuinfo');
            if (strpos($content, 'QEMU') !== false || strpos($content, 'KVM') !== false) {
                return 'QEMU';
            }
        }
        
        return 'None';
    }
    
    /**
     * 获取基础系统信息
     */
    public function collectBasicInfo() {
        $this->log('开始采集基础系统信息...', 'DEBUG', 1);
        
        $osInfo = php_uname();
        $osName = php_uname('s');
        $osVersion = php_uname('r');
        
        // 尝试获取更详细的发行版信息（Linux）
        if (PHP_OS_FAMILY === 'Linux' && file_exists('/etc/os-release')) {
            $content = file_get_contents('/etc/os-release');
            if (preg_match('/^ID=(.+)$/m', $content, $matches)) {
                $osName = trim($matches[1], '"');
            }
            if (preg_match('/^VERSION_ID=(.+)$/m', $content, $matches)) {
                $osVersion = trim($matches[1], '"');
            }
        }
        
        $memoryInfo = $this->getMemoryInfo();
        $diskInfo = $this->getDiskInfo();
        
        $info = [
            'arch' => php_uname('m'),
            'cpu_cores' => $this->getCPUCores(),
            'cpu_name' => $this->getCPUName(),
            'disk_total' => $diskInfo['total'],
            'gpu_name' => '',
            'ipv4' => $this->getPublicIP(4),
            'ipv6' => $this->getPublicIP(6),
            'mem_total' => $memoryInfo['ram_total'],
            'os' => $osName . ' ' . $osVersion,
            'kernel_version' => php_uname('r'),
            'swap_total' => $memoryInfo['swap_total'],
            'version' => self::VERSION,
            'virtualization' => $this->getVirtualization(),
        ];
        
        $this->log('基础信息采集完成', 'DEBUG', 1);
        $this->log('基础信息数据: ' . json_encode($info, JSON_PRETTY_PRINT), 'DEBUG', 1);
        
        return $info;
    }
    
    /**
     * 获取实时监控信息
     */
    public function collectRealtimeInfo() {
        $memoryInfo = $this->getMemoryInfo();
        $diskInfo = $this->getDiskInfo();
        $networkStats = $this->getNetworkStats();
        $connections = $this->getConnectionCount();
        $load = $this->getLoadAverage();
        
        $uptime = time() - $this->bootTime;
        
        $info = [
            'cpu' => [
                'usage' => $this->getCPUUsage(),
            ],
            'ram' => [
                'total' => $memoryInfo['ram_total'],
                'used' => $memoryInfo['ram_used'],
            ],
            'swap' => [
                'total' => $memoryInfo['swap_total'],
                'used' => $memoryInfo['swap_used'],
            ],
            'load' => $load,
            'disk' => $diskInfo,
            'network' => $networkStats,
            'connections' => $connections,
            'uptime' => $uptime,
            'process' => $this->getProcessCount(),
            'message' => '',
        ];
        
        $this->log('实时监控数据: ' . json_encode($info), 'DEBUG', 2);
        
        return $info;
    }
    
    /**
     * 上报基础信息
     */
    public function reportBasicInfo() {
        $info = $this->collectBasicInfo();
        $url = $this->config['http_server'] . '/api/clients/uploadBasicInfo?token=' . $this->config['token'];
        
        $this->log('上报基础信息到: ' . $url, 'INFO');
        $this->log('基础信息上报数据: ' . json_encode($info, JSON_PRETTY_PRINT), 'INFO');
        
        $result = $this->httpPost($url, $info);
        
        if ($result['success']) {
            $this->log('基础信息上报成功', 'INFO');
            $this->lastBasicInfoReport = time();
            return true;
        } else {
            $this->log('基础信息上报失败: ' . $result['error'], 'ERROR');
            return false;
        }
    }
    
    /**
     * 上报实时信息
     */
    public function reportRealtimeInfo() {
        $info = $this->collectRealtimeInfo();
        $url = $this->config['http_server'] . '/api/clients/report?token=' . $this->config['token'];
        
        $this->log('上报实时数据', 'DEBUG', 2);
        
        $result = $this->httpPost($url, $info);
        
        if ($result['success']) {
            $this->log('实时数据上报成功', 'DEBUG', 2);
            return true;
        } else {
            $this->log('实时数据上报失败: ' . $result['error'], 'ERROR');
            return false;
        }
    }
    
    /**
     * HTTP POST 请求
     */
    private function httpPost($url, $data) {
        $jsonData = json_encode($data);
        
        $opts = [
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/json' . "\r\n" .
                           'User-Agent: ' . self::VERSION . "\r\n",
                'content' => $jsonData,
                'timeout' => 10,
            ],
        ];
        
        $context = stream_context_create($opts);
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            $error = error_get_last();
            return [
                'success' => false,
                'error' => $error['message'] ?? 'Unknown error',
            ];
        }
        
        return [
            'success' => true,
            'response' => $response,
        ];
    }
    
    /**
     * 主运行循环
     */
    public function run() {
        $this->log('Komari Agent PHP ' . self::VERSION . ' 启动', 'INFO');
        $this->log('服务器: ' . $this->config['http_server'], 'INFO');
        $this->log('上报间隔: ' . $this->config['interval'] . ' 秒', 'INFO');
        
        // 启动时立即上报基础信息
        $this->reportBasicInfo();
        
        if ($this->config['one_shot']) {
            // 单次运行模式（用于cron）
            $this->log('单次运行模式，上报一次实时数据后退出', 'INFO');
            $this->reportRealtimeInfo();
            return;
        }
        
        // 持续运行模式
        $sequence = 0;
        
        while (true) {
            $startTime = microtime(true);
            
            // 检查是否需要上报基础信息（5分钟一次）
            if (time() - $this->lastBasicInfoReport >= self::BASIC_INFO_INTERVAL) {
                $this->reportBasicInfo();
            }
            
            // 上报实时信息
            $this->reportRealtimeInfo();
            $sequence++;
            
            // 控制上报频率
            $elapsed = microtime(true) - $startTime;
            $sleepTime = $this->config['interval'] - $elapsed;
            
            if ($sleepTime > 0) {
                usleep((int)($sleepTime * 1000000));
            }
        }
    }
}

/**
 * 解析命令行参数
 */
function parseArgs() {
    global $argv;
    
    $config = [
        'http_server' => null,
        'token' => null,
        'interval' => null,
        'log_level' => null,
        'one_shot' => false,
    ];
    
    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        
        switch ($arg) {
            case '--http-server':
                if (isset($argv[$i + 1])) {
                    $config['http_server'] = $argv[$i + 1];
                    $i++;
                }
                break;
            
            case '--token':
                if (isset($argv[$i + 1])) {
                    $config['token'] = $argv[$i + 1];
                    $i++;
                }
                break;
            
            case '--interval':
                if (isset($argv[$i + 1])) {
                    $config['interval'] = (float)$argv[$i + 1];
                    $i++;
                }
                break;
            
            case '--log-level':
                if (isset($argv[$i + 1])) {
                    $config['log_level'] = (int)$argv[$i + 1];
                    $i++;
                }
                break;
            
            case '--one-shot':
                $config['one_shot'] = true;
                break;
            
            case '--help':
            case '-h':
                showHelp();
                exit(0);
        }
    }
    
    return $config;
}

/**
 * 解析环境变量
 */
function parseEnv() {
    return [
        'http_server' => getenv('KOMARI_HTTP_SERVER') ?: '',
        'token' => getenv('KOMARI_TOKEN') ?: '',
        'interval' => (float)(getenv('KOMARI_INTERVAL') ?: 5.0),
        'log_level' => (int)(getenv('KOMARI_LOG_LEVEL') ?: 0),
        'one_shot' => (getenv('KOMARI_ONE_SHOT') === 'true'),
    ];
}

/**
 * 合并配置
 */
function mergeConfig($cliConfig, $envConfig) {
    $merged = $envConfig;
    
    foreach ($cliConfig as $key => $value) {
        if ($value !== null) {
            $merged[$key] = $value;
        }
    }
    
    return $merged;
}

/**
 * 显示帮助信息
 */
function showHelp() {
    echo "Komari Agent PHP " . KomariAgentPHP::VERSION . "\n";
    echo "\n";
    echo "用法: php komari-agent-php.php --http-server <url> --token <token> [选项]\n";
    echo "\n";
    echo "选项:\n";
    echo "  --http-server <url>    服务器地址（必须）\n";
    echo "                         也可通过环境变量 KOMARI_HTTP_SERVER 设置\n";
    echo "\n";
    echo "  --token <token>        认证令牌（必须）\n";
    echo "                         也可通过环境变量 KOMARI_TOKEN 设置\n";
    echo "\n";
    echo "  --interval <sec>       实时数据上报间隔（秒），默认: 5.0\n";
    echo "                         也可通过环境变量 KOMARI_INTERVAL 设置\n";
    echo "\n";
    echo "  --log-level <level>    日志级别:\n";
    echo "                         0 = 关闭 Debug 日志（默认）\n";
    echo "                         1 = 基本信息\n";
    echo "                         2 = 详细数据传输日志\n";
    echo "                         也可通过环境变量 KOMARI_LOG_LEVEL 设置\n";
    echo "\n";
    echo "  --one-shot             单次运行模式（用于 cron 任务）\n";
    echo "                         上报一次数据后退出\n";
    echo "                         也可通过环境变量 KOMARI_ONE_SHOT=true 设置\n";
    echo "\n";
    echo "  --help, -h             显示此帮助信息\n";
    echo "\n";
    echo "示例:\n";
    echo "  # 持续运行模式\n";
    echo "  php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN\n";
    echo "\n";
    echo "  # 单次运行模式（用于 cron）\n";
    echo "  php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN --one-shot\n";
    echo "\n";
    echo "  # 后台运行（输出到日志文件）\n";
    echo "  nohup php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN > komari.log 2>&1 &\n";
    echo "\n";
}

/**
 * 环境检查
 */
function checkEnvironment() {
    echo "正在检查运行环境...\n";
    
    $errors = [];
    $warnings = [];
    
    // 检查 PHP 版本
    $phpVersion = PHP_VERSION;
    if (version_compare($phpVersion, '7.0.0', '<')) {
        $errors[] = "需要 PHP 7.0 或更高版本，当前版本: {$phpVersion}";
    } else {
        echo "✅ PHP 版本: {$phpVersion}\n";
    }
    
    // 检查必要函数
    $requiredFunctions = ['shell_exec', 'exec', 'file_get_contents', 'json_encode'];
    foreach ($requiredFunctions as $func) {
        if (function_exists($func)) {
            echo "✅ 函数 {$func} 可用\n";
        } else {
            $warnings[] = "函数 {$func} 不可用，部分功能可能受限";
        }
    }
    
    // 检查网络访问
    if (ini_get('allow_url_fopen')) {
        echo "✅ 网络访问 (allow_url_fopen) 已启用\n";
    } else {
        $warnings[] = "allow_url_fopen 未启用，无法访问外部 API";
    }
    
    if ($warnings) {
        echo "\n⚠️  警告:\n";
        foreach ($warnings as $warning) {
            echo "   - {$warning}\n";
        }
    }
    
    if ($errors) {
        echo "\n❌ 环境检查失败，发现以下问题:\n";
        foreach ($errors as $error) {
            echo "   - {$error}\n";
        }
        return false;
    }
    
    echo "✅ 环境检查通过\n\n";
    return true;
}

/**
 * 主入口
 */
function main() {
    // 环境检查
    if (!checkEnvironment()) {
        exit(1);
    }
    
    // 解析配置
    $cliConfig = parseArgs();
    $envConfig = parseEnv();
    $config = mergeConfig($cliConfig, $envConfig);
    
    // 验证必要参数
    if (empty($config['http_server'])) {
        echo "错误: 必须提供 --http-server 参数或设置 KOMARI_HTTP_SERVER 环境变量\n\n";
        showHelp();
        exit(1);
    }
    
    if (empty($config['token'])) {
        echo "错误: 必须提供 --token 参数或设置 KOMARI_TOKEN 环境变量\n\n";
        showHelp();
        exit(1);
    }
    
    // 创建并运行代理
    try {
        $agent = new KomariAgentPHP($config);
        $agent->run();
    } catch (Exception $e) {
        echo "程序异常: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// 仅在直接运行时执行
if (php_sapi_name() === 'cli') {
    main();
}
