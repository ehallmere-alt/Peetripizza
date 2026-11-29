"""Pure offline tests; do not access a printer."""
import tempfile
import unittest
from pathlib import Path

from offline_queue_gui import DemoQueue, DEMO, sample_receipt


class DemoQueueTests(unittest.TestCase):
    def test_accept_only_once_even_after_restart(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "demo.sqlite3"
            queue = DemoQueue(path)
            self.assertEqual(queue.status("DEMO-1001"), "new")
            self.assertTrue(queue.accept_once("DEMO-1001"))
            self.assertFalse(queue.accept_once("DEMO-1001"))
            queue.finish("DEMO-1001", True)
            queue.close()
            queue = DemoQueue(path)
            self.assertEqual(queue.status("DEMO-1001"), "submitted")
            self.assertFalse(queue.accept_once("DEMO-1001"))
            queue.close()

    def test_failure_requires_manual_review(self):
        with tempfile.TemporaryDirectory() as tmp:
            queue = DemoQueue(Path(tmp) / "demo.sqlite3")
            self.assertTrue(queue.accept_once("DEMO-1002"))
            queue.finish("DEMO-1002", False, "unknown printer")
            self.assertEqual(queue.status("DEMO-1002"), "needs_review")
            self.assertFalse(queue.accept_once("DEMO-1002"))
            queue.close()

    def test_receipts_are_58mm_safe_ascii(self):
        for order in DEMO:
            data = sample_receipt(order)
            self.assertTrue(data.startswith(bytes((27, 64))))
            body = data[2:].decode("ascii")
            self.assertIn("OFFLINE TEST ONLY", body)
            self.assertTrue(all(len(line) <= 32 for line in body.splitlines()))


if __name__ == "__main__":
    unittest.main()
