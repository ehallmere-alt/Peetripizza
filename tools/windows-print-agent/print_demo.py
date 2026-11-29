"""Standalone Windows POS-58 demo: no real orders, no network or autostart."""
from __future__ import annotations
import argparse
import ctypes
import sys
from ctypes import wintypes


def demo_receipt() -> bytes:
    # ASCII only: dependable on ESC/POS devices regardless of code page.
    lines = [
        "================================",
        "         PEETRI PIZZA",
        "           TEST ONLY",
        "================================",
        "ORDER: DEMO-0001",
        "SOURCE: LOCAL TEST",
        "",
        "1 x MARGHERITA",
        "    LARGE / THIN CRUST",
        "",
        "NO LIVE ORDER",
        "NO CUSTOMER INFORMATION",
        "================================",
        "PRINT AGENT TEST",
        "",
        "",
        "",
    ]
    if any(len(line) > 32 for line in lines):
        raise ValueError("Receipt exceeds 58mm paper width")
    return bytes((27, 64)) + (chr(10).join(lines) + chr(10)).encode("ascii")


class DOC_INFO_1W(ctypes.Structure):
    _fields_ = [
        ("pDocName", wintypes.LPWSTR),
        ("pOutputFile", wintypes.LPWSTR),
        ("pDatatype", wintypes.LPWSTR),
    ]


def print_raw(printer_name: str, data: bytes) -> None:
    if sys.platform != "win32":
        raise RuntimeError("Physical printing requires Windows")
    spooler = ctypes.WinDLL("winspool.drv", use_last_error=True)
    handle = wintypes.HANDLE()
    spooler.OpenPrinterW.argtypes = (wintypes.LPWSTR, ctypes.POINTER(wintypes.HANDLE), wintypes.LPVOID)
    spooler.OpenPrinterW.restype = wintypes.BOOL
    spooler.StartDocPrinterW.argtypes = (wintypes.HANDLE, wintypes.DWORD, ctypes.POINTER(DOC_INFO_1W))
    spooler.StartDocPrinterW.restype = wintypes.DWORD
    spooler.StartPagePrinter.argtypes = (wintypes.HANDLE,)
    spooler.StartPagePrinter.restype = wintypes.BOOL
    spooler.WritePrinter.argtypes = (wintypes.HANDLE, wintypes.LPVOID, wintypes.DWORD, ctypes.POINTER(wintypes.DWORD))
    spooler.WritePrinter.restype = wintypes.BOOL
    spooler.EndPagePrinter.argtypes = (wintypes.HANDLE,)
    spooler.EndDocPrinter.argtypes = (wintypes.HANDLE,)
    spooler.ClosePrinter.argtypes = (wintypes.HANDLE,)
    if not spooler.OpenPrinterW(printer_name, ctypes.byref(handle), None):
        raise ctypes.WinError(ctypes.get_last_error())
    started_doc = False
    started_page = False
    try:
        info = DOC_INFO_1W("Peetri Pizza - DEMO ONLY", None, "RAW")
        if not spooler.StartDocPrinterW(handle, 1, ctypes.byref(info)):
            raise ctypes.WinError(ctypes.get_last_error())
        started_doc = True
        if not spooler.StartPagePrinter(handle):
            raise ctypes.WinError(ctypes.get_last_error())
        started_page = True
        buffer = ctypes.create_string_buffer(data)
        written = wintypes.DWORD()
        if not spooler.WritePrinter(handle, buffer, len(data), ctypes.byref(written)):
            raise ctypes.WinError(ctypes.get_last_error())
        if written.value != len(data):
            raise IOError(f"Partial spooler write: {written.value}/{len(data)}")
    finally:
        if started_page:
            spooler.EndPagePrinter(handle)
        if started_doc:
            spooler.EndDocPrinter(handle)
        spooler.ClosePrinter(handle)


def main() -> int:
    parser = argparse.ArgumentParser(description="Peetri Pizza POS-58 offline demo")
    parser.add_argument("--printer", default="POS-58", help="Windows printer queue name")
    parser.add_argument("--print-demo", action="store_true", help="Actually submit ONE demo receipt")
    args = parser.parse_args()
    data = demo_receipt()
    if not args.print_demo:
        print("SAFE PREVIEW: one demo receipt; physical printing disabled.")
        print(data.decode("ascii", errors="replace"))
        return 0
    print_raw(args.printer, data)
    print("Demo receipt was submitted to Windows spooler (physical output not verified).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
