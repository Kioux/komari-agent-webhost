# Komari Agent PHP

PHP 版本的 Komari 监控探针。

## 📁 文件说明

- `komari-agent-php.php` - 主监控脚本
- `example-run.sh` - 交互式运行示例脚本
- `EXAMPLES.md` - 详细的使用示例文档
- `README.md` - 本文件

## 🚀 快速开始

### 1. 基本运行

```bash
php komari-agent-php.php \
  --http-server https://dash.mercu.pp.ua \
  --token 7VB2LPgRbZGlCXTcdYsEWf
```

### 2. 使用示例脚本

```bash
chmod +x example-run.sh
./example-run.sh
```

### 3. 查看帮助

```bash
php komari-agent-php.php --help
```

## 📚 文档

- [PHP 版本完整文档](../README-PHP.md)
- [详细使用示例](EXAMPLES.md)
- [主项目文档](../README.md)

## 🔗 相关链接

- [GitHub 仓库](https://github.com/liming2038/komari-agent-webhost)
- [Komari 文档](https://komari-document.pages.dev/dev/agent.html)
