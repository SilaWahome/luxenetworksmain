@echo off
echo ====================================================
echo  Installing Luxenet WhatsApp Bot Dependencies...
echo ====================================================
call npm.cmd install
if %ERRORLEVEL% NEQ 0 (
    echo.
    echo Retrying with legacy-peer-deps...
    call npm.cmd install --legacy-peer-deps
)
echo.
echo ====================================================
echo  Installation Process Finished.
echo  You can now start the bot using start.bat
echo ====================================================
pause

