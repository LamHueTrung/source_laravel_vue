"""Phân đoạn từng thửa ruộng / đối tượng trên ảnh vệ tinh mt1 bằng FastSAM (tối ưu GPU NVIDIA 6GB)."""

from __future__ import annotations

import os
from typing import Any

import cv2
import numpy as np
from shapely.geometry import Polygon


def is_fastsam_available() -> bool:
    try:
        import ultralytics  # noqa: F401
        return True
    except Exception:
        return False


def _load_fastsam_model(model_name: str = "FastSAM-x.pt"):
    import torch
    from ultralytics import FastSAM

    device = "cuda" if (os.getenv("DEVICE", "cuda") == "cuda" and torch.cuda.is_available()) else "cpu"
    print(f"[FastSAM] Khởi tạo mô hình {model_name} trên thiết bị: {device.upper()}")
    model = FastSAM(model_name)
    return model, device


def segment_image_tiles_fastsam(
    rgb: np.ndarray,
    tile_size: int = 1024,
    overlap: int = 128,
    min_area_px: int = 100,
    max_area_px: int = 220000,
    model_name: str = "FastSAM-x.pt",
) -> list[np.ndarray]:
    """
    Quét ảnh vệ tinh lớn theo lưới trượt (sliding window) 1024x1024 trên GPU 6GB,
    trả về danh sách contour (tọa độ pixel toàn ảnh) của từng đối tượng / thửa ruộng riêng biệt.
    """
    model, device = _load_fastsam_model(model_name)
    h, w, _ = rgb.shape
    step = max(tile_size - overlap, 256)

    ys = list(range(0, max(h - tile_size, 0) + 1, step))
    xs = list(range(0, max(w - tile_size, 0) + 1, step))
    if ys[-1] + tile_size < h:
        ys.append(max(h - tile_size, 0))
    if xs[-1] + tile_size < w:
        xs.append(max(w - tile_size, 0))

    total_tiles = len(ys) * len(xs)
    print(f"[FastSAM] Bắt đầu quét {total_tiles} ô ảnh ({tile_size}x{tile_size}, overlap={overlap})...")

    contours_out: list[np.ndarray] = []
    done = 0

    for y0 in ys:
        for x0 in xs:
            done += 1
            crop = rgb[y0 : min(y0 + tile_size, h), x0 : min(x0 + tile_size, w)]
            if crop.size == 0 or crop.mean() < 3.0:
                continue

            results = model(
                np.ascontiguousarray(crop),
                device=device,
                retina_masks=True,
                imgsz=tile_size,
                conf=0.18,
                iou=0.85,
                verbose=False,
            )

            if not results or results[0].masks is None:
                continue

            masks_data = results[0].masks.data.cpu().numpy()
            ch, cw = crop.shape[:2]

            for m in masks_data:
                if m.shape[0] != ch or m.shape[1] != cw:
                    m_bin = cv2.resize((m > 0.5).astype(np.uint8), (cw, ch), interpolation=cv2.INTER_NEAREST)
                else:
                    m_bin = (m > 0.5).astype(np.uint8)

                area = int(m_bin.sum())
                if area < min_area_px or area > max_area_px:
                    continue

                cnts, _ = cv2.findContours(m_bin, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
                if not cnts:
                    continue
                cnt = max(cnts, key=cv2.contourArea)
                if len(cnt) < 4:
                    continue

                cnt[:, 0, 0] += x0
                cnt[:, 0, 1] += y0
                contours_out.append(cnt)

            if done % 10 == 0 or done == total_tiles:
                print(f"[FastSAM] Tiến độ {done}/{total_tiles} ô | Đã tách {len(contours_out)} vùng ứng viên")

    return contours_out


def deduplicate_polygons_iou(items: list[dict[str, Any]], iou_threshold: float = 0.45) -> list[dict[str, Any]]:
    """Khử các polygon trùng nhau ở vùng overlap giữa 2 ô trượt (ưu tiên giữ polygon lớn hơn/rõ hơn)."""
    if len(items) <= 1:
        return items

    sorted_items = sorted(items, key=lambda x: x["area_m2"], reverse=True)
    kept: list[dict[str, Any]] = []
    kept_polys: list[Polygon] = []
    kept_bounds: list[tuple[float, float, float, float]] = []

    for item in sorted_items:
        poly = item["_poly"]
        b = poly.bounds
        is_dup = False
        for kp, kb in zip(kept_polys, kept_bounds):
            if b[2] < kb[0] or b[0] > kb[2] or b[3] < kb[1] or b[1] > kb[3]:
                continue
            try:
                inter = poly.intersection(kp).area
                if inter <= 0:
                    continue
                smaller = min(poly.area, kp.area)
                if smaller > 0 and (inter / smaller) >= iou_threshold:
                    is_dup = True
                    break
            except Exception:
                continue
        if not is_dup:
            kept.append(item)
            kept_polys.append(poly)
            kept_bounds.append(b)

    return kept
