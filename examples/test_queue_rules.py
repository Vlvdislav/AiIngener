import unittest

from queue_rules import select_ids


class SelectionTests(unittest.TestCase):
    def test_closed_does_not_consume_limit(self):
        self.assertEqual(select_ids([("A", "closed"), ("B", "open")], 1), ["B"])

    def test_order_and_cap(self):
        rows = [("Z", "open"), ("A", "open"), ("K", "open")]
        self.assertEqual(select_ids(rows, 2), ["Z", "A"])

    def test_empty(self):
        self.assertEqual(select_ids([], 1), [])

    def test_zero(self):
        self.assertEqual(select_ids([("A", "open")], 0), [])

    def test_exact_status_and_spare_capacity(self):
        rows = [("A", "pending"), ("B", "OPEN"), ("C", "open")]
        self.assertEqual(select_ids(rows, 5), ["C"])

    def test_negative_even_on_empty_input(self):
        with self.assertRaises(ValueError):
            select_ids([], -1)

    def test_wrong_type(self):
        for limit in (True, False, 1.0, "1", None):
            with self.subTest(limit=limit), self.assertRaises(TypeError):
                select_ids([], limit)

    def test_preserves_input(self):
        rows = [("Z", "closed"), ("B", "open"), ("A", "open")]
        before = rows.copy()
        select_ids(rows, 1)
        self.assertEqual(rows, before)
