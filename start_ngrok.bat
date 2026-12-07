@echo off
title FreeITSM Permanent Public URL (Ngrok)
echo ===============================================================
echo Starting FreeITSM on your Permanent Fixed Domain:
echo URL: https://courier-roast-nursing.ngrok-free.dev/freeitsm/
echo ===============================================================
echo.
echo Make sure XAMPP Apache is running!
echo Do not close this window while using the site remotely.
echo.
ngrok http --url=courier-roast-nursing.ngrok-free.dev 80
pause
