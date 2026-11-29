"""Pure unit tests: no printer access and no network."""
import unittest
from print_demo import demo_receipt


class ReceiptTests(unittest.TestCase):
    def test_escpos_prefix(self):
        self.assertTrue(demo_receipt().startswith(bytes((27, 64))))

    def test_no_customer_or_live_order(self):
        content = demo_receipt().decode("ascii")
        self.assertIn("TEST ONLY", content)
        self.assertIn("NO LIVE ORDER", content)
        self.assertNotIn("customerPhone", content)

    def test_printable_width(self):
        body = demo_receipt()[2:].decode("ascii")
        self.assertTrue(all(len(line) <= 32 for line in body.splitlines()))


if __name__ == "__main__":
    unittest.main()
