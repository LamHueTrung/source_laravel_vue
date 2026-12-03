# Công cụ AI SAM (Segment Anything) làm đẹp Polygon Vùng dừa bám ảnh vệ tinh

## Bước 1: Cài đặt môi trường Python (chỉ làm 1 lần)
```powershell
cd d:\H_SourceCode\SAAS\dongbo_txgn_dongthap\scripts\sam_refine_vung_dua
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
```
*(Khuyến nghị máy có GPU NVIDIA cài PyTorch CUDA để chạy nhanh hơn 10–20 lần; máy CPU vẫn chạy được với `--model=vit_b`.)*

## Bước 2: Export dữ liệu vùng dừa từ Laravel
```powershell
# Thử trước 20 thửa của Xã Tiểu Cần để kiểm tra chất lượng
php85 artisan vung-dua:refine-io export --commune="Xã Tiểu Cần" --limit=20 --file=storage/app/sam_refine/input_tieucan.geojson
```

## Bước 3: Chạy AI SAM bám ảnh vệ tinh
```powershell
python scripts/sam_refine_vung_dua/refine_vung_dua.py `
  --input storage/app/sam_refine/input_tieucan.geojson `
  --output storage/app/sam_refine/refined_tieucan.geojson `
  --model vit_b `
  --zoom 18 `
  --min-iou 0.35
```

## Bước 4: Import ngược vào DB & sinh lại cache tile
```powershell
php85 artisan vung-dua:refine-io import --file=storage/app/sam_refine/refined_tieucan.geojson
php85 artisan map:precache-tiles --layer=vung_dua --province-code=86 --min-zoom=8 --max-zoom=13 --clear
```
