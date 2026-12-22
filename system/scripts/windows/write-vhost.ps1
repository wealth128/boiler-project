# Writes the Apache site file and checks it (Step 7h: HTTPS). Called by install.bat.
# It is named 00-census.conf so it loads first and answers for any address (name or IP).
#   - port 443 (HTTPS) serves system\public with the server certificate, TLS 1.2 or newer only;
#   - port 80 only sends the browser on to https:// (nothing else is served there).
# Apache checks the new file before anything is restarted. If Apache does not accept it,
# the old file is put back (or the new one removed) and the reason is shown.
# Exit code: 0 = the file was already right, 2 = written (restart Apache), 1 = error (old file kept).
param(
    [Parameter(Mandatory = $true)][string]$Path,
    [Parameter(Mandatory = $true)][string]$Root,
    [Parameter(Mandatory = $true)][string]$Port,
    [Parameter(Mandatory = $true)][string]$HttpsPort,
    [Parameter(Mandatory = $true)][string]$CertFile,
    [Parameter(Mandatory = $true)][string]$KeyFile,
    [Parameter(Mandatory = $true)][string]$Httpd,
    [Parameter(Mandatory = $true)][string]$HttpdConf
)

function New-SiteText([bool]$withListen) {
    $public = $Root.Replace('\', '/').TrimEnd('/') + '/public'
    $cert = $CertFile.Replace('\', '/')
    $key = $KeyFile.Replace('\', '/')
    $portPart = ''
    if ($HttpsPort -ne '443') { $portPart = ":$HttpsPort" }
    $listen = ''
    if ($withListen) { $listen = "Listen $HttpsPort" }
    return @"
# Written by the Census install.bat. Safe to overwrite: run install.bat again.
# HTTPS (Step 7h): port $HttpsPort serves the system, port $Port only sends browsers on to https://.
<IfModule !ssl_module>
    LoadModule ssl_module modules/mod_ssl.so
</IfModule>
<IfModule !socache_shmcb_module>
    LoadModule socache_shmcb_module modules/mod_socache_shmcb.so
</IfModule>
<IfModule !rewrite_module>
    LoadModule rewrite_module modules/mod_rewrite.so
</IfModule>
$listen
SSLSessionCache "shmcb:logs/ssl_scache(512000)"
SSLSessionCacheTimeout 300

# Step 7h-3: Apache names itself only "Apache" (no version, no PHP), and its
# request log keeps the path without the query (?q=, ?s=): no search text in it.
ServerTokens Prod
ServerSignature Off
LogFormat "%h %l %u %t \"%m %U %H\" %>s %b" census_no_query

# Port ${Port}: only a jump to the same address with https://
<VirtualHost *:$Port>
    ServerName census.local
    ServerAlias *
    CustomLog "logs/census-access.log" census_no_query
    RewriteEngine On
    RewriteCond %{HTTP_HOST} ^([^:]+)
    RewriteRule ^ https://%1$portPart%{REQUEST_URI} [R=301,L]
    RewriteRule ^ - [F]
</VirtualHost>

# Port ${HttpsPort}: the system, with the server certificate made by php artisan census:certificate
<VirtualHost *:$HttpsPort>
    ServerName census.local
    ServerAlias *
    DocumentRoot "$public"
    CustomLog "logs/census-access.log" census_no_query
    SSLEngine on
    SSLCertificateFile "$cert"
    SSLCertificateKeyFile "$key"
    SSLProtocol all -SSLv3 -TLSv1 -TLSv1.1
    SSLCipherSuite ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305:DHE-RSA-AES128-GCM-SHA256:DHE-RSA-AES256-GCM-SHA384
    SSLHonorCipherOrder off
    SSLSessionTickets off
    <Directory "$public">
        AllowOverride All
        Options -Indexes +FollowSymLinks
        Require all granted
    </Directory>
</VirtualHost>
"@
}

function Test-Apache {
    $out = (& $Httpd -t -f $HttpdConf 2>&1 | Out-String)
    return @{ Ok = ($LASTEXITCODE -eq 0); Text = $out.Trim() }
}

function Save-Text([string]$text) {
    [IO.File]::WriteAllText($Path, $text, (New-Object Text.UTF8Encoding $false))
}

$bak = "$Path.bak"
$hadOld = Test-Path -LiteralPath $Path
try {
    foreach ($f in $CertFile, $KeyFile) {
        if (-not (Test-Path -LiteralPath $f)) { Write-Host "The certificate file $f is missing. Run install.bat again."; exit 1 }
    }
    $text = New-SiteText $true
    if ($hadOld) {
        $old = [IO.File]::ReadAllText($Path)
        $plain = New-SiteText $false
        if (($old -eq $text -or $old -eq $plain) -and (Test-Apache).Ok) { exit 0 }
        Copy-Item -LiteralPath $Path -Destination $bak -Force
    }

    Save-Text $text
    $test = Test-Apache
    # Laragon's own settings may already listen on the HTTPS port: then this file must not add it again.
    if (-not $test.Ok -and $test.Text -match '(?i)multiple Listeners') {
        Save-Text (New-SiteText $false)
        $test = Test-Apache
    }
    if ($test.Ok) { exit 2 }

    if ($hadOld) { Copy-Item -LiteralPath $bak -Destination $Path -Force } else { Remove-Item -LiteralPath $Path -Force }
    Write-Host 'Apache does not accept the new site file, so the old one was kept. Apache said:'
    Write-Host $test.Text
    exit 1
} catch {
    if ($hadOld -and (Test-Path -LiteralPath $bak)) { Copy-Item -LiteralPath $bak -Destination $Path -Force }
    Write-Host $_.Exception.Message
    exit 1
}
