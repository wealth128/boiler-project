@echo off
rem ---------------------------------------------------------------------
rem Used by install.bat and uninstall-tasks.bat. Do not double-click it.
rem Makes MySQL and Apache (from Laragon) start by themselves with Windows,
rem as Windows services, and serves system\public over HTTPS (Step 7h): the
rem certificates (php artisan census:certificate), port 443 for the system and
rem port 80 only to send browsers on to https://.
rem Needs CENSUS_DIR, CENSUS_PHP, CENSUS_WEB_PORT, CENSUS_HTTPS_PORT and the CENSUS_SVC_* names
rem (call _common.bat :start and :names first). Sets SVC_RC: 0 = all good.
rem ---------------------------------------------------------------------
if "%~1"=="" (
    echo This file is used by install.bat. Do not open it.
    pause >nul
    exit /b 1
)
goto %~1

rem =====================================================================
rem :install
rem =====================================================================
:install
setlocal EnableDelayedExpansion
set "SVC_RC=0"
set "COMMON=%~dp0_common.bat"
set "HERE=%~dp0"

rem ---- 1. Find Laragon's files (stop with a plain message if not there) ----
for %%I in ("%CENSUS_PHP%\..\..\..\..") do set "LAR=%%~fI"
:checklar
if exist "!LAR!\bin\mysql\" if exist "!LAR!\bin\apache\" goto :laragon_found
echo.
echo Laragon was not found in: !LAR!
set "LAR="
set /p "LAR=Type the Laragon folder (example C:\laragon), or press Enter to stop: "
if not defined LAR (
    set "SVC_RC=1"
    goto :install_end
)
set "LAR=!LAR:"=!"
goto :checklar

:laragon_found
set "MYSQLD="
set "MYSQLDIR="
for /f "delims=" %%D in ('dir /b /ad /o-n "!LAR!\bin\mysql\mysql-*" 2^>nul') do (
    if not defined MYSQLD if exist "!LAR!\bin\mysql\%%D\bin\mysqld.exe" (
        set "MYSQLDIR=!LAR!\bin\mysql\%%D"
        set "MYSQLD=!LAR!\bin\mysql\%%D\bin\mysqld.exe"
    )
)
set "HTTPD="
set "APACHEDIR="
for /f "delims=" %%D in ('dir /b /ad /o-n "!LAR!\bin\apache\httpd-*" 2^>nul') do (
    if not defined HTTPD if exist "!LAR!\bin\apache\%%D\bin\httpd.exe" (
        set "APACHEDIR=!LAR!\bin\apache\%%D"
        set "HTTPD=!LAR!\bin\apache\%%D\bin\httpd.exe"
    )
)
set "MYINI=!MYSQLDIR!\my.ini"
set "HTTPDCONF=!APACHEDIR!\conf\httpd.conf"
set "SITESDIR=!LAR!\etc\apache2\sites-enabled"
set "CERTDIR=%CENSUS_DIR%\storage\app\https"

if not defined MYSQLD (
    set "WHAT=MySQL, mysqld.exe, in !LAR!\bin\mysql"
    goto :laragon_missing
)
if not defined HTTPD (
    set "WHAT=Apache, httpd.exe, in !LAR!\bin\apache"
    goto :laragon_missing
)
if not exist "!MYINI!" (
    set "WHAT=MySQL's settings file !MYINI!"
    goto :laragon_missing
)
if not exist "!HTTPDCONF!" (
    set "WHAT=Apache's settings file !HTTPDCONF!"
    goto :laragon_missing
)
if not exist "!LAR!\etc\apache2\" (
    set "WHAT=the folder !LAR!\etc\apache2"
    goto :laragon_missing
)
if not exist "!APACHEDIR!\modules\mod_ssl.so" (
    set "WHAT=Apache's HTTPS part, !APACHEDIR!\modules\mod_ssl.so"
    goto :laragon_missing
)
findstr /i /c:"sites-enabled" "!HTTPDCONF!" >nul 2>&1
if errorlevel 1 (
    set "WHAT=the line in !HTTPDCONF! that loads the sites-enabled folder"
    goto :laragon_missing
)
findstr /i /r /b /c:"Listen.*%CENSUS_WEB_PORT%" "!HTTPDCONF!" >nul 2>&1
if errorlevel 1 (
    echo.
    echo  Apache is not set to listen on port %CENSUS_WEB_PORT%.
    echo  In Laragon: Menu, Apache, httpd.conf. Make sure it has a line "Listen %CENSUS_WEB_PORT%". Save, then run install.bat again.
    set "SVC_RC=1"
    goto :install_end
)
if not exist "!SITESDIR!\" mkdir "!SITESDIR!" >nul 2>&1
call "!COMMON!" :log "laragon found: !LAR!"
goto :laragon_ok

:laragon_missing
echo.
echo  A file that Laragon makes was not found: !WHAT!
echo.
echo  Open Laragon once, click Start All, then Stop All, close it, and run install.bat again.
echo  (Laragon makes its settings files the first time it starts.)
call "!COMMON!" :log "stopped: laragon file missing"
set "SVC_RC=1"
goto :install_end

:laragon_ok
rem Warn if Apache's PHP is another version than the one this install uses.
for %%I in ("%CENSUS_PHP%\..") do set "PHPDIRNAME=%%~nxI"
if exist "!LAR!\etc\apache2\mod_php.conf" (
    findstr /i /c:"!PHPDIRNAME!" "!LAR!\etc\apache2\mod_php.conf" >nul 2>&1
    if errorlevel 1 (
        echo.
        echo  WARNING: Apache may use a different PHP version than !PHPDIRNAME!.
        echo  In Laragon: Menu, PHP, choose !PHPDIRNAME!. Then run install.bat again.
    )
)

rem ---- 2. MySQL must listen on this PC only (keeps a .bak copy of my.ini) ----
echo.
echo Checking that MySQL listens on 127.0.0.1 only...
powershell -NoProfile -ExecutionPolicy Bypass -File "!HERE!set-bind-address.ps1" -Path "!MYINI!"
set "BIND=!errorlevel!"
if "!BIND!"=="1" (
    echo  FAILED to read or change my.ini.
    set "SVC_RC=1"
    goto :install_end
)
if "!BIND!"=="2" (
    echo  bind-address=127.0.0.1 was added to my.ini.
    call "!COMMON!" :log "my.ini: bind-address set to 127.0.0.1"
) else (
    echo  OK  bind-address=127.0.0.1
)

rem ---- 3. HTTPS: the certificates (Step 7h) --------------------------------
rem The hospital certificate authority (kept, taken from the backup folder, or made once)
rem and the server certificate. All in php artisan census:certificate. Done while MySQL
rem still runs (Laragon on a first install, the service after that) for its audit entry.
echo.
echo Making the HTTPS certificates...
"%CENSUS_PHP%" artisan census:certificate
if errorlevel 1 (
    echo  FAILED: the certificates could not be made. Read the message above, then run install.bat again.
    call "!COMMON!" :log "census:certificate FAILED"
    set "SVC_RC=1"
    goto :install_end
)
call "!COMMON!" :log "census:certificate ok"

rem This server trusts the hospital certificate too: its own browser, and the check at the end.
certutil -addstore -f Root "!CERTDIR!\census-ca.crt" >nul
if errorlevel 1 (
    echo  FAILED: Windows did not accept the hospital certificate ^(certutil -addstore Root^).
    set "SVC_RC=1"
    goto :install_end
)
echo  OK  This server trusts the hospital certificate.

rem ---- 4. Laragon must be closed before the services take over ----
sc query %CENSUS_SVC_DB% >nul 2>&1
set "HAVE_DB=!errorlevel!"
sc query %CENSUS_SVC_WEB% >nul 2>&1
set "HAVE_WEB=!errorlevel!"
set "TRIES=0"
if "!HAVE_DB!!HAVE_WEB!"=="00" goto :closed_ok

:waitclosed
set "BUSY="
tasklist /FI "IMAGENAME eq laragon.exe" 2>nul | find /i "laragon.exe" >nul && set "BUSY=Laragon"
if not "!HAVE_DB!"=="0" tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /i "mysqld.exe" >nul && set "BUSY=MySQL"
if not "!HAVE_WEB!"=="0" tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /i "httpd.exe" >nul && set "BUSY=Apache"
if not defined BUSY goto :closed_ok
set /a TRIES+=1
echo.
echo  !BUSY! is still running. In Laragon click Stop All, then close Laragon ^(Exit^).
if !TRIES! GEQ 4 (
    echo  It is still running. Close it, then run install.bat again.
    set "SVC_RC=1"
    goto :install_end
)
echo  Press any key when it is closed...
pause >nul
goto :waitclosed

:closed_ok

rem ---- 5. The Apache site file: HTTPS on port 443, port 80 only sends browsers on to https:// ----
rem write-vhost.ps1 checks it with Apache first and puts the old file back if Apache refuses it.
echo.
echo Writing the Apache site file...
powershell -NoProfile -ExecutionPolicy Bypass -File "!HERE!write-vhost.ps1" -Path "!SITESDIR!\00-census.conf" -Root "%CENSUS_DIR%" -Port "%CENSUS_WEB_PORT%" -HttpsPort "%CENSUS_HTTPS_PORT%" -CertFile "!CERTDIR!\server.crt" -KeyFile "!CERTDIR!\server.key" -Httpd "!HTTPD!" -HttpdConf "!HTTPDCONF!"
set "VHOST=!errorlevel!"
if "!VHOST!"=="1" (
    echo  FAILED: the Apache site file was not changed. Read the reason above.
    echo  To see it again, open a Command Prompt and run:
    echo      "!HTTPD!" -t -f "!HTTPDCONF!"
    call "!COMMON!" :log "site file FAILED, old one kept"
    call :httpoff
    set "SVC_RC=1"
    goto :install_end
)
echo  OK  !SITESDIR!\00-census.conf ^(https on port %CENSUS_HTTPS_PORT%, port %CENSUS_WEB_PORT% only sends browsers on to https://^)
call "!COMMON!" :log "site file ok (!VHOST!)"

rem ---- 6. Register the two services (only if not there yet) ----
echo.
echo Setting up the Windows services...
if not "!HAVE_DB!"=="0" (
    "!MYSQLD!" --validate-config --defaults-file="!MYINI!" >nul 2>&1
    if errorlevel 1 (
        echo  FAILED: MySQL does not accept its settings file ^(!MYINI!^).
        echo  Open a Command Prompt and run this to see why:
        echo      "!MYSQLD!" --validate-config --defaults-file="!MYINI!"
        set "SVC_RC=1"
        goto :install_end
    )
    "!MYSQLD!" --install %CENSUS_SVC_DB% --defaults-file="!MYINI!"
    if errorlevel 1 (
        echo  FAILED to create the service %CENSUS_SVC_DB%.
        set "SVC_RC=1"
        goto :install_end
    )
)
if not "!HAVE_WEB!"=="0" (
    "!HTTPD!" -k install -n %CENSUS_SVC_WEB% -f "!HTTPDCONF!"
    if errorlevel 1 (
        echo  FAILED to create the service %CENSUS_SVC_WEB%.
        set "SVC_RC=1"
        goto :install_end
    )
)

rem Automatic (delayed) start, and restart by itself after a crash (3 tries, 1 minute apart).
for %%S in (%CENSUS_SVC_DB% %CENSUS_SVC_WEB%) do (
    sc config %%S start= delayed-auto >nul
    sc failure %%S reset= 86400 actions= restart/60000/restart/60000/restart/60000 >nul
    sc failureflag %%S 1 >nul
)
sc description %CENSUS_SVC_DB% "Census system: database (MySQL from Laragon). Do not use Start All in Laragon." >nul
sc description %CENSUS_SVC_WEB% "Census system: web server (Apache from Laragon). Do not use Start All in Laragon." >nul
echo  OK  %CENSUS_SVC_DB% and %CENSUS_SVC_WEB%: start with Windows, restart after a crash
call "!COMMON!" :log "services registered and configured"

rem ---- 7. Start them now (MySQL first) ----
sc query %CENSUS_SVC_DB% | find "RUNNING" >nul
if errorlevel 1 (
    net start %CENSUS_SVC_DB% >nul
    if errorlevel 1 (
        echo  FAILED to start %CENSUS_SVC_DB%.
        echo  Details: Windows Event Viewer, Windows Logs, Application.
        set "SVC_RC=1"
    ) else (
        echo  OK  %CENSUS_SVC_DB% started
    )
) else (
    echo  OK  %CENSUS_SVC_DB% is running
    if "!BIND!"=="2" (
        net stop %CENSUS_SVC_DB% >nul
        net start %CENSUS_SVC_DB% >nul
        echo  OK  %CENSUS_SVC_DB% restarted for the new setting
    )
)

rem Apache reads the site file and the certificate only when it starts: restart it if it runs.
sc query %CENSUS_SVC_WEB% | find "RUNNING" >nul
if not errorlevel 1 net stop %CENSUS_SVC_WEB% >nul
net start %CENSUS_SVC_WEB% >nul
if errorlevel 1 (
    echo  FAILED to start %CENSUS_SVC_WEB%.
    echo  Another program may be using port %CENSUS_WEB_PORT% or %CENSUS_HTTPS_PORT% ^(IIS, Skype, VMware, another web server^).
    echo  Details: !APACHEDIR!\logs\error.log and Windows Event Viewer, Windows Logs, Application.
    set "SVC_RC=1"
    if "!VHOST!"=="2" if exist "!SITESDIR!\00-census.conf.bak" (
        copy /y "!SITESDIR!\00-census.conf.bak" "!SITESDIR!\00-census.conf" >nul
        net start %CENSUS_SVC_WEB% >nul
        if errorlevel 1 (
            echo  The old site file was put back, but Apache still does not start.
        ) else (
            echo  The old site file was put back and Apache runs with it. HTTPS is NOT on yet.
        )
        call "!COMMON!" :log "apache did not start with the new site file; old one put back"
        call :httpoff
    )
) else (
    echo  OK  %CENSUS_SVC_WEB% started with the HTTPS site
)
call "!COMMON!" :log "services start done, code !SVC_RC!"

rem ---- 8. Laragon's own auto-start off ----
powershell -NoProfile -ExecutionPolicy Bypass -File "!HERE!laragon-autostart-off.ps1" -Ini "!LAR!\usr\laragon.ini"

rem ---- 9. Does the site answer over HTTPS, and does http:// jump there? ----
set "HTTPSURL=https://localhost/"
if not "%CENSUS_HTTPS_PORT%"=="443" set "HTTPSURL=https://localhost:%CENSUS_HTTPS_PORT%/"
echo.
echo Checking that !HTTPSURL! shows the login page with a trusted certificate...
powershell -NoProfile -ExecutionPolicy Bypass -File "!HERE!check-site.ps1" -Url "!HTTPSURL!" -ExpectHttps
if errorlevel 1 (
    echo  FAILED: the web page did not show the login page over HTTPS.
    echo  Look in Apache's error log: !APACHEDIR!\logs\error.log
    echo  Then run install.bat again.
    call "!COMMON!" :log "https site check FAILED"
    set "SVC_RC=1"
) else (
    echo  OK  !HTTPSURL! shows the login page
    call "!COMMON!" :log "https site check ok"
)
echo Checking that http://localhost:%CENSUS_WEB_PORT%/ jumps to https://...
powershell -NoProfile -ExecutionPolicy Bypass -File "!HERE!check-site.ps1" -Url "http://localhost:%CENSUS_WEB_PORT%/" -ExpectHttps
if errorlevel 1 (
    echo  FAILED: http://localhost:%CENSUS_WEB_PORT%/ did not end on the https:// login page.
    call "!COMMON!" :log "http redirect check FAILED"
    set "SVC_RC=1"
) else (
    echo  OK  http://localhost:%CENSUS_WEB_PORT%/ jumps to https://
    call "!COMMON!" :log "http redirect check ok"
)

echo.
echo  ----------------------------------------------------------------------
echo   NEVER click "Start All" in Laragon on this server.
echo   MySQL and Apache start by themselves when Windows starts.
echo   To check them, double-click health.bat.
echo  ----------------------------------------------------------------------

:install_end
endlocal & set "SVC_RC=%SVC_RC%"
exit /b 0

rem ---- :httpoff  HTTPS could not be switched on: plain http must still let people log in ----
rem census:install wrote SESSION_SECURE_COOKIE=true before this. With the old http site that
rem cookie would never be sent, so nobody could log in. Turn it back off until install.bat works.
:httpoff
echo  Turning the HTTPS settings in .env off again, so people can log in over http:// for now...
"%CENSUS_PHP%" artisan census:install --repair --plain-http
if errorlevel 1 (
    echo  That did not work either. Tell IT: set SESSION_SECURE_COOKIE=false in .env, then run php artisan optimize.
) else (
    echo  Done. Fix the problem above, then run install.bat again to switch HTTPS on.
)
call "%~dp0_common.bat" :log "https settings turned off again (code !errorlevel!)"
exit /b 0

rem =====================================================================
rem :remove  - stops and removes the two services. Data is not touched.
rem =====================================================================
:remove
setlocal
set "SVC_RC=0"
for %%S in (%CENSUS_SVC_WEB% %CENSUS_SVC_DB%) do (
    sc query %%S >nul 2>&1
    if errorlevel 1 (
        echo Service %%S was not there.
    ) else (
        net stop %%S >nul 2>&1
        sc delete %%S >nul
        if errorlevel 1 (
            echo FAILED to remove service %%S.
            set "SVC_RC=1"
        ) else (
            echo Removed service %%S.
        )
    )
)
endlocal & set "SVC_RC=%SVC_RC%"
exit /b 0
