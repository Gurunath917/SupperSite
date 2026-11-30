@echo off
title SupperSite AI - Deploy to GitHub Pages
echo ======================================================================
echo   SupperSite AI - Auto-Deploy All Websites to GitHub Pages
echo ======================================================================
echo.
echo 1. Exporting static HTML from database...
call .\php.bat artisan sites:export-static
echo.
echo 2. Staging and committing to git...
git add docs/
git commit -m "chore: update published websites static export"
echo.
echo 3. Pushing to GitHub main branch...
git push origin main
echo.
echo 4. Updating gh-pages branch...
git subtree split --prefix docs -b gh-pages-temp
git push origin gh-pages-temp:gh-pages --force
git branch -D gh-pages-temp
echo.
echo ======================================================================
echo   SUCCESS! All websites are live at:
echo   https://gurunath917.github.io/SupperSite/
echo ======================================================================
if not "%1"=="--headless" pause
