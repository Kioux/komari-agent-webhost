#!/usr/bin/env php
<?php

/**
 * Komari Agent PHP Version
 * 适用于限制执行二进制探针的虚拟主机环境
 * 
 * 基础原则：不是有贡献就可以对普通用户指指点点，普通用户使用开源项目也有平等发声权力，
 * 不能打着维护原作者的旗号来贬低他人，远离饭圈文化。
 * 在平等、互相尊重基础上的使用本项目。
 */

class Logger {
    private static $logLevel = 1; // 0=关闭Debug日志, 1=基本信息, 2=详细信息
    private static $logFile = null;
    
    public static function setLogLevel($level) {
        self::$logLevel = $level;
    }
    
    public static function setLogFile($file) {
        self::$logFile = $file;
    }
    
    private static function log($message, $level = "INFO") {
        if (self::$logLevel == 0 && $level != "ERROR") {
            return;
        }
        
        $timestamp = date("Y-m-d H:i:s");
        $logMessage = "[{$timestamp}] [{$level}] {$message}\n";
        
        if (self::$logFile) {
            file_put_contents(self::$logFile, $logMessage, FILE_APPEND);
        } else {
            echo $logMessage;
        }
        
        if ($level == "ERROR") {
            error_log($logMessage);
        }
    }
    
    public static function debug($message, $debugLevel = 1) {
        if (self::$logLevel >= $debugLevel) {
            self::log($message, "DEBUG");
        }
    }
    
    public static function info($message) {
        self::log($message, "INFO");
    }
    
    public static function warning($message) {
        self::log($message, "WARNING");
    }
    
    public static function error($message) {
        self::log($message, "ERROR");
    }
}

class SystemInfoCollector {
    const VERSION = "komari-agent-php-1.0.0";
    
    private $lastNetworkStats = ['rx' => 0, 'tx' => 0];
    private $totalNetworkUp = 0;
    private $totalNetworkDown = 0;
    private $lastNetworkTime = 0;
    private $stateFile = '/tmp/komari-agent-php-state.json';
    
    public function __construct() {
        $this->lastNetworkTime = microtime(true);
        $this->loadState();
    }
    
    private function loadState() {
        if (file_exists($this->stateFile)) {
            $state = json_decode(file_get_contents($this->stateFile), true);
            if ($state) {
                $this->lastNetworkStats = $state['lastNetworkStats'] ?? ['rx' => 0, 'tx' => 0];
                $this->totalNetworkUp = $state['totalNetworkUp'] ?? 0;
                $this->totalNetworkDown = $state['totalNetworkDown'] ?? 0;
                $this->lastNetworkTime = $state['lastNetworkTime'] ?? microtime(true);
            }
        }
    }
    
    private function saveState() {
        $state = [
            'lastNetworkStats' => $this->lastNetworkStats,
            'totalNetworkUp' => $this->totalNetworkUp,
            'totalNetworkDown' => $this->totalNetworkDown,
            'lastNetworkTime' => $this->lastNetworkTime
        ];
        file_put_contents($this->stateFile, json_encode($state));
    }
    
    public function getBasicInfo() {
        Logger::debug("开始收集基础信息", 2);
        
        $info = [
            'arch' => $this->getArch(),
            'cpu_cores' => $this->getCpuCores(),
            'cpu_name' => $this->getCpuName(),
            'disk_total' => $this->getDiskTotal(),
            'gpu_name' => '',
            'ipv4' => $this->getPublicIpV4(),
            'ipv6' => $this->getPublicIpV6(),
            'mem_total' => $this->getMemTotal(),
            'os' => $this->getOsName(),
            'kernel_version' => $this->getKernelVersion(),
            'swap_total' => $this->getSwapTotal(),
            'version' => self::VERSION,
            'virtualization' => $this->getVirtualization()
        ];
        
        Logger::debug("基础信息收集完成: " . json_encode($info, JSON_PRETTY_PRINT), 2);
        return $info;
    }
    
    public function getRealtimeInfo() {
        Logger::debug("开始收集实时信息", 2);
        
        $memInfo = $this->getMemoryInfo();
        $diskInfo = $this->getDiskInfo();
        $networkStats = $this->getNetworkStats();
        $loadAvg = $this->getLoadAvg();
        
        $info = [
            'cpu' => [
                'usage' => $this->getCpuUsage()
            ],
            'ram' => [
                'total' => $memInfo['ram_total'],
                'used' => $memInfo['ram_used']
            ],
            'swap' => [
                'total' => $memInfo['swap_total'],
                'used' => $memInfo['swap_used']
            ],
            'load' => [
                'load1' => $loadAvg[0],
                'load5' => $loadAvg[1],
                'load15' => $loadAvg[2]
            ],
            'disk' => [
                'total' => $diskInfo['total'],
                'used' => $diskInfo['used']
            ],
            'network' => [
                'up' => $networkStats['up'],
                'down' => $networkStats['down'],
                'totalUp' => $networkStats['total_up'],
                'totalDown' => $networkStats['total_down']
            ],
            'connections' => [
                'tcp' => $this->getTcpConnections(),
                'udp' => $this->getUdpConnections()
            ],
            'uptime' => $this->getUptime(),
            'process' => $this->getProcessCount(),
            'message' => ''
        ];
        
        $this->saveState();
        Logger::debug("实时信息收集完成: " . json_encode($info, JSON_PRETTY_PRINT), 2);
        return $info;
    }
    
    private function execCommand($command) {
        if (function_exists('shell_exec')) {
            return trim(shell_exec($command));
        } elseif (function_exists('exec')) {
            exec($command, $output);
            return trim(implode("\n", $output));
        }
        return '';
    }
    
    private function getArch() {
        return php_uname('m');
    }
    
    private function getCpuCores() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('echo %NUMBER_OF_PROCESSORS%');
            return (int)$output ?: 1;
        } else {
            $output = $this->execCommand('nproc 2>/dev/null || grep -c ^processor /proc/cpuinfo');
            return (int)$output ?: 1;
        }
    }
    
    private function getCpuName() {
        if (PHP_OS_FAMILY === 'Windows') {
            return $this->execCommand('wmic cpu get name');
        } else {
            $cpuinfo = @file_get_contents('/proc/cpuinfo');
            if ($cpuinfo && preg_match('/model name\s*:\s*(.+)/i', $cpuinfo, $matches)) {
                return trim($matches[1]);
            }
        }
        return 'Unknown CPU';
    }
    
    private function getCpuUsage() {
        static $lastCpuStats = null;
        
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic cpu get loadpercentage');
            if (preg_match('/\d+/', $output, $matches)) {
                return (float)$matches[0];
            }
            return 0.0;
        } else {
            $stat = @file_get_contents('/proc/stat');
            if (!$stat) {
                return 0.0;
            }
            
            if (preg_match('/^cpu\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/m', $stat, $matches)) {
                $idle = (int)$matches[4] + (int)$matches[5];
                $total = array_sum(array_slice($matches, 1, 7));
                
                if ($lastCpuStats === null) {
                    $lastCpuStats = ['idle' => $idle, 'total' => $total];
                    return 0.0;
                }
                
                $idleDiff = $idle - $lastCpuStats['idle'];
                $totalDiff = $total - $lastCpuStats['total'];
                
                $lastCpuStats = ['idle' => $idle, 'total' => $total];
                
                if ($totalDiff > 0) {
                    return round((1 - $idleDiff / $totalDiff) * 100, 2);
                }
            }
        }
        return 0.0;
    }
    
    private function getMemTotal() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic computersystem get TotalPhysicalMemory');
            if (preg_match('/\d+/', $output, $matches)) {
                return (int)$matches[0];
            }
            return 0;
        } else {
            $meminfo = @file_get_contents('/proc/meminfo');
            if ($meminfo && preg_match('/MemTotal:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                return (int)$matches[1] * 1024;
            }
        }
        return 0;
    }
    
    private function getSwapTotal() {
        if (PHP_OS_FAMILY === 'Windows') {
            return 0;
        } else {
            $meminfo = @file_get_contents('/proc/meminfo');
            if ($meminfo && preg_match('/SwapTotal:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                return (int)$matches[1] * 1024;
            }
        }
        return 0;
    }
    
    private function getMemoryInfo() {
        $info = [
            'ram_total' => 0,
            'ram_used' => 0,
            'swap_total' => 0,
            'swap_used' => 0
        ];
        
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize');
            if (preg_match('/(\d+)\s+(\d+)/', $output, $matches)) {
                $free = (int)$matches[1] * 1024;
                $total = (int)$matches[2] * 1024;
                $info['ram_total'] = $total;
                $info['ram_used'] = $total - $free;
            }
        } else {
            $meminfo = @file_get_contents('/proc/meminfo');
            if ($meminfo) {
                if (preg_match('/MemTotal:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                    $info['ram_total'] = (int)$matches[1] * 1024;
                }
                if (preg_match('/MemAvailable:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                    $available = (int)$matches[1] * 1024;
                    $info['ram_used'] = $info['ram_total'] - $available;
                } elseif (preg_match('/MemFree:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                    $free = (int)$matches[1] * 1024;
                    $info['ram_used'] = $info['ram_total'] - $free;
                }
                if (preg_match('/SwapTotal:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                    $info['swap_total'] = (int)$matches[1] * 1024;
                }
                if (preg_match('/SwapFree:\s+(\d+)\s+kB/i', $meminfo, $matches)) {
                    $swapFree = (int)$matches[1] * 1024;
                    $info['swap_used'] = $info['swap_total'] - $swapFree;
                }
            }
        }
        
        return $info;
    }
    
    private function getDiskTotal() {
        return disk_total_space('/');
    }
    
    private function getDiskInfo() {
        $total = disk_total_space('/');
        $free = disk_free_space('/');
        
        return [
            'total' => $total,
            'used' => $total - $free
        ];
    }
    
    private function getNetworkStats() {
        $currentTime = microtime(true);
        $stats = ['up' => 0, 'down' => 0, 'total_up' => 0, 'total_down' => 0];
        
        if (PHP_OS_FAMILY === 'Windows') {
            return $stats;
        }
        
        $netDev = @file_get_contents('/proc/net/dev');
        if (!$netDev) {
            return $stats;
        }
        
        $totalRx = 0;
        $totalTx = 0;
        $excludePatterns = ['lo', 'docker', 'veth', 'br-', 'tun', 'virbr'];
        
        $lines = explode("\n", $netDev);
        foreach ($lines as $line) {
            if (strpos($line, ':') === false) {
                continue;
            }
            
            list($interface, $data) = explode(':', $line, 2);
            $interface = trim($interface);
            
            $exclude = false;
            foreach ($excludePatterns as $pattern) {
                if (strpos($interface, $pattern) !== false) {
                    $exclude = true;
                    break;
                }
            }
            
            if ($exclude) {
                continue;
            }
            
            $values = preg_split('/\s+/', trim($data));
            if (count($values) >= 9) {
                $totalRx += (int)$values[0];
                $totalTx += (int)$values[8];
            }
        }
        
        if ($this->lastNetworkStats['rx'] == 0) {
            $this->totalNetworkDown = $totalRx;
            $this->totalNetworkUp = $totalTx;
            $this->lastNetworkStats = ['rx' => $totalRx, 'tx' => $totalTx];
            $this->lastNetworkTime = $currentTime;
            
            return [
                'up' => 0,
                'down' => 0,
                'total_up' => $this->totalNetworkUp,
                'total_down' => $this->totalNetworkDown
            ];
        }
        
        $timeDiff = $currentTime - $this->lastNetworkTime;
        if ($timeDiff > 0) {
            $downSpeed = ($totalRx - $this->lastNetworkStats['rx']) / $timeDiff;
            $upSpeed = ($totalTx - $this->lastNetworkStats['tx']) / $timeDiff;
            
            $downSpeed = max(0, $downSpeed);
            $upSpeed = max(0, $upSpeed);
            
            $this->totalNetworkDown = $totalRx;
            $this->totalNetworkUp = $totalTx;
            
            $stats = [
                'up' => (int)$upSpeed,
                'down' => (int)$downSpeed,
                'total_up' => $this->totalNetworkUp,
                'total_down' => $this->totalNetworkDown
            ];
        }
        
        $this->lastNetworkStats = ['rx' => $totalRx, 'tx' => $totalTx];
        $this->lastNetworkTime = $currentTime;
        
        return $stats;
    }
    
    private function getTcpConnections() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('netstat -n -p tcp 2>nul | find "ESTABLISHED"');
            return substr_count($output, 'ESTABLISHED');
        } else {
            $output = $this->execCommand('ss -t state established 2>/dev/null | wc -l');
            if ($output) {
                return max(0, (int)$output - 1);
            }
            $output = $this->execCommand('netstat -tn 2>/dev/null | grep ESTABLISHED | wc -l');
            return (int)$output;
        }
    }
    
    private function getUdpConnections() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('netstat -n -p udp 2>nul | find ":"');
            return substr_count($output, "\n");
        } else {
            $output = $this->execCommand('ss -u 2>/dev/null | wc -l');
            if ($output) {
                return max(0, (int)$output - 1);
            }
            $output = $this->execCommand('netstat -un 2>/dev/null | wc -l');
            return max(0, (int)$output - 2);
        }
    }
    
    private function getLoadAvg() {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return [
                round($load[0], 2),
                round($load[1], 2),
                round($load[2], 2)
            ];
        } elseif (PHP_OS_FAMILY !== 'Windows') {
            $loadavg = @file_get_contents('/proc/loadavg');
            if ($loadavg) {
                $parts = explode(' ', $loadavg);
                return [
                    round((float)$parts[0], 2),
                    round((float)$parts[1], 2),
                    round((float)$parts[2], 2)
                ];
            }
        }
        return [0, 0, 0];
    }
    
    private function getUptime() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('wmic os get lastbootuptime');
            if (preg_match('/(\d{14})/', $output, $matches)) {
                $bootTime = DateTime::createFromFormat('YmdHis', $matches[1]);
                return time() - $bootTime->getTimestamp();
            }
            return 0;
        } else {
            $uptime = @file_get_contents('/proc/uptime');
            if ($uptime) {
                return (int)floatval($uptime);
            }
        }
        return 0;
    }
    
    private function getProcessCount() {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = $this->execCommand('tasklist 2>nul | find /c /v ""');
            return max(0, (int)$output - 3);
        } else {
            $output = $this->execCommand('ps aux 2>/dev/null | wc -l');
            return max(0, (int)$output - 1);
        }
    }
    
    private function getOsName() {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'Windows ' . php_uname('r');
        } else {
            $osRelease = @file_get_contents('/etc/os-release');
            if ($osRelease) {
                $name = 'Unknown';
                $version = 'Unknown';
                
                if (preg_match('/^ID=(.+)$/m', $osRelease, $matches)) {
                    $name = trim($matches[1], '"');
                }
                if (preg_match('/^VERSION_ID=(.+)$/m', $osRelease, $matches)) {
                    $version = trim($matches[1], '"');
                }
                
                if ($name !== 'Unknown') {
                    return $name . ' ' . $version;
                }
            }
            return php_uname('s') . ' ' . php_uname('r');
        }
    }
    
    private function getKernelVersion() {
        return php_uname('r');
    }
    
    private function getVirtualization() {
        if (file_exists('/.dockerenv')) {
            return 'Docker';
        }
        
        if (file_exists('/proc/1/cgroup')) {
            $cgroup = @file_get_contents('/proc/1/cgroup');
            if ($cgroup) {
                if (strpos($cgroup, 'docker') !== false) {
                    return 'Docker';
                } elseif (strpos($cgroup, 'lxc') !== false) {
                    return 'LXC';
                }
            }
        }
        
        if (file_exists('/proc/cpuinfo')) {
            $cpuinfo = @file_get_contents('/proc/cpuinfo');
            if ($cpuinfo) {
                if (stripos($cpuinfo, 'QEMU') !== false || stripos($cpuinfo, 'KVM') !== false) {
                    return 'QEMU';
                }
            }
        }
        
        return 'None';
    }
    
    private function getPublicIpV4() {
        $services = [
            'https://api.ipify.org',
            'https://icanhazip.com',
            'https://checkip.amazonaws.com',
            'https://ifconfig.me/ip'
        ];
        
        foreach ($services as $service) {
            try {
                $ip = $this->fetchUrl($service);
                if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $ip;
                }
            } catch (Exception $e) {
                continue;
            }
        }
        
        return null;
    }
    
    private function getPublicIpV6() {
        $services = [
            'https://api6.ipify.org',
            'https://icanhazip.com'
        ];
        
        foreach ($services as $service) {
            try {
                $ip = $this->fetchUrl($service);
                if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                    return $ip;
                }
            } catch (Exception $e) {
                continue;
            }
        }
        
        return null;
    }
    
    private function fetchUrl($url) {
        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'user_agent' => self::VERSION
            ]
        ]);
        
        $result = @file_get_contents($url, false, $context);
        return $result ? trim($result) : null;
    }
}

class KomariMonitorClient {
    private $config;
    private $systemInfo;
    
    public function __construct($config) {
        $this->config = $config;
        $this->systemInfo = new SystemInfoCollector();
    }
    
    public function run() {
        Logger::info("启动 Komari 监控客户端 (PHP 版本)");
        
        $basicInfoUrl = $this->config['http_server'] . '/api/clients/uploadBasicInfo?token=' . $this->config['token'];
        
        $this->pushBasicInfo($basicInfoUrl);
        
        if ($this->config['enable_realtime']) {
            $this->pushRealtimeInfo($basicInfoUrl);
        }
    }
    
    private function pushBasicInfo($url) {
        Logger::info("开始推送基础信息...");
        
        $basicInfo = $this->systemInfo->getBasicInfo();
        
        Logger::info("基础信息上报数据:");
        Logger::info(json_encode($basicInfo, JSON_PRETTY_PRINT));
        
        try {
            $result = $this->postJson($url, $basicInfo);
            
            if ($result['success']) {
                Logger::info("基础信息推送成功");
            } else {
                Logger::error("基础信息推送失败 - HTTP: " . $result['status']);
            }
        } catch (Exception $e) {
            Logger::error("基础信息推送异常: " . $e->getMessage());
        }
    }
    
    private function pushRealtimeInfo($url) {
        Logger::info("开始推送实时信息...");
        
        $realtimeInfo = $this->systemInfo->getRealtimeInfo();
        
        Logger::debug("实时信息上报数据:");
        Logger::debug(json_encode($realtimeInfo, JSON_PRETTY_PRINT), 2);
        
        try {
            $result = $this->postJson($url, $realtimeInfo);
            
            if ($result['success']) {
                Logger::info("实时信息推送成功");
            } else {
                Logger::error("实时信息推送失败 - HTTP: " . $result['status']);
            }
        } catch (Exception $e) {
            Logger::error("实时信息推送异常: " . $e->getMessage());
        }
    }
    
    private function postJson($url, $data) {
        $jsonData = json_encode($data);
        
        $options = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n" .
                           "User-Agent: " . SystemInfoCollector::VERSION . "\r\n",
                'content' => $jsonData,
                'timeout' => 30
            ]
        ];
        
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        
        if ($result === false) {
            $error = error_get_last();
            throw new Exception($error['message'] ?? 'Unknown error');
        }
        
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
        $status = (int)($matches[1] ?? 0);
        
        return [
            'success' => in_array($status, [200, 201]),
            'status' => $status,
            'body' => $result
        ];
    }
}

function parseArgs() {
    global $argv;
    
    $args = [
        'http_server' => getenv('KOMARI_HTTP_SERVER') ?: null,
        'token' => getenv('KOMARI_TOKEN') ?: null,
        'log_level' => getenv('KOMARI_LOG_LEVEL') ?: 1,
        'log_file' => getenv('KOMARI_LOG_FILE') ?: null,
        'enable_realtime' => false
    ];
    
    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        
        if ($arg === '--http-server' && isset($argv[$i + 1])) {
            $args['http_server'] = $argv[$i + 1];
            $i++;
        } elseif ($arg === '--token' && isset($argv[$i + 1])) {
            $args['token'] = $argv[$i + 1];
            $i++;
        } elseif ($arg === '--log-level' && isset($argv[$i + 1])) {
            $args['log_level'] = (int)$argv[$i + 1];
            $i++;
        } elseif ($arg === '--log-file' && isset($argv[$i + 1])) {
            $args['log_file'] = $argv[$i + 1];
            $i++;
        } elseif ($arg === '--enable-realtime') {
            $args['enable_realtime'] = true;
        } elseif (in_array($arg, ['--help', '-h'])) {
            showHelp();
            exit(0);
        }
    }
    
    return $args;
}

function showHelp() {
    echo <<<HELP
Komari Agent PHP Version

使用方法:
    php komari-agent-php.php [选项]

选项:
    --http-server <url>    服务器地址（必须）
                          也可通过环境变量 KOMARI_HTTP_SERVER 设置
    
    --token <token>        认证令牌（必须）
                          也可通过环境变量 KOMARI_TOKEN 设置
    
    --log-level <level>    日志级别（默认：1）
                          0 = 关闭 Debug 日志
                          1 = 基本信息
                          2 = 详细信息
                          也可通过环境变量 KOMARI_LOG_LEVEL 设置
    
    --log-file <file>      日志文件路径（可选）
                          未指定时输出到标准输出
                          也可通过环境变量 KOMARI_LOG_FILE 设置
    
    --enable-realtime      启用实时信息推送（默认：关闭）
                          注意：PHP 版本不支持 WebSocket，实时推送需要配合 cron
    
    --help, -h            显示帮助信息

环境变量:
    KOMARI_HTTP_SERVER     服务器地址
    KOMARI_TOKEN           认证令牌
    KOMARI_LOG_LEVEL       日志级别
    KOMARI_LOG_FILE        日志文件路径

示例:
    # 基本用法（仅上报基础信息）
    php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN
    
    # 使用环境变量
    export KOMARI_HTTP_SERVER=https://dash.mercu.pp.ua
    export KOMARI_TOKEN=YOUR_TOKEN
    php komari-agent-php.php
    
    # 使用日志文件
    php komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN --log-file /var/log/komari.log
    
    # 配合 cron 定期运行（每分钟）
    * * * * * php /path/to/komari-agent-php.php --http-server https://dash.mercu.pp.ua --token YOUR_TOKEN >> /var/log/komari.log 2>&1

HELP;
}

function checkEnvironment() {
    $issues = [];
    
    if (PHP_VERSION_ID < 70000) {
        $issues[] = "PHP 版本过低，需要 PHP 7.0 或更高版本（当前：" . PHP_VERSION . "）";
    }
    
    if (!function_exists('shell_exec') && !function_exists('exec')) {
        $issues[] = "警告：shell_exec() 和 exec() 函数均被禁用，某些系统信息可能无法获取";
    }
    
    if (!function_exists('file_get_contents')) {
        $issues[] = "错误：file_get_contents() 函数被禁用，无法发送 HTTP 请求";
    }
    
    return $issues;
}

function main() {
    $config = parseArgs();
    
    if (!$config['http_server'] || !$config['token']) {
        echo "错误：缺少必需参数 --http-server 和 --token\n";
        echo "使用 --help 查看帮助信息\n";
        exit(1);
    }
    
    Logger::setLogLevel($config['log_level']);
    if ($config['log_file']) {
        Logger::setLogFile($config['log_file']);
    }
    
    $envIssues = checkEnvironment();
    if (!empty($envIssues)) {
        foreach ($envIssues as $issue) {
            Logger::warning($issue);
        }
        
        if (strpos(implode(' ', $envIssues), '错误') !== false) {
            Logger::error("环境检查失败，无法继续运行");
            exit(1);
        }
    }
    
    try {
        $client = new KomariMonitorClient($config);
        $client->run();
    } catch (Exception $e) {
        Logger::error("运行失败: " . $e->getMessage());
        exit(1);
    }
}

if (php_sapi_name() === 'cli') {
    main();
} else {
    echo "此脚本仅支持在命令行环境下运行\n";
    exit(1);
}
