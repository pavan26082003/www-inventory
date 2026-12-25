import json, re, hashlib
from collections import Counter, defaultdict
from openpyxl import load_workbook
from pathlib import Path

out = Path(r"c:\Program Files\Ampps\www\writable\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2")
raw = json.loads((out / "SOURCE_ANALYSIS_RAW.json").read_text(encoding="utf-8"))

def norm_space(s):
    return re.sub(r"\s+", " ", (s or "").strip())

def titleish(s):
    s = norm_space(s)
    # keep existing model codes
    return s

# Packaging boxes
pkg_file = raw["files"][0]
sh = pkg_file["sheets"][0]
headers = sh["headers"]
print("PKG headers indexed:", list(enumerate(headers)))
# Cols: 0 PRODUCT NAME, 1 SERIES, 2 VALUE RANGE, 3 PRODUCT SIZE, 4 PRODUCT NAME (dup?), 5 CLOSING STOCK
rows = sh["all_rows"]
# Many rows may be blank product - filter
usable = []
skipped = []
seen_sig = {}
dups = []
for i, r in enumerate(rows):
    name1 = norm_space(r[0] if len(r)>0 else "")
    series = norm_space(r[1] if len(r)>1 else "")
    vrange = norm_space(r[2] if len(r)>2 else "")
    size = norm_space(r[3] if len(r)>3 else "")
    name2 = norm_space(r[4] if len(r)>4 else "")
    stock = norm_space(r[5] if len(r)>5 else "")
    # Prefer name1; if empty use name2
    pname = name1 or name2
    if not pname and not series and not size:
        skipped.append({"row": i, "reason": "blank"})
        continue
    if not pname:
        skipped.append({"row": i, "reason": "missing_product_name", "data": r[:6]})
        continue
    try:
        stock_n = float(stock.replace(",","")) if stock else 0.0
    except:
        stock_n = 0.0
        skipped.append({"row": i, "reason": "bad_stock", "stock": stock})
    sig = "|".join([pname.lower(), series.lower(), vrange.lower(), size.lower()])
    rec = {
        "source_row": i+2,
        "product_name": titleish(pname),
        "series": series,
        "value_range": vrange,
        "product_size": size,
        "closing_stock": stock_n,
        "sig": sig,
    }
    if sig in seen_sig:
        # merge stock if same variant
        prev = seen_sig[sig]
        dups.append({"keep": prev["source_row"], "dup": rec["source_row"], "sig": sig, "stock_a": prev["closing_stock"], "stock_b": stock_n})
        prev["closing_stock"] = max(prev["closing_stock"], stock_n)
        prev["duplicate_count"] = prev.get("duplicate_count", 1) + 1
    else:
        rec["duplicate_count"] = 1
        seen_sig[sig] = rec
        usable.append(rec)

print(f"PKG usable unique={len(usable)} skipped={len(skipped)} dup_groups={len(dups)}")
print("Series top:", Counter(r["series"] or "(blank)" for r in usable).most_common(15))
print("Value ranges:", Counter(r["value_range"] or "(blank)" for r in usable).most_common(15))
print("Sample:", usable[:3])

# PL sheets
pl_file = raw["files"][1]
pl_norm = {"with_fabric": [], "without_fabric": [], "raw_materials": []}
for sh in pl_file["sheets"]:
    name = sh["name"].upper()
    key = "with_fabric" if "WIH FABRIC" in name or "WITH FABRIC" in name else ("without_fabric" if "WO FABRIC" in name else "raw_materials")
    seen = {}
    for i, r in enumerate(sh["all_rows"]):
        variant = norm_space(r[0] if len(r)>0 else "")
        pname = norm_space(r[1] if len(r)>1 else "")
        opening = norm_space(r[2] if len(r)>2 else "")
        inward = norm_space(r[3] if len(r)>3 else "")
        if not pname and not variant:
            continue
        # header repeats?
        if pname.upper() in ("PRODUCT NAME",) or variant.upper() in ("VARIENT","VARIANT"):
            continue
        try:
            open_n = float(opening.replace(",","")) if opening else 0.0
        except:
            open_n = 0.0
        try:
            in_n = float(inward.replace(",","")) if inward else 0.0
        except:
            in_n = 0.0
        stock = open_n + in_n
        if not pname:
            pname = variant
        sig = (variant + "|" + pname).lower()
        rec = {"source_row": i+2, "variant": variant, "product_name": pname, "opening_stock": open_n, "inward": in_n, "suggested_stock": stock, "sheet": sh["name"]}
        if sig in seen:
            seen[sig]["suggested_stock"] = max(seen[sig]["suggested_stock"], stock)
            continue
        seen[sig] = rec
        pl_norm[key].append(rec)
    print(f"PL {key}: {len(pl_norm[key])} unique from sheet {sh['name']}")

# Cap packaging to manageable operational set?
# User wants full workbook data cleaned. 1400 unique may be a lot but OK.
# Check actual unique count distribution of stock>0
stocked = [r for r in usable if r["closing_stock"]>0]
print(f"PKG with stock>0: {len(stocked)} / {len(usable)}")

norm = {
    "packaging_boxes": usable,
    "pl_with_fabric": pl_norm["with_fabric"],
    "pl_without_fabric": pl_norm["without_fabric"],
    "packaging_raw_materials": pl_norm["raw_materials"],
    "pkg_duplicates_merged": dups[:200],
    "pkg_duplicates_total": len(dups),
    "pkg_skipped_total": len(skipped),
    "pkg_skipped_sample": skipped[:30],
}
(out / "NORMALIZED_SOURCE.json").write_text(json.dumps(norm, indent=2, ensure_ascii=False), encoding="utf-8")
print("Wrote NORMALIZED_SOURCE.json")
print("Sizes:", {k: len(v) if isinstance(v,list) else v for k,v in norm.items() if k.startswith(('pack','pl_','pkg_'))})
# Print raw material names
for r in pl_norm["raw_materials"]:
    print(" RM:", r["variant"], "|", r["product_name"], "stock", r["suggested_stock"])
