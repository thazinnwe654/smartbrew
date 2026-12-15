"""Local prediction service. Binds to localhost only."""
from __future__ import annotations

import json
import time
from datetime import datetime
from pathlib import Path

import joblib
import pymysql
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from features import baseline_rank, explanation_codes, feature_vector

ROOT = Path(__file__).resolve().parents[1]
SETTINGS = json.loads((ROOT / "config" / "settings.json").read_text(encoding="utf-8"))
MODEL_PATH = ROOT / "storage" / "models" / "smartbrew_model.joblib"
BUNDLE = joblib.load(MODEL_PATH) if MODEL_PATH.exists() else None

app = FastAPI(title="SmartBrew AI", docs_url=None, redoc_url=None, openapi_url=None)


class PredictRequest(BaseModel):
    customer_id: int = Field(gt=0)
    hour: int = Field(ge=0, le=23)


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


@app.get("/health")
def health():
    return {
        "status": "ok",
        "model_loaded": BUNDLE is not None,
        "model_version": None if BUNDLE is None else BUNDLE.get("version"),
        "algorithm": None if BUNDLE is None else BUNDLE.get("algorithm"),
    }


@app.get("/model")
def model_info():
    if BUNDLE is None:
        return {"model_loaded": False}
    return {
        "model_loaded": True,
        "model_version": BUNDLE.get("version"),
        "algorithm": BUNDLE.get("algorithm"),
        "trained_at": BUNDLE.get("trained_at"),
        "metrics": BUNDLE.get("metrics"),
    }


@app.post("/predict")
def predict(body: PredictRequest):
    started = time.perf_counter()
    try:
        conn = connect()
    except Exception:
        raise HTTPException(status_code=503, detail="Database unavailable")
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT c.id, cp.category, cp.temperature, cp.sweetness, cp.milk
                FROM customers c
                JOIN customer_preferences cp ON cp.customer_id = c.id
                WHERE c.id = %s
                """,
                (body.customer_id,),
            )
            customer = cur.fetchone()
            if not customer:
                raise HTTPException(status_code=404, detail="Customer not found")
            cur.execute("SELECT * FROM products")
            products = list(cur.fetchall())
            cur.execute(
                """
                SELECT oi.product_id, p.category, oi.temperature, o.created_at
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                JOIN products p ON p.id = oi.product_id
                WHERE o.customer_id = %s
                ORDER BY o.created_at, oi.id
                """,
                (body.customer_id,),
            )
            history = list(cur.fetchall())
            cur.execute("SELECT product_id, COUNT(*) AS c FROM order_items GROUP BY product_id")
            popularity = {int(row["product_id"]): int(row["c"]) for row in cur.fetchall()}
    finally:
        conn.close()

    when = datetime.now().replace(hour=body.hour, minute=0, second=0, microsecond=0)
    prefs = {
        "category": customer["category"],
        "temperature": customer["temperature"],
        "sweetness": customer["sweetness"],
        "milk": customer["milk"],
    }
    source = "baseline"
    version = None
    recommendations = []
    if BUNDLE is not None and len(history) >= 3:
        model = BUNDLE["model"]
        vector = feature_vector(history, prefs, when)
        probabilities = model.predict_proba([vector])[0]
        pairs = sorted(zip(model.classes_, probabilities), key=lambda pair: pair[1], reverse=True)
        available = {int(product["id"]): product for product in products if int(product["is_available"]) == 1}
        for product_id, score in pairs:
            product = available.get(int(product_id))
            if not product:
                continue
            recommendations.append({
                "product_id": int(product_id),
                "score": round(float(score), 4),
                "explanation_codes": explanation_codes(product, prefs, history, when),
            })
            if len(recommendations) == 3:
                break
        if recommendations:
            source = "ml"
            version = BUNDLE.get("version")
    if not recommendations:
        recommendations = baseline_rank(products, history, prefs, popularity, when)
        source = "baseline"
    return {
        "customer_id": body.customer_id,
        "recommendations": recommendations,
        "model_version": version,
        "source": source,
        "inference_ms": int((time.perf_counter() - started) * 1000),
    }
