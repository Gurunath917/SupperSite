@echo off
title SupperSite AI - Live Public Internet Tunnel
echo ======================================================================
echo   SupperSite AI - Live Public Internet Tunnel (100%% Free, No Login)
echo ======================================================================
echo.
echo Forwarding local server on port 8000 to the public web...
echo.
echo Share the URL below with anyone on their mobile phone or PC!
echo Press Ctrl+C at any time to stop sharing.
echo.
ssh -p 443 -R0:localhost:8000 -o StrictHostKeyChecking=no a.pinggy.io
pause
