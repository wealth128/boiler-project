@echo off
setlocal EnableDelayedExpansion
rem Makes a NEW server certificate for HTTPS from the same hospital certificate
rem authority, then restarts the web server so it uses it. The office PCs need
rem nothing: they already trust the hospital certificate authority.
rem Run it when System health says the certificate ends soon or expired, or after
rem the name or the IP address of this server changed. Safe to run again.
rem Thin wrapper: the certificate is made by php artisan census:certificate --renew.
rem Right-click, "Run as administrator".
call "%~dp0_common.bat" :start renew-cert needenv
if errorlevel 1 (
    set "RC=1"
    goto :done
)
call "%~dp0_common.bat" :names

echo.
echo Making a new server certificate from the hospital certificate authority...
"%CENSUS_PHP%" artisan census:certificate --renew
set "RC=!errorlevel!"
call "%~dp0_common.bat" :log "census:certificate --renew ended with code !RC!"
if not "!RC!"=="0" (
    echo.
    echo No new certificate was made. The old one is still in use. Read the message above.
    goto :done
)

rem The server trusts the hospital certificate authority too (no change if it already did).
certutil -addstore -f Root "%CENSUS_DIR%\storage\app\https\census-ca.crt" >nul

echo.
sc query %CENSUS_SVC_WEB% >nul 2>&1
if errorlevel 1 (
    echo The web server service %CENSUS_SVC_WEB% is not installed. Run install.bat ^(it uses the new certificate^).
    set "RC=1"
    goto :done
)
echo Restarting the web server so it uses the new certificate...
sc query %CENSUS_SVC_WEB% | find "RUNNING" >nul
if not errorlevel 1 net stop %CENSUS_SVC_WEB% >nul
net start %CENSUS_SVC_WEB% >nul
if errorlevel 1 (
    echo  FAILED: the web server did not start. Run health.bat, or install.bat again.
    set "RC=1"
    call "%~dp0_common.bat" :log "web server did not start after renew"
    goto :done
)
echo  OK  %CENSUS_SVC_WEB% restarted

set "HTTPSURL=https://localhost/"
if not "%CENSUS_HTTPS_PORT%"=="443" set "HTTPSURL=https://localhost:%CENSUS_HTTPS_PORT%/"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0check-site.ps1" -Url "!HTTPSURL!" -ExpectHttps
if errorlevel 1 (
    echo  FAILED: !HTTPSURL! did not show the login page. Run health.bat.
    set "RC=1"
) else (
    echo  OK  !HTTPSURL! shows the login page with the new certificate
)
echo.
echo The office PCs need nothing. If the name of this server changed, the desktop
echo shortcuts on the office PCs still point to the old name: run trust-certificate.bat
echo from the new for-office-pcs folder on each of them once, to make a new shortcut.

:done
call "%~dp0_common.bat" :finish %RC%
exit /b %RC%
