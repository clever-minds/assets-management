@echo off
title FreeITSM Live Public Tunnel
echo ========================================================
echo Starting FreeITSM Cloudflare Quick Tunnel (Free Live URL)
echo ========================================================
echo.
echo Make sure XAMPP Apache is running!
echo.
cloudflared tunnel --url http://localhost:80
pause
