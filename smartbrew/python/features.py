"""Shared feature builder for SmartBrew training and live scoring."""
from __future__ import annotations

import math
from datetime import datetime

CATEGORIES = [
    "Espresso",
    "Americano",
    "Latte",
    "Cappuccino",
    "Mocha",
    "Cold Brew",
    "Frappé",
    "Tea & cocoa",
    "Bakery",
]
MILKS = ["dairy", "oat", "almond", "soy", "none"]
SWEET = {"none": 0, "low": 1, "medium": 2, "high": 3}


def feature_vector(history: list[dict], prefs: dict, when: datetime) -> list[float]:
    """Build a fixed-length vector using only orders that already happened."""
    counts = {name: 0 for name in CATEGORIES}
    iced = 0
    drinks = 0
    product_counts: dict[int, int] = {}
    last_category = 0
    previous = None
    for row in history:
        category = row.get("category") or "Espresso"
        if category in counts:
            counts[category] += 1
            last_category = CATEGORIES.index(category)
        if row.get("temperature") == "iced":
            iced += 1
        if category != "Bakery":
            drinks += 1
        product_counts[int(row["product_id"])] = product_counts.get(int(row["product_id"]), 0) + 1
        previous = row.get("created_at")
    total = max(1, len(history))
    temp = prefs.get("temperature") or "either"
    temp_value = 0.0 if temp == "hot" else 1.0 if temp == "iced" else 0.5
    milk = prefs.get("milk") or "dairy"
    days = 0.0
    if previous is not None:
        if not isinstance(previous, datetime):
            previous = datetime.fromisoformat(str(previous))
        days = min(30.0, max(0.0, (when - previous).total_seconds() / 86400))
    vector = [
        when.hour / 23,
        when.weekday() / 6,
        temp_value,
        SWEET.get(prefs.get("sweetness") or "medium", 2) / 3,
    ]
    vector.extend(1.0 if milk == name else 0.0 for name in MILKS)
    vector.append(math.log1p(len(history)) / math.log1p(80))
    vector.append(days / 30)
    vector.extend(counts[name] / total for name in CATEGORIES)
    vector.append((iced / drinks) if drinks else 0.0)
    vector.append(last_category / 8)
    return vector


def explanation_codes(product: dict, prefs: dict, history: list[dict], when: datetime) -> list[str]:
    codes = []
    if len(history) < 3:
        codes.append("COLD_START")
    if prefs.get("category") and prefs.get("category") == product.get("category"):
        codes.append("MATCHES_CATEGORY")
    temps = [part for part in str(product.get("temperatures") or "").split(",") if part]
    pref = prefs.get("temperature") or "either"
    if temps and (pref == "either" or pref in temps):
        codes.append("MATCHES_TEMPERATURE")
    sweet = prefs.get("sweetness")
    if sweet == "high" and product.get("category") in {"Frappé", "Mocha", "Tea & cocoa"}:
        codes.append("MATCHES_SWEETNESS")
    if sweet == "none" and product.get("category") in {"Espresso", "Americano", "Cold Brew"}:
        codes.append("MATCHES_SWEETNESS")
    freq = sum(1 for row in history if int(row["product_id"]) == int(product["id"]))
    if freq >= 2:
        codes.append("FREQUENT_CHOICE")
    if history and int(history[-1]["product_id"]) == int(product["id"]):
        codes.append("RECENT_REPEAT")
    hours = []
    for row in history:
        created = row.get("created_at")
        if isinstance(created, datetime):
            hours.append(created.hour)
    if hours:
        typical = max(set(hours), key=hours.count)
        if abs(typical - when.hour) <= 2:
            codes.append("TIME_OF_DAY")
    if not codes:
        codes.append("POPULAR_NOW")
    return codes


def baseline_rank(products: list[dict], history: list[dict], prefs: dict, popularity: dict[int, int], when: datetime) -> list[dict]:
    maximum = max(popularity.values(), default=1) or 1
    ranked = []
    for product in products:
        if int(product.get("is_available", 1)) != 1:
            continue
        codes = explanation_codes(product, prefs, history, when)
        freq = sum(1 for row in history if int(row["product_id"]) == int(product["id"]))
        score = (popularity.get(int(product["id"]), 0) / maximum) * 0.35
        if "MATCHES_CATEGORY" in codes:
            score += 0.28
        if "MATCHES_TEMPERATURE" in codes:
            score += 0.12
        if "MATCHES_SWEETNESS" in codes:
            score += 0.1
        if freq:
            score += min(0.3, freq / 12)
        if "TIME_OF_DAY" in codes:
            score += 0.08
        ranked.append({
            "product_id": int(product["id"]),
            "score": round(min(score, 0.99), 4),
            "explanation_codes": codes,
        })
    ranked.sort(key=lambda row: row["score"], reverse=True)
    return ranked[:3]
