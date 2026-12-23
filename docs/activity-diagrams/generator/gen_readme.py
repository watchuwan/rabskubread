#!/usr/bin/env python3
"""Tulis ulang docs/activity-diagrams/README.md dari file .puml yang ada.

Pakai dari root proyek:  python3 docs/activity-diagrams/generator/gen_readme.py
Judul diambil dari baris `title` di tiap .puml. Bagian pengantar & cara render
ada di INTRO di bawah. Ubah teks di sini, jangan edit README.md langsung.
"""
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]

INTRO = """# Activity Diagram — Toko Roti

Activity diagram untuk setiap use case pelanggan dan admin. Swimlane: **Pengguna/Admin** (aktor), **Sistem** (aplikasi), serta **Google/Midtrans/Email/Teman** bila ada pihak lain. Alur disusun mengikuti kode aktual (komponen Livewire `app/Livewire/Customer` dan resource Filament `app/Filament/Resources`).

Pembaruan Desember 2026:

- Diagram disesuaikan dengan hasil audit: PPN 11%, transisi status pesanan, pembatalan hanya untuk pesanan pending, pembatasan percobaan login & form kontak, verifikasi ulang saat ganti email, serta filter produk & riwayat pesanan.
- **Varian produk** (ukuran cake, isi kemasan): pilih varian di detail produk, harga & stok per varian, keranjang/checkout/pesan lagi per varian, dan pengelolaan varian di admin (UC-P05, P06, P07, P09, P11, UC-A04, A05).
- Use case baru: **Poin Loyalitas**, **Ajak Teman (Referral)**, **Bandingkan Produk**, dan **Syarat & Ketentuan / Kebijakan Privasi**.

Sumber diagram ada di file `.puml` (PlantUML); gambar hasil render ada di `png/`.

## Membuat ulang & render

File `.puml` dibuat oleh `generator/gen_diagrams.py` (isi dasar) dan `generator/overrides_*.py` (versi terbaru yang menimpa isi dasar). Ubah alur di file override, lalu:

```bash
python3 docs/activity-diagrams/generator/gen_diagrams.py .   # dari root proyek
python3 docs/activity-diagrams/generator/gen_readme.py       # perbarui README ini
cd docs/activity-diagrams
for g in customer admin; do
  docker run --rm -v "$PWD:/data" -w /data plantuml/plantuml:1.2024.7 \\
    -tpng -charset UTF-8 -o /data/png/$g "$g/*.puml"
done
```

> Catatan sintaks: jangan akhiri baris teks aktivitas dengan `/ < > ] }` dan jangan memakai `;` di tengah teks aktivitas. Generator otomatis mengubah `switch/case` menjadi `if/elseif` karena PlantUML 1.2024 tidak menyambungkan cabang `switch` yang berpindah swimlane.
"""

GROUPS = [("customer", "P", "Use case Pengguna (Pelanggan)"), ("admin", "A", "Use case Admin")]


def title_of(path: Path) -> str:
    match = re.search(r"^title\s+(.+)$", path.read_text(encoding="utf-8"), re.M)
    return match.group(1).strip() if match else path.stem


def main() -> int:
    parts = [INTRO]
    missing = []

    for group, prefix, heading in GROUPS:
        files = sorted((ROOT / group).glob("*.puml"))
        rows = []
        sections = []
        for f in files:
            number = f.stem.split("-", 1)[0]
            title = title_of(f)
            anchor = f"{group}-{f.stem}"
            png = ROOT / "png" / group / f"{f.stem}.png"
            if not png.exists():
                missing.append(str(png.relative_to(ROOT)))
            rows.append(f"| {number} | [{title}](#{anchor}) | [`{group}/{f.name}`]({group}/{f.name}) |")
            sections.append(
                f'<a id="{anchor}"></a>\n\n### UC-{prefix}{number}. {title}\n\n'
                f"![{title}](png/{group}/{f.stem}.png)\n"
            )

        parts.append(f"\n## {heading}\n\n| No | Use case | Sumber |\n|---|---|---|\n" + "\n".join(rows) + "\n")
        parts.append("\n" + "\n".join(sections))

    (ROOT / "README.md").write_text("".join(parts), encoding="utf-8")
    total = sum(len(list((ROOT / g).glob("*.puml"))) for g, _, _ in GROUPS)
    print(f"README.md ditulis: {total} use case")

    if missing:
        print("PNG belum ada (render dulu):", *missing, sep="\n  ")
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
