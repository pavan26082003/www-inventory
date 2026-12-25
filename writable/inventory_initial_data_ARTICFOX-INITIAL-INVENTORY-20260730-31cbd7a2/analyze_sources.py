import json, re, hashlib
from collections import Counter, defaultdict
from openpyxl import load_workbook
from pathlib import Path

src = Path(r"c:\Program Files\Ampps\www\writable\inventory_initial_data_sources")
out = Path(r"c:\Program Files\Ampps\www\writable\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2")
files = [
    src / "Packaging boxes.xlsx",
    src / "PL CONTAINERS DEMO SHEET.xlsx",
]

def cell_str(v):
    if v is None: return ""
    if isinstance(v, float) and v == int(v): return str(int(v))
    return str(v).strip()

analysis = {"files": []}
normalized = {"packaging_boxes": [], "pl_containers": [], "raw_materials": [], "duplicates": [], "skipped": []}

for f in files:
    wb = load_workbook(f, data_only=True)
    frep = {"path": str(f), "sheets": []}
    for sn in wb.sheetnames:
        ws = wb[sn]
        rows = list(ws.iter_rows(values_only=True))
        # find header row: first non-empty with >=3 non-empty cells
        header_idx = None
        headers = []
        for i, row in enumerate(rows[:30]):
            vals = [cell_str(c) for c in row]
            nonempty = [v for v in vals if v]
            if len(nonempty) >= 3:
                header_idx = i
                headers = vals
                break
        data_rows = []
        if header_idx is not None:
            for row in rows[header_idx+1:]:
                vals = [cell_str(c) for c in (list(row) + [None]*len(headers))[:len(headers)]]
                if any(vals):
                    data_rows.append(vals)
        # missing values
        missing = Counter()
        for r in data_rows:
            for h, v in zip(headers, r):
                if h and not v:
                    missing[h] += 1
        # duplicates by full row hash
        hashes = Counter()
        for r in data_rows:
            h = hashlib.md5("|".join(r).encode("utf-8")).hexdigest()
            hashes[h] += 1
        dup_count = sum(1 for c in hashes.values() if c > 1)
        frep["sheets"].append({
            "name": sn,
            "max_row": ws.max_row,
            "max_col": ws.max_column,
            "header_row_index": header_idx,
            "headers": headers,
            "data_row_count": len(data_rows),
            "missing_by_column": dict(missing),
            "exact_duplicate_row_groups": dup_count,
            "sample_rows": data_rows[:5],
            "all_rows": data_rows,
        })
    analysis["files"].append(frep)

# Write raw analysis JSON (may be large)
(out / "SOURCE_ANALYSIS_RAW.json").write_text(json.dumps(analysis, indent=2, ensure_ascii=False), encoding="utf-8")

# Human SOURCE_ANALYSIS.md
lines = ["# SOURCE_ANALYSIS", "", "## Resolved source paths", ""]
for f in files:
    lines.append(f"- `{f}` ({f.stat().st_size} bytes)")
lines.append("")
for frep in analysis["files"]:
    lines.append(f"## File: `{Path(frep['path']).name}`")
    lines.append("")
    for sh in frep["sheets"]:
        lines.append(f"### Sheet: `{sh['name']}`")
        lines.append(f"- Data rows: **{sh['data_row_count']}** (header row index {sh['header_row_index']})")
        lines.append(f"- Headers: {sh['headers']}")
        lines.append(f"- Exact duplicate row groups: {sh['exact_duplicate_row_groups']}")
        lines.append(f"- Missing values: {sh['missing_by_column'] or '{}'}")
        lines.append("")
        lines.append("| " + " | ".join(sh['headers'][:8]) + " |")
        lines.append("| " + " | ".join(["---"]*min(8,len(sh['headers']))) + " |")
        for r in sh['sample_rows'][:3]:
            lines.append("| " + " | ".join((r[:8] + [""]*8)[:min(8,len(sh['headers']))]) + " |")
        lines.append("")
(out / "SOURCE_ANALYSIS.md").write_text("\n".join(lines), encoding="utf-8")
print("Sheets:")
for frep in analysis["files"]:
    print(Path(frep['path']).name)
    for sh in frep["sheets"]:
        print(f"  {sh['name']}: rows={sh['data_row_count']} headers={sh['headers'][:12]}")
