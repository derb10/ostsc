# OSTSC Library - Start Tunnel
# Run this script to expose your local site online

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  OSTSC Library - Online Tunnel" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

$proc = Start-Process -FilePath "ssh" -ArgumentList "-o StrictHostKeyChecking=no -R 80:localhost:80 localhost.run" -NoNewWindow -PassThru -RedirectStandardOutput tunnel.log -RedirectStandardError tunnel_err.log

Write-Host "Connecting to localhost.run..." -ForegroundColor Yellow
Start-Sleep -Seconds 5

# Try to read the output
if (Test-Path tunnel.log) {
    $output = Get-Content tunnel.log -Raw
    if ($output -match "https?://[a-z0-9-]+\.lhr\.life") {
        $url = $matches[0]
        Write-Host ""
        Write-Host "============================================" -ForegroundColor Green
        Write-Host "  YOUR SITE IS LIVE!" -ForegroundColor Green
        Write-Host "============================================" -ForegroundColor Green
        Write-Host ""
        Write-Host "URL: $url" -ForegroundColor Cyan
        Write-Host ""
        Write-Host "Login: derefilansi@gmail.com" -ForegroundColor White
        Write-Host "Pass:  SDN@IoT2923" -ForegroundColor White
        Write-Host ""
        Write-Host "Press Ctrl+C to stop tunnel" -ForegroundColor Yellow
    } else {
        Write-Host "Waiting for URL..." -ForegroundColor Yellow
        Start-Sleep -Seconds 5
        $output = Get-Content tunnel.log -Raw
        if ($output -match "https?://[a-z0-9-]+\.lhr\.life") {
            $url = $matches[0]
            Write-Host ""
            Write-Host "============================================" -ForegroundColor Green
            Write-Host "  YOUR SITE IS LIVE!" -ForegroundColor Green
            Write-Host "============================================" -ForegroundColor Green
            Write-Host ""
            Write-Host "URL: $url" -ForegroundColor Cyan
        } else {
            Write-Host "Could not get URL. Output:" -ForegroundColor Red
            Write-Host $output
        }
    }
}

# Keep running
Write-Host ""
Write-Host "Tunnel running... Keep this window open." -ForegroundColor Yellow
Start-Sleep -Seconds 3600
