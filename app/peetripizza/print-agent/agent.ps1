# Peetri Pizza print agent - prints kitchen tickets on the Windows printer with no Chrome and no print dialog.
# Installed by setup.ps1 into %LOCALAPPDATA%\PeetriPrint and started hidden from the Startup folder.
# Every 2 s it asks the kitchen app (api/print-agent-v1862.php) for the next ticket, draws the ticket HTML with
# Edge/Chrome in headless mode (hidden, own profile) and sends the picture to the Windows printer.
# Ticket files are deleted right after printing. The log never contains ticket content. ASCII only (PowerShell 5.1).
$ErrorActionPreference = 'Stop'
$AgentVersion = '18.67.0'
$Dir = Join-Path $env:LOCALAPPDATA 'PeetriPrint'
$LogFile = Join-Path $Dir 'agent.log'
$Work = Join-Path $Dir 'work'

function Log([string]$m) {
  try {
    if ((Test-Path $LogFile) -and (Get-Item $LogFile).Length -gt 1MB) { Move-Item $LogFile ($LogFile + '.1') -Force }
    Add-Content -Path $LogFile -Value ((Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + ' ' + $m) -Encoding ASCII
  } catch {}
}

# v18.65: anything that stops the agent is written to agent.log (setup shows it).
trap { Log ('fatal: ' + $_.Exception.Message + ' @' + $_.InvocationInfo.ScriptLineNumber); break }
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$mutex = New-Object System.Threading.Mutex($false, 'Local\PeetriPrintAgent')
$got = $false
try { $got = $mutex.WaitOne(20000) } catch [System.Threading.AbandonedMutexException] { $got = $true }
if (-not $got) { exit }

$cfg = Get-Content (Join-Path $Dir 'config.json') -Raw | ConvertFrom-Json
$Base = ([string]$cfg.url).TrimEnd('/') + '/'
$Api = $Base + 'api/print-agent-v1862.php'
$Token = [string]$cfg.token
New-Item -ItemType Directory -Force -Path $Work | Out-Null

Add-Type -AssemblyName System.Drawing
Add-Type -ReferencedAssemblies System.Drawing -TypeDefinition @'
using System;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.Drawing.Imaging;
using System.Drawing.Printing;
using System.Runtime.InteropServices;
public static class PeetriPrint1862 {
  public static double PrintableMm(string printer) {
    var ps = new PrinterSettings();
    if (!String.IsNullOrEmpty(printer)) ps.PrinterName = printer;
    if (!ps.IsValid) throw new Exception("printer not found: " + printer);
    return ps.DefaultPageSettings.PrintableArea.Width / 100.0 * 25.4;
  }
  static Bitmap Load(string path, int maxW) {
    using (var src = new Bitmap(path)) {
      int w = (maxW > 0 && maxW < src.Width) ? maxW : src.Width, h = src.Height;
      var bd = src.LockBits(new Rectangle(0, 0, w, h), ImageLockMode.ReadOnly, PixelFormat.Format32bppArgb);
      int stride = bd.Stride; byte[] buf = new byte[stride * h];
      Marshal.Copy(bd.Scan0, buf, 0, buf.Length); src.UnlockBits(bd);
      int last = -1;
      for (int y = h - 1; y >= 0 && last < 0; y--) {
        int o = y * stride;
        for (int x = 0; x < w; x++) { int i = o + x * 4; if (buf[i] + buf[i + 1] + buf[i + 2] < 600) { last = y; break; } }
      }
      if (last < 0) throw new Exception("empty ticket picture");
      return src.Clone(new Rectangle(0, 0, w, Math.Min(h, last + 1 + 24)), PixelFormat.Format32bppArgb);
    }
  }
  static void Threshold(Bitmap b) {
    var bd = b.LockBits(new Rectangle(0, 0, b.Width, b.Height), ImageLockMode.ReadWrite, PixelFormat.Format32bppArgb);
    int n = bd.Stride * b.Height; byte[] buf = new byte[n];
    Marshal.Copy(bd.Scan0, buf, 0, n);
    for (int i = 0; i + 3 < n; i += 4) { byte v = (byte)((buf[i] * 114 + buf[i + 1] * 587 + buf[i + 2] * 299) / 1000 < 165 ? 0 : 255); buf[i] = v; buf[i + 1] = v; buf[i + 2] = v; buf[i + 3] = 255; }
    Marshal.Copy(buf, 0, bd.Scan0, n); b.UnlockBits(bd);
  }
  public static string Print(string pngPath, string printer, double widthMm, string docName, int cropPx) {
    Bitmap img = Load(pngPath, cropPx);
    try {
      var doc = new PrintDocument();
      doc.DocumentName = docName;
      doc.PrintController = new StandardPrintController();
      if (!String.IsNullOrEmpty(printer)) doc.PrinterSettings.PrinterName = printer;
      if (!doc.PrinterSettings.IsValid) throw new Exception("printer not found: " + printer);
      int offset = 0;
      doc.PrintPage += delegate(object s, PrintPageEventArgs e) {
        float dpiX = e.Graphics.DpiX, dpiY = e.Graphics.DpiY;
        RectangleF pa = e.PageSettings.PrintableArea;
        double wIn = widthMm > 0 ? widthMm / 25.4 : pa.Width / 100.0;
        int wDots = Math.Max(1, (int)Math.Round(wIn * dpiX));
        double scale = (double)wDots / img.Width;
        int pageDots = Math.Max(1, (int)Math.Floor(pa.Height / 100.0 * dpiY));
        int rows = Math.Min(Math.Max(1, (int)Math.Floor(pageDots / scale)), img.Height - offset);
        int hDots = Math.Max(1, (int)Math.Round(rows * scale));
        using (var part = new Bitmap(wDots, hDots, PixelFormat.Format32bppArgb)) {
          part.SetResolution(dpiX, dpiY);
          using (var g = Graphics.FromImage(part)) {
            g.Clear(Color.White);
            g.InterpolationMode = InterpolationMode.HighQualityBicubic;
            g.PixelOffsetMode = PixelOffsetMode.HighQuality;
            g.DrawImage(img, new Rectangle(0, 0, wDots, hDots), new Rectangle(0, offset, img.Width, rows), GraphicsUnit.Pixel);
          }
          Threshold(part);
          e.Graphics.InterpolationMode = InterpolationMode.NearestNeighbor;
          e.Graphics.PixelOffsetMode = PixelOffsetMode.Half;
          e.Graphics.DrawImage(part, new RectangleF(0f, 0f, (float)(wDots / dpiX * 100.0), (float)(hDots / dpiY * 100.0)));
        }
        offset += rows;
        e.HasMorePages = offset < img.Height;
      };
      doc.Print();
      return doc.PrinterSettings.PrinterName;
    } finally { img.Dispose(); }
  }
}
'@

function Find-Browser {
  $c = @(
    (Join-Path ${env:ProgramFiles(x86)} 'Microsoft\Edge\Application\msedge.exe'),
    (Join-Path $env:ProgramFiles 'Microsoft\Edge\Application\msedge.exe'),
    (Join-Path $env:ProgramFiles 'Google\Chrome\Application\chrome.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'Google\Chrome\Application\chrome.exe'),
    (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe'))
  if ($cfg.browser) { $c = @([string]$cfg.browser) + $c }
  foreach ($p in $c) { if ($p -and (Test-Path $p)) { return $p } }
  throw 'Edge/Chrome not found'
}

function Resolve-Printer {
  $all = @([System.Drawing.Printing.PrinterSettings]::InstalledPrinters)
  if ($cfg.printer -and ($all -contains [string]$cfg.printer)) { return [string]$cfg.printer }
  $hit = $all | Where-Object { $_ -match 'POS|58|XP-|Xprinter|Thermal|Receipt|80mm' -and $_ -notmatch 'PDF|XPS|OneNote|Fax' } | Select-Object -First 1
  if ($hit) { return [string]$hit }
  return (New-Object System.Drawing.Printing.PrinterSettings).PrinterName
}

function Call($body) {
  $bytes = [Text.Encoding]::UTF8.GetBytes(($body | ConvertTo-Json -Compress))
  $req = [Net.HttpWebRequest]::Create($Api)
  $req.Method = 'POST'; $req.ContentType = 'application/json; charset=utf-8'; $req.Accept = 'application/json'
  $req.Timeout = 15000; $req.ReadWriteTimeout = 15000
  $req.UserAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PeetriPrintAgent/' + $AgentVersion
  $req.Headers.Add('X-Peetri-Agent', $Token)
  $s = $req.GetRequestStream(); $s.Write($bytes, 0, $bytes.Length); $s.Close()
  try { $resp = $req.GetResponse() } catch {
    $we = $_.Exception; while ($we -and -not ($we -is [System.Net.WebException])) { $we = $we.InnerException }
    if ($we -and $we.Response) { $resp = $we.Response } else { throw }
  }
  $sr = New-Object IO.StreamReader($resp.GetResponseStream(), [Text.Encoding]::UTF8)
  $txt = $sr.ReadToEnd(); $sr.Close(); $code = [int]$resp.StatusCode; $resp.Close()
  $j = $null; try { $j = $txt | ConvertFrom-Json } catch {}
  if ($code -ge 400 -or -not $j -or -not $j.ok) { $e = if ($j) { [string]$j.error } else { 'bad answer' }; throw ('server ' + $code + ' ' + $e) }
  return $j
}

function Render([string]$html, [double]$widthMm) {
  # v18.67: the browser window is wide (Edge keeps a minimum window width, a 181 px window was laid out ~500 px wide and the
  # ticket came out cut on the right); the page itself is made exactly as wide as the paper and the picture is cropped to it.
  $cssPx = [int][Math]::Round($widthMm / 25.4 * 96)
  $override = '<style>html,body{margin:0!important;padding:0!important;background:#fff!important;width:' + $cssPx + 'px!important;min-width:0!important;overflow:hidden!important}main{width:100%!important;max-width:none!important;margin:0!important;padding:0 0 2mm!important;box-shadow:none!important;background:#fff!important}</style>'
  $html = ([regex]'(?i)<head>').Replace($html, '<head><base href="' + $Base + '">', 1)
  $html = ([regex]'(?i)</head>').Replace($html, $override + '</head>', 1)
  $id = [guid]::NewGuid().ToString('N')
  $htmlPath = Join-Path $Work ($id + '.html'); $png = Join-Path $Work ($id + '.png')
  [IO.File]::WriteAllText($htmlPath, $html, (New-Object Text.UTF8Encoding($false)))
  $prof = Join-Path $Dir 'browser'
  $bargs = '--headless=new --disable-gpu --hide-scrollbars --no-first-run --no-default-browser-check --disable-extensions --disable-sync ' +
          '--force-device-scale-factor=3 --virtual-time-budget=4000 --window-size=900,2500 ' +
          '"--user-data-dir=' + $prof + '" "--screenshot=' + $png + '" "' + ([Uri]$htmlPath).AbsoluteUri + '"'
  $psi = New-Object Diagnostics.ProcessStartInfo
  $psi.FileName = $script:Browser; $psi.Arguments = $bargs; $psi.UseShellExecute = $false; $psi.CreateNoWindow = $true
  $psi.RedirectStandardError = $true; $psi.RedirectStandardOutput = $true
  $p = [Diagnostics.Process]::Start($psi)
  $p.StandardOutput.ReadToEndAsync() | Out-Null; $p.StandardError.ReadToEndAsync() | Out-Null
  if (-not $p.WaitForExit(45000)) { try { $p.Kill() } catch {}; Remove-Item $htmlPath -Force -ErrorAction SilentlyContinue; throw 'browser timeout' }
  Remove-Item $htmlPath -Force -ErrorAction SilentlyContinue
  if (-not (Test-Path $png)) { throw 'browser made no picture' }
  return $png
}

function Print-Job($job) {
  $width = if ($cfg.widthMm -and [double]$cfg.widthMm -gt 0) { [double]$cfg.widthMm } else { [PeetriPrint1862]::PrintableMm($script:Printer) }
  if ($width -lt 30 -or $width -gt 90) { $width = 48 }
  $png = Render ([string]$job.html) $width
  $crop = [int][Math]::Round($width / 25.4 * 96) * 3
  try { [PeetriPrint1862]::Print($png, $script:Printer, $(if ($cfg.widthMm) { [double]$cfg.widthMm } else { 0 }), 'Peetri ' + [string]$job.number, $crop) | Out-Null }
  finally { Remove-Item $png -Force -ErrorAction SilentlyContinue }
}

function Self-Update([string]$want) {
  try {
    $wc = New-Object Net.WebClient; $wc.Encoding = [Text.Encoding]::UTF8
    $new = $wc.DownloadString($Base + 'api/print-agent-v1862.php?file=agent')
    if ($new -notmatch ("AgentVersion = '" + [regex]::Escape($want) + "'")) { return }
    [scriptblock]::Create($new) | Out-Null
    $me = Join-Path $Dir 'agent.ps1'
    [IO.File]::WriteAllText($me, $new, (New-Object Text.UTF8Encoding($true)))
    Log ('updated to ' + $want)
    $mutex.ReleaseMutex()
    Start-Process -FilePath 'powershell.exe' -ArgumentList ('-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "' + $me + '"') -WindowStyle Hidden
    exit
  } catch { Log ('update failed: ' + $_.Exception.Message) }
}

Get-ChildItem $Work -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
$script:Printer = ''; $script:Browser = ''
Log ('start ' + $AgentVersion)
$lastUpdateTry = [datetime]::MinValue
$lastSetupErr = ''

while ($true) {
  $pause = 2
  try {
    if (-not $script:Browser -or -not $script:Printer) {
      # Not ready to print: do not ask for tickets, so the kitchen keeps printing the old way (Chrome).
      try { $script:Printer = Resolve-Printer; $script:Browser = Find-Browser; Log ('printer=' + $script:Printer + ' browser=' + $script:Browser) }
      catch { $m = $_.Exception.Message; if ($m -ne $lastSetupErr) { Log ('not ready: ' + $m); $lastSetupErr = $m }; $script:Browser = ''; Start-Sleep -Seconds 30; continue }
      if (-not $script:Printer) { if ($lastSetupErr -ne 'no printer') { Log 'not ready: no printer'; $lastSetupErr = 'no printer' }; Start-Sleep -Seconds 30; continue }
    }
    $r = Call @{ action = 'next'; printer = $script:Printer; ver = $AgentVersion }
    if ($r.agent_version -and [string]$r.agent_version -ne $AgentVersion -and ((Get-Date) - $lastUpdateTry).TotalMinutes -gt 60) {
      $lastUpdateTry = Get-Date; Self-Update ([string]$r.agent_version)
    }
    if ($r.job) {
      $ok = $false; $err = ''
      try { Print-Job $r.job; $ok = $true; Log ('printed ' + [string]$r.job.kind) }
      catch { $err = $_.Exception.Message; if ($err.Length -gt 150) { $err = $err.Substring(0, 150) }; Log ('print failed: ' + $err) }
      $t0 = Get-Date
      while ($true) {
        try { Call @{ action = 'done'; job = [string]$r.job.id; printed = $ok; error = $err; printer = $script:Printer; ver = $AgentVersion } | Out-Null; break }
        catch { if ($_.Exception.Message -match 'not_found|invalid_job' -or ((Get-Date) - $t0).TotalSeconds -gt 60) { break }; Start-Sleep -Seconds 5 }
      }
      $pause = 1
    }
  } catch {
    $m = $_.Exception.Message
    Log ('error: ' + $m)
    $pause = if ($m -match 'bad_token') { 120 } else { 10 }
  }
  Start-Sleep -Seconds $pause
}
