"""Offline demonstration of the ACCEPT -> POS-58 print flow. No live orders or network."""
from __future__ import annotations

import os
import sqlite3
import sys
import tkinter as tk
from pathlib import Path
from tkinter import messagebox, ttk

from print_demo import print_raw

DEMO = (
    ("DEMO-1001", "MARGHERITA", "LARGE", 1),
    ("DEMO-1002", "PEPPERONI", "SMALL", 2),
    ("DEMO-1003", "HAWAII", "LARGE", 1),
)


def sample_receipt(order: tuple[str, str, str, int]) -> bytes:
    oid, product, size, qty = order
    lines = [
        "================================",
        "         PEETRI PIZZA",
        "       OFFLINE TEST ONLY",
        "================================",
        "ORDER " + oid,
        "",
        f"{qty} x {product}",
        size,
        "",
        "ACCEPTED - DEMO",
        "NO REAL CUSTOMER DATA",
        "================================",
        "",
        "",
    ]
    if any(len(line) > 32 for line in lines):
        raise ValueError("Text longer than 58mm/32 chars")
    return bytes((27, 64)) + ("\n".join(lines) + "\n").encode("ascii")


def default_db() -> Path:
    root = Path(os.environ.get("LOCALAPPDATA") or (Path.home() / ".local" / "share"))
    return root / "PeetriPizzaPrintDemo" / "offline-demo.sqlite3"


class DemoQueue:
    def __init__(self, path: Path):
        path.parent.mkdir(parents=True, exist_ok=True)
        self.db = sqlite3.connect(str(path))
        self.db.execute(
            "CREATE TABLE IF NOT EXISTS jobs ("
            "id TEXT PRIMARY KEY, status TEXT NOT NULL, "
            "accepted_at TEXT, spooler_at TEXT, error TEXT)"
        )
        self.db.commit()

    def status(self, oid: str) -> str:
        row = self.db.execute("SELECT status FROM jobs WHERE id=?", (oid,)).fetchone()
        return row[0] if row else "new"

    def accept_once(self, oid: str) -> bool:
        # Persist claim BEFORE calling Windows spooler: no accidental repeat on restart.
        with self.db:
            cur = self.db.execute(
                "INSERT OR IGNORE INTO jobs(id,status,accepted_at) "
                "VALUES (?, 'printing', strftime('%Y-%m-%dT%H:%M:%fZ','now'))",
                (oid,),
            )
        return cur.rowcount == 1

    def finish(self, oid: str, success: bool, error: str = "") -> None:
        with self.db:
            self.db.execute(
                "UPDATE jobs SET status=?, spooler_at="
                "CASE WHEN ? THEN strftime('%Y-%m-%dT%H:%M:%fZ','now') ELSE NULL END, "
                "error=? WHERE id=? AND status='printing'",
                ("submitted" if success else "needs_review", int(success), error[:400], oid),
            )

    def close(self) -> None:
        self.db.close()


class QueueApp:
    def __init__(self, root: tk.Tk):
        self.root = root
        self.queue = DemoQueue(default_db())
        self.printer = tk.StringVar(value="POS-58")
        self.print_enabled = tk.BooleanVar(value=False)
        self.notice = tk.StringVar(value="Offline test mode. No live orders.")
        root.title("Peetri Pizza - DEMO PRINT QUEUE")
        root.geometry("540x495")
        root.protocol("WM_DELETE_WINDOW", self.close)

        frame = ttk.Frame(root, padding=18)
        frame.pack(fill="both", expand=True)
        ttk.Label(frame, text="PEETRI PIZZA / DEMO QUEUE", font=("Segoe UI", 17, "bold")).pack(anchor="w")
        ttk.Label(frame, text="OFFLINE TEST - NO LIVE ORDERS", foreground="#aa3322").pack(anchor="w", pady=(4, 12))
        row = ttk.Frame(frame)
        row.pack(fill="x")
        ttk.Label(row, text="Printer name:").pack(side="left")
        ttk.Entry(row, textvariable=self.printer).pack(side="left", fill="x", expand=True, padx=(8, 0))
        ttk.Checkbutton(
            frame,
            text="Enable physical test printing (OFF by default)",
            variable=self.print_enabled,
            command=self.toggle_printing,
        ).pack(anchor="w", pady=(13, 15))
        ttk.Label(frame, text="Test orders (accept once per order):").pack(anchor="w")

        self.list_frame = ttk.Frame(frame)
        self.list_frame.pack(fill="x", pady=(8, 10))
        self.render()
        ttk.Label(frame, textvariable=self.notice, wraplength=490).pack(anchor="w", pady=(8, 0))
        ttk.Label(
            frame,
            text="Accepted jobs remain recorded after restart. Failed/uncertain jobs "
                 "are never printed again automatically. No live orders, API or network.",
            wraplength=490,
        ).pack(anchor="w", pady=(10, 0))

    def toggle_printing(self):
        if self.print_enabled.get():
            if not messagebox.askyesno(
                "Enable test printing",
                "Enable immediate physical printing of offline DEMO orders "
                "after clicking 'Võta vastu'?\n\n"
                "No Windows print dialog will appear. This does NOT connect to real orders.",
                parent=self.root,
            ):
                self.print_enabled.set(False)

    def render(self):
        for child in self.list_frame.winfo_children():
            child.destroy()
        for order in DEMO:
            oid, product, size, qty = order
            row = ttk.Frame(self.list_frame)
            row.pack(fill="x", pady=7)
            state = self.queue.status(oid)
            ttk.Label(row, text=f"{oid}  |  {qty}x {product} {size}", width=36).pack(side="left")
            if state == "new":
                ttk.Button(row, text="Võta vastu", command=lambda o=order: self.accept(o)).pack(side="right")
            else:
                ttk.Label(row, text=state.upper()).pack(side="right")

    def accept(self, order):
        if not self.print_enabled.get():
            self.notice.set("Preview only. To print, explicitly enable physical test printing.")
            return
        name = self.printer.get().strip()
        if not name:
            messagebox.showerror("Printer", "Enter Windows printer name.", parent=self.root)
            return
        oid = order[0]
        if not self.queue.accept_once(oid):
            self.notice.set("Order already accepted; duplicate print prevented.")
            self.render()
            return
        self.render()
        try:
            print_raw(name, sample_receipt(order))
            self.queue.finish(oid, True)
            self.notice.set(f"{oid}: sent to Windows spooler. Check physical output.")
        except Exception as exc:
            # Spooler errors may be ambiguous. Operator review required before any retry.
            self.queue.finish(oid, False, f"{type(exc).__name__}: {exc}")
            self.notice.set(f"{oid}: printing uncertain/failed. No automatic retry.")
            messagebox.showerror("Review printer", str(exc), parent=self.root)
        self.render()

    def close(self):
        self.queue.close()
        self.root.destroy()


def main():
    if sys.platform != "win32":
        print("This offline print demo is intended for Windows.")
        return 2
    root = tk.Tk()
    QueueApp(root)
    root.mainloop()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
