#!/usr/bin/env python3
"""Optimize FSRS parameters from review logs exported by the app.

Reads /srs/review_logs.csv and writes /srs/parameters.json. The container only
runs with the docker compose "optimizer" profile and uses the ./data/srs bind
mount, so no Docker volume is created.
"""
from __future__ import annotations

import csv
import json
import sys
from datetime import datetime, timezone
from pathlib import Path

from fsrs_optimizer import Optimizer

DATA = Path("/srs")
LOGS = DATA / "review_logs.csv"
REVLOG = DATA / "revlog.csv"
OUT = DATA / "parameters.json"
MIN_REVIEWS = int(sys.argv[1]) if len(sys.argv) > 1 else 1000


def load_logs() -> list[dict]:
    if not LOGS.is_file():
        raise SystemExit(f"missing {LOGS}; run php artisan gmtj:srs:export first")

    rows = []
    with LOGS.open(newline="", encoding="utf-8") as handle:
        for row in csv.DictReader(handle):
            reviewed = datetime.fromisoformat(row["reviewed_at"].replace("Z", "+00:00"))
            if reviewed.tzinfo is None:
                reviewed = reviewed.replace(tzinfo=timezone.utc)
            rows.append({**row, "reviewed": reviewed})
    return rows


def write_revlog(rows: list[dict]) -> None:
    with REVLOG.open("w", newline="", encoding="utf-8") as handle:
        writer = csv.writer(handle)
        writer.writerow([
            "review_time",
            "card_id",
            "review_rating",
            "ivl",
            "last_ivl",
            "factor",
            "review_duration",
            "review_state",
        ])

        seen = set()
        for row in sorted(rows, key=lambda item: (item["card_id"], item["reviewed"])):
            key = (row["card_id"], row["reviewed"])
            if key in seen:
                continue
            seen.add(key)
            first = row["state_before"] == "new"
            writer.writerow([
                int(row["reviewed"].timestamp() * 1000),
                int(row["card_id"]),
                int(row["rating"]),
                max(1, int(row["scheduled_days"] or 1)),
                int(row["elapsed_days"] or 0),
                0,
                int(row["duration_ms"] or 0),
                0 if first else 2,
            ])


def main() -> int:
    rows = load_logs()

    if len(rows) < MIN_REVIEWS:
        OUT.write_text(json.dumps({"error": "insufficient_reviews", "reviews": len(rows), "minimum": MIN_REVIEWS}))
        print(f"only {len(rows)} reviews; need {MIN_REVIEWS}")
        return 2

    write_revlog(rows)

    optimizer = Optimizer(enable_short_term=True)
    optimizer.create_time_series("UTC", "2006-01-01", 4, analysis=False)
    optimizer.define_model()
    optimizer.initialize_parameters(verbose=False)
    optimizer.train(verbose=False)

    parameters = [round(float(value), 4) for value in optimizer.w]

    if len(parameters) != 21:
        OUT.write_text(json.dumps({"error": "unexpected_parameter_count", "count": len(parameters)}))
        return 4

    loss_before = None
    loss_after = None
    try:
        loss_before, loss_after = optimizer.evaluate(save_to_file=False)
        loss_before = float(loss_before)
        loss_after = float(loss_after)
    except Exception:
        pass

    OUT.write_text(
        json.dumps(
            {
                "parameters": parameters,
                "log_loss_before": loss_before,
                "log_loss_after": loss_after,
                "reviews_used": len(rows),
                "generated_at": datetime.now(timezone.utc).isoformat(),
                "engine": "fsrs-optimizer",
            },
            indent=2,
        )
    )
    print(f"wrote {OUT} from {len(rows)} reviews")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
