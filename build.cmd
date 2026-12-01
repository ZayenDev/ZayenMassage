@echo off
chcp 65001 >nul
title Build
cd /d "%~dp0"
where python >nul 2>nul
if errorlevel 1 (
  echo Python 3 not found. Install from https://python.org
  pause
  exit /b 1
)
python build.py
pause
