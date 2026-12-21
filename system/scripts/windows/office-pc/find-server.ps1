# Used by trust-certificate.bat. Tries each address in server-address.txt (the server's
# name first, then its IP addresses) over https:// and prints the first one that shows the
# system with a certificate this PC trusts. Exit 0 = found, 1 = none answered.
param([string]$List = (Join-Path $PSScriptRoot 'server-address.txt'))
# Windows PowerShell 5.1 may not offer TLS 1.2 by itself; the server accepts nothing older.
[Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
$addresses = @(Get-Content -LiteralPath $List -ErrorAction SilentlyContinue | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne '' })
foreach ($address in $addresses) {
    try {
        $r = Invoke-WebRequest -Uri "https://$address/" -UseBasicParsing -TimeoutSec 8 -MaximumRedirection 5
        if ($r.StatusCode -eq 200) { Write-Output $address; exit 0 }
    } catch { }
}
exit 1
