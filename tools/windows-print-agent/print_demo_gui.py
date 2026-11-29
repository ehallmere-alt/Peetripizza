"""Offline Windows POS-58 test GUI. Never connects to kitchen orders or any network."""
from __future__ import annotations

import sys
import tkinter as tk
from tkinter import messagebox, ttk

from print_demo import demo_receipt, print_raw


class PrintDemoApp:
    def __init__(self, root: tk.Tk) -> None:
        self.root = root
        root.title("Peetri Pizza - POS-58 TEST")
        root.geometry("430x530")
        root.minsize(370, 440)
        self.printer_name = tk.StringVar(value="POS-58")
        self.status = tk.StringVar(value="OFFLINE DEMO - no live orders")
        self.printing = False

        frame = ttk.Frame(root, padding=18)
        frame.pack(fill="both", expand=True)

        ttk.Label(frame, text="PEETRI PIZZA / SMART PRINT", font=("Segoe UI", 15, "bold")).pack(anchor="w")
        ttk.Label(frame, text="TEST ONLY  |  Not connected to the kitchen", foreground="#8a321f").pack(anchor="w", pady=(4, 16))

        printer_row = ttk.Frame(frame)
        printer_row.pack(fill="x", pady=(0, 12))
        ttk.Label(printer_row, text="Windows printer:").pack(side="left")
        ttk.Entry(printer_row, textvariable=self.printer_name).pack(side="left", fill="x", expand=True, padx=(9, 0))

        ttk.Label(frame, text="Receipt preview (58 mm / 32 characters):").pack(anchor="w")
        preview = tk.Text(frame, height=17, width=34, wrap="none", font=("Consolas", 10))
        preview.pack(fill="both", expand=True, pady=(7, 12))
        preview.insert("1.0", demo_receipt()[2:].decode("ascii"))
        preview.config(state="disabled")

        ttk.Button(frame, text="PRINT ONE TEST RECEIPT", command=self.print_one).pack(fill="x", ipady=8)
        ttk.Label(frame, textvariable=self.status, wraplength=385).pack(anchor="w", pady=(12, 0))
        ttk.Label(frame, text="No autostart, polling, real orders or saved customer data.", wraplength=385).pack(anchor="w", pady=(6, 0))

    def print_one(self) -> None:
        if self.printing:
            return
        name = self.printer_name.get().strip()
        if not name:
            messagebox.showerror("Printer missing", "Enter the exact Windows printer queue name.")
            return
        if not messagebox.askyesno(
            "Confirm test print",
            "Send ONE DEMO receipt to Windows printer '%s'?\n\nThis is NOT a real order." % name,
            parent=self.root,
        ):
            return
        self.printing = True
        try:
            print_raw(name, demo_receipt())
            self.status.set("Submitted to Windows spooler. Check whether paper actually came out.")
            messagebox.showinfo(
                "Submitted",
                "Windows accepted a demo print job. Please check physical paper output.",
                parent=self.root,
            )
        except Exception as exc:
            self.status.set("Print submission failed. Printer settings unchanged.")
            messagebox.showerror(
                "Print failed",
                "%s: %s" % (type(exc).__name__, exc),
                parent=self.root,
            )
        finally:
            self.printing = False


def main() -> int:
    if sys.platform != "win32":
        print("This test GUI is intended for Windows only.")
        return 2
    root = tk.Tk()
    PrintDemoApp(root)
    root.mainloop()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
