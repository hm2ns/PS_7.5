import json
import os
from pathlib import Path
import secrets
import time
import threading
import string

# 可用字符集（Base62）
_CHARSET = string.ascii_letters + string.digits  # a-zA-Z0-9 (52+10=62)
_LOCK = threading.Lock()


def dataRead(path):

    # 基础目录：当前目录下的 ./base
    base_dir = (Path(".") / "base").resolve()

    if not base_dir.exists() or not base_dir.is_dir():
        print("基础目录不存在", base_dir)
        return {}

    # 构造目标文件路径
    file_path = (base_dir / f"{path}.json").resolve()

    # 防止路径遍历：必须在 base_dir 内
    try:
        file_path.relative_to(base_dir)
    except ValueError:
        print("路径遍历异常", file_path, base_dir)
        return {}

    # 检查文件是否存在且为文件
    if not file_path.is_file():
        print("文件不存在", file_path)
        return {}

    # 读取并解析 JSON
    try:
        with open(file_path, 'r', encoding='utf-8') as f:
            data = json.load(f)
        # 确保是字典类型
        return data
    except (json.JSONDecodeError, OSError, Exception):
        print("读取文件异常", file_path)
        return {}


def dataWrite(path: str, data) -> bool:
    """
    将数据写入 ./base/<path>.json 文件。
    - 自动创建缺失的目录
    - 防止路径遍历
    - 数据必须是可 JSON 序列化的，推荐为 dict/list
    - 成功返回 True，失败返回 False
    """
    # 基础目录：当前目录下的 ./base
    base_dir = (Path(".") / "base").resolve()

    if not base_dir.exists() or not base_dir.is_dir():
        try:
            base_dir.mkdir(parents=True, exist_ok=True)
        except Exception:
            return False  # 无法创建 base 目录

    # 构造目标文件路径
    file_path = (base_dir / f"{path}.json").resolve()

    # 防止路径遍历：必须在 base_dir 内
    try:
        file_path.relative_to(base_dir)
    except ValueError:
        return False

    # 确保父目录存在（自动创建）
    parent_dir = file_path.parent
    try:
        parent_dir.mkdir(parents=True, exist_ok=True)
    except Exception:
        return False

    # 确保 data 可序列化，且只写入 dict 或 list
    if not isinstance(data, (dict, list)):
        return False  # 不允许写入 str, int 等原始类型

    # 写入 JSON 文件
    try:
        with open(file_path, 'w', encoding='utf-8') as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
        return True
    except (OSError, TypeError, ValueError, Exception):
        return False


def generate_id(
    length: int = 32,
    prefix: str = "",
    suffix: str = ""
) -> str:
    """
    生成唯一 ID，满足：
        - 总长度 = len(prefix) + length + len(suffix)
        - 主体部分长度为 `length` (16~64)
        - 高并发安全，10年内几乎不重复
        - 使用加密级随机 + 时间熵

    :param length: 主体长度 (16~64)
    :param prefix: 前缀（如 "uid_"）
    :param suffix: 后缀（如 "_prod"）
    :return: 唯一字符串 ID
    """
    # 参数校验
    if not (16 <= length <= 64):
        raise ValueError("length must be between 16 and 64")
    if not isinstance(prefix, str):
        prefix = str(prefix)
    if not isinstance(suffix, str):
        suffix = str(suffix)

    # 最大允许总长度（可选限制）
    max_part_len = 64
    if len(prefix) > max_part_len or len(suffix) > max_part_len:
        raise ValueError("prefix and suffix must be <= 64 characters")

    # 生成主体
    with _LOCK:  # 线程安全：防止极短时间内重复
        # 高熵输入：时间戳（纳秒）+ 256位随机数 + PID + TID
        entropy = (
            str(time.time_ns()) +           # 纳秒时间戳，唯一性基础
            secrets.token_urlsafe(32) +     # ~256 bits 随机熵
            str(hash(threading.get_ident())) +  # 线程ID
            str(hash(os.getpid() if 'os' in globals() else 0))  # 进程ID
        )

        # 哈希并编码为 Base62 风格
        # 使用 sha256 避免随机碰撞
        import hashlib
        digest = hashlib.sha256(entropy.encode('utf-8')).digest()

        # 转为 Base62 类似字符串
        num = int.from_bytes(digest, 'big')
        chars = []
        while num:
            chars.append(_CHARSET[num % 62])
            num //= 62

        # 取足够长度并反转（高位在前）
        main_id = ''.join(chars[::-1])[:length]

        # 如果不够长，补充 secrets 随机字符
        while len(main_id) < length:
            main_id += secrets.choice(_CHARSET)

        # 截断到精确长度
        main_id = main_id[:length]

    return f"{prefix}{main_id}{suffix}"

def get_current_timestamp() -> int:
    """
    获取当前时间的 Unix 时间戳（秒级）。
    :return: 当前时间的 Unix 时间戳（整数秒）
    """
    return int(time.time())

# 在 activers.py 文件末尾添加以下函数

def backup_data(path: str, data) -> bool:
    """
    将数据备份到 ./backup 目录
    - 自动创建备份目录
    - 保留原始路径结构
    - 添加删除时间戳
    """
    # 基础备份目录
    backup_dir = (Path(".") / "backup").resolve()
    
    if not backup_dir.exists():
        try:
            backup_dir.mkdir(parents=True, exist_ok=True)
        except Exception:
            return False
    
    # 构造备份文件路径（保留原始路径结构）
    backup_path = (backup_dir / f"{path}").resolve()
    
    # 确保父目录存在
    parent_dir = backup_path.parent
    try:
        parent_dir.mkdir(parents=True, exist_ok=True)
    except Exception:
        return False
    
    # 添加删除时间戳到数据
    if isinstance(data, dict):
        data["_deleted_at"] = get_current_timestamp()
        data["_backup_path"] = str(backup_path)
    
    # 写入备份文件
    try:
        with open(backup_path, 'w', encoding='utf-8') as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
        return True
    except (OSError, TypeError, ValueError, Exception):
        return False

# 在 activers.py 中添加删除文件的函数
def delete_file(path: str) -> bool:
    """
    删除指定路径的文件
    :param path: 文件路径（相对于base目录）
    :return: 成功返回True，失败返回False
    """
    # 基础目录：当前目录下的 ./base
    base_dir = (Path(".") / "base").resolve()
    
    if not base_dir.exists() or not base_dir.is_dir():
        return False
    
    # 构造目标文件路径
    file_path = (base_dir / f"{path}.json").resolve()
    
    # 防止路径遍历：必须在 base_dir 内
    try:
        file_path.relative_to(base_dir)
    except ValueError:
        return False
    
    # 检查文件是否存在
    if not file_path.is_file():
        return False
    
    # 删除文件
    try:
        file_path.unlink()
        return True
    except Exception:
        return False