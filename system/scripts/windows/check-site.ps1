# Asks the web server for the front page and checks it is the login page. Exit 0 = yes.
# -ExpectHttps: the page must also end on https:// with a certificate this PC trusts
# (Windows checks it, the same way Chrome and Edge do), so http:// must jump there.
param(
    [Parameter(Mandatory = $true)][string]$Url,
    [switch]$ExpectHttps
)
# Windows PowerShell 5.1 may not offer TLS 1.2 by itself; the site accepts nothing older.
[Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
$last = ''
for ($i = 0; $i -lt 15; $i++) {
    try {
        $r = Invoke-WebRequest -Uri $Url -UseBasicParsing -MaximumRedirection 5 -TimeoutSec 10
        $final = $r.BaseResponse.ResponseUri
        if ($ExpectHttps -and $final -and $final.Scheme -ne 'https') {
            $last = "The page did not move to https:// (it stayed on $final)."
        } elseif ($r.StatusCode -eq 200 -and $r.Content -match '(?i)login') {
            exit 0
        } else {
            $last = "The page answered, but it is not the login page (code $($r.StatusCode))."
        }
    } catch { $last = $_.Exception.Message }
    Start-Sleep -Seconds 2
}
Write-Host $last
exit 1
