# Peetri Pizza print agent - setup (run once on the kitchen Windows PC, from PowerShell, no admin needed).
# The command comes from the kitchen app: Seaded -> Printer -> "Printimine ilma Chrome'ita" -> "Paigalda arvutisse".
# Installs into %LOCALAPPDATA%\PeetriPrint, starts with Windows (Startup folder), starts now.
# Remove:  & ([scriptblock]::Create((irm '<url>api/print-agent-v1862.php?file=setup'))) -Remove
param([string]$Url = '', [string]$Token = '', [string]$Printer = '', [switch]$Remove)
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$Dir = Join-Path $env:LOCALAPPDATA 'PeetriPrint'
$Lnk = Join-Path ([Environment]::GetFolderPath('Startup')) 'Peetri Pizza printer.lnk'
$Agent = Join-Path $Dir 'agent.ps1'

function Stop-PeetriAgent {
  try {
    Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" -ErrorAction SilentlyContinue |
      Where-Object { $_.CommandLine -like '*PeetriPrint*agent.ps1*' } |
      ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
  } catch {}
}
function Say([string]$m, [string]$c = 'Gray') { Write-Host $m -ForegroundColor $c }

if ($Remove) {
  Stop-PeetriAgent
  Remove-Item $Lnk -Force -ErrorAction SilentlyContinue
  Start-Sleep -Seconds 1
  Remove-Item $Dir -Recurse -Force -ErrorAction SilentlyContinue
  Say 'Peetri Pizza printer: eemaldatud (removed).' 'Green'
  return
}
if ($Url -notmatch '^https://[^\s''"]+/$') { Say 'Vale aadress. Kopeeri kask uuesti rakendusest (Seaded -> Printer).' 'Red'; return }
if ($Token -notmatch '^[a-f0-9]{64}$') { Say 'Vale voti. Kopeeri kask uuesti rakendusest (Seaded -> Printer).' 'Red'; return }

Say 'Peetri Pizza printer: paigaldan...' 'Cyan'
try {
  New-Item -ItemType Directory -Force -Path $Dir | Out-Null
  $wc = New-Object Net.WebClient; $wc.Encoding = [Text.Encoding]::UTF8
  $code = $wc.DownloadString($Url + 'api/print-agent-v1862.php?file=agent')
  if ($code -notmatch 'PeetriPrint1862') { throw 'agent download failed' }
  [scriptblock]::Create($code) | Out-Null

  # Printer: the given one, else POS/58/Xprinter, else the Windows default printer.
  Add-Type -AssemblyName System.Drawing
  $all = @([System.Drawing.Printing.PrinterSettings]::InstalledPrinters)
  if (-not $Printer) {
    $Printer = $all | Where-Object { $_ -match 'POS|58|XP-|Xprinter|Thermal|Receipt|80mm' -and $_ -notmatch 'PDF|XPS|OneNote|Fax' } | Select-Object -First 1
    if (-not $Printer) { $Printer = (New-Object System.Drawing.Printing.PrinterSettings).PrinterName }
  } elseif ($all -notcontains $Printer) { throw ('printer not found: ' + $Printer + '. Printers: ' + ($all -join ', ')) }
  if (-not $Printer) { throw 'no printer in Windows' }

  $browser = @(
    (Join-Path ${env:ProgramFiles(x86)} 'Microsoft\Edge\Application\msedge.exe'),
    (Join-Path $env:ProgramFiles 'Microsoft\Edge\Application\msedge.exe'),
    (Join-Path $env:ProgramFiles 'Google\Chrome\Application\chrome.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'Google\Chrome\Application\chrome.exe'),
    (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe')) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
  if (-not $browser) { throw 'Edge or Chrome not found' }

  # Check the key with the kitchen app before installing.
  $req = [Net.HttpWebRequest]::Create($Url + 'api/print-agent-v1862.php')
  $req.Method = 'POST'; $req.ContentType = 'application/json'; $req.Timeout = 15000
  $req.UserAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PeetriPrintSetup'
  $req.Headers.Add('X-Peetri-Agent', $Token)
  $b = [Text.Encoding]::UTF8.GetBytes('{"action":"hello"}'); $s = $req.GetRequestStream(); $s.Write($b, 0, $b.Length); $s.Close()
  try { $resp = $req.GetResponse() } catch { throw 'the kitchen app did not accept the key (make a new command in Seaded -> Printer)' }
  $sr = New-Object IO.StreamReader($resp.GetResponseStream(), [Text.Encoding]::UTF8); $hello = $sr.ReadToEnd() | ConvertFrom-Json; $sr.Close(); $resp.Close()
  if (-not $hello.ok) { throw 'the kitchen app did not accept the key' }

  Stop-PeetriAgent
  Start-Sleep -Milliseconds 500
  [IO.File]::WriteAllText($Agent, $code, (New-Object Text.UTF8Encoding($true)))
  $cfg = @{ url = $Url; token = $Token; printer = [string]$Printer } | ConvertTo-Json
  [IO.File]::WriteAllText((Join-Path $Dir 'config.json'), $cfg, (New-Object Text.UTF8Encoding($false)))

  $args1 = '-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "' + $Agent + '"'
  $sh = New-Object -ComObject WScript.Shell
  $l = $sh.CreateShortcut($Lnk)
  $l.TargetPath = (Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe')
  $l.Arguments = $args1; $l.WindowStyle = 7; $l.WorkingDirectory = $Dir; $l.Description = 'Peetri Pizza printer'
  $l.Save()
  $log = Join-Path $Dir 'agent.log'
  Remove-Item $log -Force -ErrorAction SilentlyContinue
  Start-Process -FilePath 'powershell.exe' -ArgumentList $args1 -WindowStyle Hidden

  # v18.65: wait and check that the agent really runs and talks to the kitchen app.
  Say 'Kontrollin (15 s)...' 'Cyan'
  Start-Sleep -Seconds 15
  $alive = @(Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*PeetriPrint*agent.ps1*' }).Count -gt 0
  $tail = if (Test-Path $log) { @(Get-Content $log -Tail 6) } else { @() }
  if (-not $alive -or ($tail -match 'fatal|not ready|error:')) {
    Say 'VIGA / ERROR: abiprogramm ei toota. Saada see tekst Claude-ile:' 'Red'
    Say ('PowerShell ' + $PSVersionTable.PSVersion + ', alive=' + $alive) 'Yellow'
    foreach ($t in $tail) { Say $t 'Yellow' }
    return
  }

  Say ''
  Say ('VALMIS / DONE.  Pitseeria: ' + [string]$hello.pizzeria) 'Green'
  Say ('Printer: ' + $Printer) 'Green'
  Say ('Brauser (peidetud): ' + $browser) 'Gray'
  Say 'Nuud vajuta rakenduses kaardil "Prindi" voi tee testprint. Akent ei tule.' 'Green'
  Say ('Teine printer: lisa kasu lopus  -Printer "' + 'NIMI' + '"   Printerid: ' + ($all -join ', ')) 'Gray'
} catch {
  Say ('VIGA / ERROR: ' + $_.Exception.Message) 'Red'
}
