@echo off
setlocal enabledelayedexpansion
cd /d "%~dp0"

set LOGFILE=storage\logs\auto-deploy.log
if not exist storage\logs mkdir storage\logs

echo [%date% %time%] Auto-deploy started >> "%LOGFILE%" 2>&1

:: Clean up stale locks or temp branches
if exist .git\index.lock (
    del /f /q .git\index.lock >> "%LOGFILE%" 2>&1
)
git branch -D gh-pages-temp >> "%LOGFILE%" 2>&1

:: Stage docs
git add docs/ >> "%LOGFILE%" 2>&1

:: Check for changes
git diff --cached --quiet
if errorlevel 1 (
    echo [%date% %time%] Staged changes found. Committing and pushing to main... >> "%LOGFILE%" 2>&1
    git commit -m "auto-deploy: publish website static snapshot" >> "%LOGFILE%" 2>&1
    git push origin main >> "%LOGFILE%" 2>&1

    echo [%date% %time%] Updating gh-pages branch... >> "%LOGFILE%" 2>&1
    git subtree split --prefix docs -b gh-pages-temp >> "%LOGFILE%" 2>&1
    git push origin gh-pages-temp:gh-pages --force >> "%LOGFILE%" 2>&1
    git branch -D gh-pages-temp >> "%LOGFILE%" 2>&1
    echo [%date% %time%] Auto-deploy completed successfully! >> "%LOGFILE%" 2>&1
) else (
    echo [%date% %time%] No static changes in docs/ to deploy. >> "%LOGFILE%" 2>&1
)

exit /b 0
