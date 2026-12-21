@echo off
setlocal EnableDelayedExpansion
rem Run ONCE on every office PC: right-click, "Run as administrator".
rem It makes this PC trust the hospital certificate, so Chrome, Edge and Firefox open
rem the Patient Encoding and Reports system over https:// without "Not secure",
rem and it puts a shortcut to the system on the desktop. Safe to run again.
rem It changes nothing else on this PC. It comes from the server, in the folder
rem for-office-pcs (made by install.bat), next to census-ca.crt and server-address.txt.
title Trust the hospital certificate
cd /d "%~dp0"
echo.
echo  Patient Encoding and Reports: trust the hospital certificate on this PC
echo  ========================================================================

net session >nul 2>&1
if errorlevel 1 (
    echo.
    echo  THIS FILE MUST BE RUN AS ADMINISTRATOR.
    echo.
    echo  Close this window. Right-click trust-certificate.bat and choose "Run as administrator".
    echo  Then click Yes when Windows asks.
    set "RC=1"
    goto :end
)
if not exist "%~dp0census-ca.crt" goto :missing
if not exist "%~dp0server-address.txt" goto :missing

rem ---- 1. Windows' list of trusted certificate authorities (Chrome and Edge use it) ----
certutil -addstore -f Root "%~dp0census-ca.crt" >nul
if errorlevel 1 (
    echo.
    echo  FAILED: Windows did not accept the hospital certificate. Tell IT.
    set "RC=1"
    goto :end
)
echo.
echo  OK  This PC trusts the hospital certificate ^(Chrome and Edge^).

rem ---- 2. Firefox keeps its own list unless told to use the Windows one ----
set "FIREFOX="
if exist "%ProgramFiles%\Mozilla Firefox\firefox.exe" set "FIREFOX=1"
if exist "%ProgramFiles(x86)%\Mozilla Firefox\firefox.exe" set "FIREFOX=1"
if exist "%LocalAppData%\Mozilla Firefox\firefox.exe" set "FIREFOX=1"
if defined FIREFOX (
    reg add "HKLM\SOFTWARE\Policies\Mozilla\Firefox\Certificates" /v ImportEnterpriseRoots /t REG_DWORD /d 1 /f >nul
    if errorlevel 1 (
        echo  WARNING  Firefox could not be set up. Use Chrome or Edge on this PC, or tell IT.
    ) else (
        echo  OK  Firefox uses the same list. Close Firefox and open it again once.
    )
)

rem ---- 3. Which address of the server works from this PC (its name first) ----
echo.
echo  Checking that the system opens from this PC...
set "ADDR="
for /f "usebackq delims=" %%A in (`powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0find-server.ps1"`) do (
    if not defined ADDR set "ADDR=%%A"
)
set "RC=0"
if defined ADDR (
    echo  OK  https://!ADDR!/ opens with no warning.
) else (
    set /p ADDR=<"%~dp0server-address.txt"
    echo  NOTE  The system did not answer just now. Is the server on, and is this PC on the
    echo        hospital network? The certificate is installed anyway: try the shortcut later.
    echo        If the browser still says "Not secure" then, tell IT.
)

rem ---- 4. The desktop shortcut, for everyone who signs in on this PC ----
set "LINK=%PUBLIC%\Desktop\Patient Encoding and Reports.url"
> "%LINK%" echo [InternetShortcut]
>> "%LINK%" echo URL=https://%ADDR%/
if exist "%LINK%" (
    echo  OK  Desktop shortcut "Patient Encoding and Reports" opens https://%ADDR%/
) else (
    echo  WARNING  The desktop shortcut could not be made. Open https://%ADDR%/ in the browser.
)
goto :end

:missing
echo.
echo  A file is missing next to this one ^(census-ca.crt or server-address.txt^).
echo  Copy the whole for-office-pcs folder from the server again, then run this again.
set "RC=1"

:end
echo.
echo Press any key to close...
pause >nul
exit /b %RC%
