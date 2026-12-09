# Print agent - prints receipts for MORE THAN ONE website on the same Star printer.
# Save as C:\print-agent\print-agent.ps1 (replace the old file), then restart it:
#   schtasks /end /tn PrintAgent
#   schtasks /run /tn PrintAgent

# ---- EDIT THIS LIST: one line per website ------------------------------
$Sites = @(
    @{ Name = 'madras';  Url = 'https://newmadrascafe.com'; Token = '36f9c4dfb21c3dec0f38292e5d7c1c737ce4e590d2a85c01d951bb26b7007b8b' },
    @{ Name = 'jpingos'; Url = 'https://www.jpingos.com';   Token = '36f9c4dfb21c3dec0f38292e5d7c1c737ce4e590d2a85c01d951bb26b7007b8bjpingo' }
)
$Share = 'StarTSP'          # Windows share name of the printer
# ------------------------------------------------------------------------

$Printer         = "\\$env:COMPUTERNAME\$Share"
$IntervalSeconds = 4
$userAgent       = "PrintAgent/1.0"
$LogFile         = Join-Path $PSScriptRoot "print-agent.log"

[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

# Show messages and also keep them in print-agent.log (capped at 1 MB)
function Say($m) {
    Write-Host $m
    try {
        if ((Test-Path $LogFile) -and (Get-Item $LogFile).Length -gt 1MB) { Remove-Item $LogFile -Force }
        Add-Content -Path $LogFile -Value ("{0}  {1}" -f (Get-Date -Format "yyyy-MM-dd"), $m)
    } catch {}
}

Say ("Print agent started for: " + (($Sites | ForEach-Object { $_.Url }) -join ", "))

while ($true) {
    $busy = $false

    foreach ($site in $Sites) {
        $headers = @{ "X-Print-Token" = $site.Token; "Accept" = "application/json" }

        try {
            $res = Invoke-WebRequest -Uri "$($site.Url)/print-agent/next" -Headers $headers `
                                     -UserAgent $userAgent -UseBasicParsing -TimeoutSec 20

            # 200 = a receipt is waiting; 204 = nothing to print
            if ($res.StatusCode -eq 200) {
                $job = $res.Content | ConvertFrom-Json
                $tmp = Join-Path $env:TEMP ("receipt_{0}_{1}.bin" -f $site.Name, $job.id)
                [IO.File]::WriteAllBytes($tmp, [Convert]::FromBase64String($job.data))

                # Send the raw ESC/POS bytes to the shared printer
                cmd /c copy /b "$tmp" "$Printer" | Out-Null
                $ok = ($LASTEXITCODE -eq 0)
                Remove-Item $tmp -ErrorAction SilentlyContinue

                $report = @{ ok = $ok; error = $(if ($ok) { "" } else { "copy to printer failed" }) } | ConvertTo-Json
                Invoke-RestMethod -Uri "$($site.Url)/print-agent/$($job.id)/done" -Method Post `
                                  -Headers $headers -UserAgent $userAgent -ContentType "application/json" -Body $report | Out-Null

                Say ("{0}  [{1}]  order {2}  {3}" -f (Get-Date -Format "HH:mm:ss"), $site.Name, $job.order_number,
                     $(if ($ok) { "printed" } else { "FAILED (is the printer on?)" }))

                if ($ok) { $busy = $true }   # printed one: check again straight away for more
            }
        }
        catch {
            Say ("{0}  [{1}]  {2}" -f (Get-Date -Format "HH:mm:ss"), $site.Name, $_.Exception.Message)
        }
    }

    if (-not $busy) { Start-Sleep -Seconds $IntervalSeconds }
}
