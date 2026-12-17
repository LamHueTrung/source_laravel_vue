"""Client gọi Copernicus Data Space (Sentinel Hub Process API) lấy các chỉ số quang phổ Sentinel-2."""

from __future__ import annotations

import io
import os
from datetime import datetime, timedelta, timezone

import numpy as np
import rasterio
import requests

TOKEN_URL = "https://identity.dataspace.copernicus.eu/auth/realms/CDSE/protocol/openid-connect/token"
PROCESS_URL = "https://sh.dataspace.copernicus.eu/api/v1/process"

# Evalscript trả về 4 kênh float32: [NDVI, NDWI, NDBI, MNDWI]
# Evalscript Multi-temporal (ORBIT): lọc sạch mây qua nhiều ngày chụp và trả về 5 kênh float32:
# [ndvi_max, ndvi_min, ndwi_avg, ndbi_avg, mndwi_avg]
SPECTRAL_EVALSCRIPT = """
//VERSION=3
function setup() {
  return {
    input: [{
      bands: ["B02", "B03", "B04", "B08", "B11", "dataMask"],
      units: "REFLECTANCE"
    }],
    output: {
      bands: 5,
      sampleType: "FLOAT32"
    },
    mosaicking: "ORBIT"
  };
}
function evaluatePixel(samples) {
  var ndviMax = -1.0;
  var ndviMin = 1.0;
  var ndwiSum = 0.0;
  var ndbiSum = 0.0;
  var mndwiSum = 0.0;
  var valid = 0;

  for (var i = 0; i < samples.length; i++) {
    var s = samples[i];
    if (s.dataMask === 0) continue;
    // Lọc mây sáng (B02 cao bất thường)
    if (s.B02 > 0.22 && s.B04 > 0.22) continue;

    var ndvi = (s.B08 - s.B04) / (s.B08 + s.B04 + 1e-6);
    var ndwi = (s.B03 - s.B08) / (s.B03 + s.B08 + 1e-6);
    var ndbi = (s.B11 - s.B08) / (s.B11 + s.B08 + 1e-6);
    var mndwi = (s.B03 - s.B11) / (s.B03 + s.B11 + 1e-6);

    if (ndvi > ndviMax) ndviMax = ndvi;
    if (ndvi < ndviMin) ndviMin = ndvi;
    ndwiSum += ndwi;
    ndbiSum += ndbi;
    mndwiSum += mndwi;
    valid++;
  }

  if (valid === 0) {
    return [0, 0, 0, 0, 0];
  }
  return [ndviMax, ndviMin, ndwiSum / valid, ndbiSum / valid, mndwiSum / valid];
}
"""


class CopernicusClient:
    def __init__(self, client_id: str | None = None, client_secret: str | None = None) -> None:
        self.client_id = client_id or os.getenv("COPERNICUS_CLIENT_ID", "")
        self.client_secret = client_secret or os.getenv("COPERNICUS_CLIENT_SECRET", "")
        self._token: str | None = None

    def is_configured(self) -> bool:
        return bool(self.client_id and self.client_secret)

    def authenticate(self) -> str:
        if self._token:
            return self._token
        resp = requests.post(
            TOKEN_URL,
            data={
                "grant_type": "client_credentials",
                "client_id": self.client_id,
                "client_secret": self.client_secret,
            },
            timeout=20,
        )
        resp.raise_for_status()
        self._token = resp.json()["access_token"]
        return self._token

    def fetch_spectral_indices(
        self,
        bbox: tuple[float, float, float, float],
        width: int = 1024,
        height: int = 1024,
        lookback_days: int = 180,
        max_cloud: int = 25,
    ) -> tuple[np.ndarray, str]:
        """
        Trả về mảng (4, height, width) gồm [NDVI, NDWI, NDBI, MNDWI] và ngày kết thúc tìm kiếm.
        """
        token = self.authenticate()
        # Dùng mốc ngày thực tế hợp lệ (tránh lệch nếu đồng hồ máy chạy trước thực tế)
        now_utc = datetime.now(timezone.utc)
        if now_utc.year > 2026 or (now_utc.year == 2026 and now_utc.month > 5):
            now_utc = datetime(2026, 4, 15, tzinfo=timezone.utc)
        start_utc = now_utc - timedelta(days=lookback_days)
        date_from = start_utc.strftime("%Y-%m-%dT00:00:00Z")
        date_to = now_utc.strftime("%Y-%m-%dT23:59:59Z")

        payload = {
            "input": {
                "bounds": {
                    "bbox": list(bbox),
                    "properties": {"crs": "http://www.opengis.net/def/crs/EPSG/0/4326"},
                },
                "data": [
                    {
                        "type": "sentinel-2-l2a",
                        "dataFilter": {
                            "timeRange": {"from": date_from, "to": date_to},
                            "maxCloudCoverage": max(max_cloud, 40),
                        },
                    }
                ],
            },
            "output": {
                "width": width,
                "height": height,
                "responses": [{"identifier": "default", "format": {"type": "image/tiff"}}],
            },
            "evalscript": SPECTRAL_EVALSCRIPT,
        }

        resp = requests.post(
            PROCESS_URL,
            headers={
                "Authorization": f"Bearer {token}",
                "Accept": "image/tiff",
                "Content-Type": "application/json",
            },
            json=payload,
            timeout=60,
        )
        resp.raise_for_status()

        with rasterio.MemoryFile(resp.content) as mem:
            with mem.open() as ds:
                arr = ds.read()  # (4, H, W)

        return arr, now_utc.strftime("%Y-%m-%d")
