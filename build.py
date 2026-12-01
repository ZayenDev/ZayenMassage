#!/usr/bin/env python3
# -*- coding: utf-8 -*-
import os
import re
import shutil
import subprocess
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "dist"
TEMPLATE = ROOT / "launcher" / "Program.cs.template"

SKIP_DIRS = {"dist", "php", "runtime", "data", ".git", "__pycache__", "launcher", ".idea", ".vscode"}
SKIP_FILES = {"ZayenMassage.exe", ".gitignore", "build.py"}


def ask(label, default=""):
    hint = " [" + default + "]" if default else ""
    value = input(label + hint + ": ").strip()
    return value or default


def slug(value):
    clean = re.sub(r"[^A-Za-z0-9]+", "", value)
    return clean or "Messenger"


def php_str(value):
    return "'" + str(value).replace("\\", "\\\\").replace("'", "\\'") + "'"


def cs_str(value):
    return value.replace("\\", "\\\\").replace('"', '\\"')


def detect_php():
    for name in ("php", "php.exe"):
        found = shutil.which(name)
        if found:
            return found
    return ""


def find_csc():
    if os.name != "nt":
        return None
    windir = os.environ.get("WINDIR", r"C:\Windows")
    for base in ("Framework64", "Framework"):
        exe = Path(windir) / "Microsoft.NET" / base / "v4.0.30319" / "csc.exe"
        if exe.is_file():
            return str(exe)
    return None


def copy_sources():
    if OUT.exists():
        shutil.rmtree(OUT)
    OUT.mkdir(parents=True)
    for item in ROOT.iterdir():
        if item.name in SKIP_DIRS or item.name in SKIP_FILES:
            continue
        if item.is_dir():
            shutil.copytree(item, OUT / item.name)
        else:
            shutil.copy2(item, OUT / item.name)
    (OUT / "data").mkdir(exist_ok=True)
    (OUT / "data" / ".gitkeep").write_text("", encoding="utf-8")


def write_config(app_name, tagline):
    config = (
        "<?php\n"
        "return [\n"
        "    'app_name' => " + php_str(app_name) + ",\n"
        "    'app_tagline' => " + php_str(tagline) + ",\n"
        "    'donate_ton' => 'UQCPlWlN5YBMCmYps04PjsMNwgmY18GVxzZuLrz0Q_1tBvIm',\n"
        "    'owner_login' => 'owner',\n"
        "    'owner_password' => 'owner',\n"
        "];\n"
    )
    (OUT / "config.php").write_text(config, encoding="utf-8")


def write_start(app_name, port):
    lines = [
        "@echo off",
        "chcp 65001 >nul",
        "title " + app_name,
        'cd /d "%~dp0"',
        "",
        'set "PHP_EXE="',
        'if exist "%~dp0php\\php.exe" set "PHP_EXE=%~dp0php\\php.exe"',
        'if not defined PHP_EXE for %%P in (php.exe) do if not "%%~$PATH:P"=="" set "PHP_EXE=%%~$PATH:P"',
        "",
        "if not defined PHP_EXE (",
        "  echo PHP not found. Install PHP 8.2+ or put the php folder next to this file.",
        "  pause",
        "  exit /b 1",
        ")",
        "",
        'set "PHP_INI=%~dp0php\\php.ini"',
        'set "PHP_ARGS=-S 127.0.0.1:' + str(port) + ' -t public public/router.php"',
        'if exist "%PHP_INI%" set "PHP_ARGS=-c "%PHP_INI%" -S 127.0.0.1:' + str(port) + ' -t public public/router.php"',
        "",
        "echo.",
        "echo   " + app_name,
        "echo   http://127.0.0.1:" + str(port),
        "echo   Owner panel: http://127.0.0.1:" + str(port) + "/admin",
        "echo   Login: owner / owner",
        "echo   Close this window to stop the server.",
        "echo.",
        "",
        'start "" http://127.0.0.1:' + str(port) + "/",
        '"%PHP_EXE%" %PHP_ARGS%',
        "pause",
        "",
    ]
    path = OUT / "start.cmd"
    path.write_bytes("\r\n".join(lines).encode("utf-8"))


def write_sh(app_name, port):
    text = (
        "#!/usr/bin/env bash\n"
        'cd "$(dirname "$0")"\n'
        'PHP_BIN="$(command -v php)"\n'
        'if [ -z "$PHP_BIN" ]; then\n'
        '  echo "PHP not found. Install php-cli 8.2+"\n'
        "  exit 1\n"
        "fi\n"
        'echo "' + app_name + ': http://127.0.0.1:' + str(port) + '/"\n'
        '"$PHP_BIN" -S 127.0.0.1:' + str(port) + ' -t public public/router.php\n'
    )
    path = OUT / "start.sh"
    path.write_text(text, encoding="utf-8")
    try:
        os.chmod(path, 0o755)
    except OSError:
        pass


def include_php(php_path):
    if not php_path:
        return False
    exe = Path(php_path).resolve()
    if not exe.is_file():
        return False
    shutil.copytree(exe.parent, OUT / "php", ignore=shutil.ignore_patterns("*.pdb"))
    return True


def build_exe(app_name, port, csc):
    template = TEMPLATE.read_text(encoding="utf-8")
    source = (
        template.replace("__APPNAME__", cs_str(app_name))
        .replace("__NAMESPACE__", "App" + slug(app_name))
        .replace("__PORT__", str(port))
    )
    src = OUT / "launcher" / "Program.cs"
    src.parent.mkdir(parents=True, exist_ok=True)
    src.write_text(source, encoding="utf-8-sig")

    exe = OUT / (slug(app_name) + ".exe")
    result = subprocess.run(
        [csc, "/nologo", "/target:winexe", "/utf8output", "/out:" + str(exe), str(src)],
        capture_output=True,
        text=True,
    )
    if result.returncode != 0:
        sys.stderr.write(result.stdout + result.stderr)
        raise SystemExit("EXE build failed")
    return exe


def pack(stem):
    archive = ROOT / (stem + ".zip")
    if archive.exists():
        archive.unlink()
    with zipfile.ZipFile(archive, "w", zipfile.ZIP_DEFLATED) as zf:
        for path in OUT.rglob("*"):
            if path.is_file():
                zf.write(path, path.relative_to(OUT.parent))
    return archive


def main():
    args = sys.argv[1:]
    if "--help" in args or "-h" in args:
        print("Usage: python build.py [--name NAME] [--tagline TEXT] [--port N] [--php PATH] [--no-zip]")
        return

    def flag(key, default=""):
        if key in args:
            index = args.index(key)
            if index + 1 < len(args):
                return args[index + 1]
        return default

    app_name = flag("--name", "ZayenMassage")
    tagline = flag("--tagline", "веб-мессенджер")
    port_raw = flag("--port", "5192")
    php_path = flag("--php", detect_php())

    if not any(a.startswith("--") for a in args):
        print("=== Сборка ===")
        app_name = ask("Название приложения", app_name) or app_name
        tagline = ask("Подпись под логотипом", tagline) or tagline
        port_raw = ask("Порт", port_raw) or port_raw
        php_path = ask("Путь к php (пусто — без встроенного PHP)", php_path)

    try:
        port = int(port_raw)
    except ValueError:
        raise SystemExit("Порт должен быть числом")

    copy_sources()
    write_config(app_name, tagline)
    write_start(app_name, port)
    write_sh(app_name, port)
    bundled = include_php(php_path)

    print("Исходники: " + str(OUT))
    print("PHP: " + ("встроен" if bundled else "не встроен"))

    csc = find_csc()
    if csc:
        print("EXE: " + str(build_exe(app_name, port, csc)))
    else:
        print("csc.exe не найден: EXE не собран (нужен Windows + .NET Framework 4).")
        print("Без EXE сервер запускается через start.cmd или start.sh")

    if "--no-zip" not in args:
        print("Архив: " + str(pack(slug(app_name))))


if __name__ == "__main__":
    main()
