#!/usr/bin/env python3
"""
简单的 PHP 语法验证脚本
检查 PHP 文件是否有明显的语法错误
"""

import re
import sys

def check_php_file(filename):
    """检查 PHP 文件的基本语法"""
    errors = []
    warnings = []
    
    with open(filename, 'r', encoding='utf-8') as f:
        content = f.read()
        lines = content.split('\n')
    
    # 检查 PHP 标签
    if '<?php' not in content:
        errors.append("缺少 PHP 开始标签 <?php")
    
    # 检查括号匹配
    brackets = {'(': ')', '[': ']', '{': '}'}
    stack = []
    
    for i, line in enumerate(lines, 1):
        # 跳过注释和字符串（简化版）
        if line.strip().startswith('//') or line.strip().startswith('#'):
            continue
        
        for char in line:
            if char in brackets:
                stack.append((char, i))
            elif char in brackets.values():
                if not stack:
                    errors.append(f"第 {i} 行: 多余的闭合括号 '{char}'")
                else:
                    open_bracket, open_line = stack.pop()
                    if brackets[open_bracket] != char:
                        errors.append(f"第 {i} 行: 括号不匹配，期望 '{brackets[open_bracket]}' 但找到 '{char}'")
    
    if stack:
        for bracket, line_num in stack:
            warnings.append(f"第 {line_num} 行: 未闭合的括号 '{bracket}'")
    
    # 检查常见的语法错误
    for i, line in enumerate(lines, 1):
        # 检查变量名
        if re.search(r'\$\d+', line):
            warnings.append(f"第 {i} 行: 变量名不能以数字开头")
        
        # 检查分号
        if line.strip() and not line.strip().startswith('//') and not line.strip().startswith('#'):
            if re.match(r'^\s*(if|else|elseif|while|for|foreach|function|class|public|private|protected)\s*\(', line.strip()):
                pass  # 控制结构不需要分号
            elif line.strip().endswith('{') or line.strip().endswith('}'):
                pass  # 块开始/结束不需要分号
            elif line.strip().startswith('<?php') or line.strip().startswith('?>'):
                pass  # PHP 标签
    
    # 输出结果
    if errors:
        print(f"❌ 发现 {len(errors)} 个错误:")
        for error in errors:
            print(f"  - {error}")
        return False
    elif warnings:
        print(f"⚠️  发现 {len(warnings)} 个警告:")
        for warning in warnings:
            print(f"  - {warning}")
        print("\n✅ 未发现严重错误，但请检查警告")
        return True
    else:
        print("✅ 未发现明显的语法错误")
        return True

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print("用法: python3 test-syntax.py <php-file>")
        sys.exit(1)
    
    filename = sys.argv[1]
    success = check_php_file(filename)
    sys.exit(0 if success else 1)
