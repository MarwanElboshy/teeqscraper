@echo off
REM TeeqScraper Health Check Script for Windows
REM This script checks if TeeqScraper is functioning properly

setlocal enabledelayedexpansion

echo TeeqScraper Health Check
echo ========================
echo Time: %date% %time%
echo.

REM Change to plugin directory
cd /d "%~dp0"

REM Set PHP path (adjust this path for your installation)
set "PHP_PATH=C:\xampp\php\php.exe"

REM Check if PHP is available
"%PHP_PATH%" --version >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] PHP is available
    "%PHP_PATH%" --version | findstr "PHP"
) else (
    echo [ERROR] PHP is not available at %PHP_PATH%
    echo Please ensure PHP is installed and update the PHP_PATH in this script
    pause
    exit /b 1
)

echo.

REM Check if WordPress is accessible
"%PHP_PATH%" -r "require_once('..\..\..\wp-config.php'); echo 'WordPress loaded successfully';" >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] WordPress is accessible
) else (
    echo [ERROR] Cannot load WordPress  
    echo Trying alternative path...
    "%PHP_PATH%" -r "echo 'Testing path: ' . realpath('..\..\..\wp-config.php');"
    pause
    exit /b 1
)

echo.
echo Running TeeqScraper tests...

REM Run TeeqScraper tests
"%PHP_PATH%" cron-runner.php test >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] All TeeqScraper tests passed
) else (
    echo [ERROR] TeeqScraper tests failed
    echo Running detailed test...
    "%PHP_PATH%" cron-runner.php test
    pause
    exit /b 1
)

echo.
echo Checking cron status...

REM Create temporary file for status output
set "TEMP_FILE=%TEMP%\teeqscraper_status.tmp"
"%PHP_PATH%" cron-debug.php status > "%TEMP_FILE%" 2>&1

REM Check if WordPress cron is enabled
findstr /C:"WordPress Cron: ENABLED" "%TEMP_FILE%" >nul
if %errorlevel% equ 0 (
    echo [OK] WordPress Cron is enabled
) else (
    echo [WARNING] WordPress Cron is disabled
)

REM Check for scheduled events
findstr /C:"Not scheduled" "%TEMP_FILE%" >nul
if %errorlevel% equ 0 (
    echo [WARNING] Some cron events are not scheduled
) else (
    echo [OK] Cron events are scheduled
)

REM Check plugin settings
findstr /C:"Monitoring Enabled: YES" "%TEMP_FILE%" >nul
if %errorlevel% equ 0 (
    echo [OK] Monitoring is enabled
) else (
    echo [WARNING] Monitoring is disabled
)

REM Check for overdue events
findstr /C:"OVERDUE" "%TEMP_FILE%" >nul
if %errorlevel% equ 0 (
    echo [WARNING] Some cron events are overdue
    echo.
    echo Overdue events found. You may want to run:
    echo   php cron-debug.php run
)

echo.
echo Database statistics:

REM Get database statistics
"%PHP_PATH%" cron-runner.php status > "%TEMP_FILE%" 2>&1
findstr /C:"Total Domains:" "%TEMP_FILE%"
findstr /C:"Total URLs:" "%TEMP_FILE%"
findstr /C:"URLs Today:" "%TEMP_FILE%"

findstr /C:"Total Domains:" "%TEMP_FILE%" >nul
if %errorlevel% equ 0 (
    echo [OK] Database is accessible
) else (
    echo [ERROR] Cannot access database statistics
)

echo.
echo Performance check:

REM Check memory usage (basic check)
echo   Checking PHP configuration...
"%PHP_PATH%" -i | findstr "memory_limit"

echo.
echo Health Check Summary:
echo =====================

REM Clean up temporary file
if exist "%TEMP_FILE%" del "%TEMP_FILE%"

REM Simple check - if we got this far, basic functionality is working
echo [OK] TeeqScraper basic functionality is working

echo.
echo Additional commands you can run:
echo   php cron-debug.php status    - Check detailed status
echo   php cron-debug.php test      - Run all tests
echo   php cron-debug.php run       - Force run all cron jobs
echo   php cron-runner.php monitor  - Run monitoring task
echo   php cron-runner.php status   - Show current status

echo.
pause
