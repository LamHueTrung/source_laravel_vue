"""CLI runner điều phối 5 lớp GIS ETL tỉnh Vĩnh Long vào PostgreSQL/PostGIS."""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

from core.postgis_writer import PostGISWriter
from extractors import bridge_loads, buildings, planning, retail_pois, roads_bridges

EXTRACTORS = {
    "planning": planning.run,
    "roads_bridges": roads_bridges.run,
    "bridge_loads": bridge_loads.run,
    "buildings": buildings.run,
    "retail_pois": retail_pois.run,
}


def main() -> int:
    parser = argparse.ArgumentParser(description="Chạy Python GIS ETL tỉnh Vĩnh Long vào PostgreSQL/PostGIS")
    parser.add_argument("--all", action="store_true", help="Chạy tuần tự cả 5 lớp dữ liệu")
    parser.add_argument(
        "--layer",
        choices=list(EXTRACTORS.keys()),
        help="Chạy riêng 1 lớp dữ liệu",
    )
    args = parser.parse_args()

    if not args.all and not args.layer:
        parser.print_help()
        return 1

    writer = PostGISWriter()
    targets = list(EXTRACTORS.keys()) if args.all else [args.layer]
    summary = []

    for name in targets:
        print(f"[GIS ETL] Đang chạy lớp: {name} ...")
        try:
            result = EXTRACTORS[name](writer)
            summary.append(result)
            print(f"[GIS ETL] Hoàn tất {name}: {json.dumps(result, ensure_ascii=False)}")
        except Exception as exc:
            summary.append({"layer": name, "status": "failed", "error": str(exc)})
            print(f"[GIS ETL] Lỗi lớp {name}: {exc}", file=sys.stderr)

    print("\n=== TỔNG KẾT ===")
    print(json.dumps(summary, ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
