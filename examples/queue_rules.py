"""Selection rules for a snapshot of support tickets."""


def select_ids(tickets: list[tuple[str, str]], limit: int) -> list[str]:
    """Return up to limit open IDs in input order. IDs must be unique."""
    if type(limit) is not int:
        raise TypeError("limit must be an integer")
    if limit < 0:
        raise ValueError("limit must be non-negative")

    selected = []
    for ticket_id, status in tickets:
        if len(selected) == limit:
            break
        if status == "open":
            selected.append(ticket_id)
    return selected
