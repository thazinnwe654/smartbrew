"""Train the SmartBrew next-drink model from the local MySQL history."""
from __future__ import annotations

import json
from collections import defaultdict
from datetime import datetime
from pathlib import Path

import joblib
import pandas as pd
import pymysql
from sklearn.ensemble import RandomForestClassifier

from features import CATEGORIES, baseline_rank, feature_vector

ROOT = Path(__file__).resolve().parents[1]
SETTINGS = json.loads((ROOT / "config" / "settings.json").read_text(encoding="utf-8"))
MODEL_PATH = ROOT / "storage" / "models" / "smartbrew_model.joblib"
VERSION = "sb-rf-1.0.0"


def connect():
    db = SETTINGS["db"]
    return pymysql.connect(
        host=db["host"],
        port=int(db["port"]),
        user=db["user"],
        password=db["pass"],
        database=db["name"],
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
    )


def load_rows(conn):
    with conn.cursor() as cur:
        cur.execute(
            """
            SELECT o.id AS order_id, o.customer_id, o.created_at,
                   oi.product_id, oi.temperature, oi.sweetness, oi.milk,
                   p.category, p.name, p.temperatures, p.is_available, p.id,
                   cp.category AS pref_category, cp.temperature AS pref_temp,
                   cp.sweetness AS pref_sweet, cp.milk AS pref_milk
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            JOIN products p ON p.id = oi.product_id
            JOIN customer_preferences cp ON cp.customer_id = o.customer_id
            ORDER BY o.customer_id, o.created_at, oi.id
            """
        )
        return cur.fetchall()


def build_samples(rows):
    grouped = defaultdict(list)
    seen = set()
    for row in rows:
        if row["order_id"] in seen:
            continue
        seen.add(row["order_id"])
        grouped[row["customer_id"]].append(row)
    samples = []
    for customer_id, orders in grouped.items():
        history = []
        for order in orders:
            if history:
                prefs = {
                    "category": order["pref_category"],
                    "temperature": order["pref_temp"],
                    "sweetness": order["pref_sweet"],
                    "milk": order["pref_milk"],
                }
                samples.append({
                    "x": feature_vector(history, prefs, order["created_at"]),
                    "y": int(order["product_id"]),
                    "when": order["created_at"],
                    "history": list(history),
                    "prefs": prefs,
                    "customer_id": customer_id,
                })
            history.append(order)
    samples.sort(key=lambda sample: sample["when"])
    return samples


def accuracy(model, samples, products, popularity) -> dict:
    if not samples:
        return {"top1": 0, "top3": 0, "baseline_top1": 0, "baseline_top3": 0, "n": 0}
    top1 = top3 = base1 = base3 = 0
    classes = list(model.classes_)
    for sample in samples:
        probs = model.predict_proba([sample["x"]])[0]
        order = sorted(zip(classes, probs), key=lambda pair: pair[1], reverse=True)
        ranked = [int(pid) for pid, _score in order[:3]]
        actual = sample["y"]
        top1 += int(ranked[0] == actual)
        top3 += int(actual in ranked)
        baseline = baseline_rank(products, sample["history"], sample["prefs"], popularity, sample["when"])
        base_ids = [row["product_id"] for row in baseline]
        base1 += int(base_ids and base_ids[0] == actual)
        base3 += int(actual in base_ids)
    n = len(samples)
    return {
        "top1": round(top1 / n, 4),
        "top3": round(top3 / n, 4),
        "baseline_top1": round(base1 / n, 4),
        "baseline_top3": round(base3 / n, 4),
        "n": n,
    }


def main():
    conn = connect()
    rows = load_rows(conn)
    products = {}
    for row in rows:
        products[int(row["product_id"])] = {
            "id": int(row["id"]),
            "category": row["category"],
            "temperatures": row["temperatures"],
            "is_available": row["is_available"],
            "name": row["name"],
        }
    samples = build_samples(rows)
    if len(samples) < 50:
        raise SystemExit("Not enough order history to train. Seed the database first.")
    cut = int(len(samples) * 0.8)
    train = samples[:cut]
    test = samples[cut:]
    popularity: dict[int, int] = defaultdict(int)
    for sample in train:
        popularity[sample["y"]] += 1
    product_list = list(products.values())
    holdout_model = RandomForestClassifier(
        n_estimators=120,
        max_depth=14,
        min_samples_leaf=2,
        random_state=42,
        n_jobs=1,
    )
    holdout_model.fit([sample["x"] for sample in train], [sample["y"] for sample in train])
    metrics = accuracy(holdout_model, test, product_list, popularity)
    final = RandomForestClassifier(
        n_estimators=120,
        max_depth=14,
        min_samples_leaf=2,
        random_state=42,
        n_jobs=1,
    )
    final.fit([sample["x"] for sample in samples], [sample["y"] for sample in samples])
    label_frame = pd.DataFrame({"product_id": [sample["y"] for sample in samples]})
    metrics.update({
        "classes_seen": int(label_frame["product_id"].nunique()),
        "train_rows": len(train),
        "test_rows": len(test),
        "features": 22,
        "why": "RandomForestClassifier fits this small tabular history: mixed preferences, about twenty drink classes, and a few thousand past orders. No scaling step is required, and the forest trains in seconds on a laptop. The saved model is refit on all history after the time-based holdout was scored. Scores are vote shares, not calibrated probabilities.",
    })
    MODEL_PATH.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump({
        "model": final,
        "version": VERSION,
        "algorithm": "RandomForestClassifier",
        "metrics": metrics,
        "trained_at": datetime.now().isoformat(timespec="seconds"),
        "categories": CATEGORIES,
    }, MODEL_PATH)
    with conn.cursor() as cur:
        cur.execute("UPDATE model_versions SET is_active = 0")
        cur.execute(
            "INSERT INTO model_versions (version, algorithm, metrics_json, trained_at, is_active) VALUES (%s, %s, %s, NOW(), 1)",
            (VERSION, "RandomForestClassifier", json.dumps(metrics)),
        )
    conn.commit()
    conn.close()
    print(json.dumps({"saved": str(MODEL_PATH), "metrics": metrics}, indent=2))


if __name__ == "__main__":
    main()
