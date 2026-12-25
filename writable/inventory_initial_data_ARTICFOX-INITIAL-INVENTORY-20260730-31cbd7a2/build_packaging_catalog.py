import json, re
from pathlib import Path
out = Path(r"c:\Program Files\Ampps\www\writable\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2")
norm = json.loads((out/"NORMALIZED_SOURCE.json").read_text(encoding="utf-8"))

def slug(s, n=24):
    s = re.sub(r"[^A-Za-z0-9]+", "-", (s or "").upper()).strip("-")
    return (s[:n] or "X").strip("-")

def clamp(v, lo, hi):
    try: v=float(v)
    except: v=0
    if v <= 0: return lo
    return max(lo, min(hi, v))

# Fix RM with carry-forward from original sheet order
raw = json.loads((out/"SOURCE_ANALYSIS_RAW.json").read_text(encoding="utf-8"))
rm_sheet = [s for s in raw["files"][1]["sheets"] if "RAW" in s["name"].upper()][0]
last_var = ""
rms = []
for i,r in enumerate(rm_sheet["all_rows"]):
    variant = (r[0] or "").strip()
    pname = (r[1] or "").strip()
    if not variant and not pname: continue
    if pname.upper()=="PRODUCT NAME": continue
    if variant: last_var = variant
    else: variant = last_var
    if not pname: continue
    try: open_n=float(str(r[2] or "0").replace(",",""))
    except: open_n=0
    try: in_n=float(str(r[3] or "0").replace(",",""))
    except: in_n=0
    mat_group = variant.title()
    name = f"{variant} - {pname}".title() if variant else pname.title()
    # UOM heuristics
    vu = variant.upper(); pu=pname.upper()
    if "FOAM" in vu and "CLOTH" not in vu: uom="SHEET"; stock=clamp(open_n+in_n or 50, 20, 200)
    elif "CLOTH" in vu or "FABRIC" in vu or "BURFI" in vu: uom="MTR"; stock=clamp(open_n+in_n or 100, 50, 500)
    elif "THREAD" in vu: uom="ROLL"; stock=clamp(open_n+in_n or 25, 10, 100)
    elif "GLUE" in vu: uom="PCS"; stock=clamp(open_n+in_n or 50, 20, 200)
    else: uom="PCS"; stock=clamp(open_n+in_n or 30, 10, 200)
    code = f"RM-{slug(variant,10)}-{slug(pname,12)}"
    rms.append({
        "item_code": code, "sku": code, "item_name": name, "item_type":"raw_material",
        "supply_policy":"buy", "uom": uom, "opening_qty": stock,
        "material_group": mat_group, "material_variant": pname.title(),
        "standard_cost": 45.0 if uom=="MTR" else (28.0 if uom=="SHEET" else (18.0 if uom=="ROLL" else 12.0)),
        "standard_selling_price": 0.0, "batch_tracking_enabled": 1 if uom in ("MTR","SHEET","ROLL") else 0,
        "is_purchasable":1,"is_manufacturable":0,"is_saleable":0,"is_stockable":1,
        "category_path":["Jewellery Packaging","Packaging Raw Materials", mat_group.split()[0] if mat_group else "General"],
        "attrs":{"Material Group": mat_group, "Material Variant": pname.title()},
        "dataset":"packaging_rm"
    })

# Packaging boxes
boxes=[]
seq={"ECO":0,"PREMIUM":0,"IND":0,"K K":0,"OTHER":0}
for r in norm["packaging_boxes"]:
    series = r["series"] or "OTHER"
    key = series if series in seq else "OTHER"
    seq[key]=seq.get(key,0)+1
    series_code = {"ECO":"ECO","PREMIUM":"PRM","IND":"IND","K K":"KK"}.get(series, "GEN")
    size_code = {"SMALL":"SM","MEDIUM":"MD","LARGE":"LG","EXTRA LARGE":"XL"}.get(r["product_size"].upper(), slug(r["product_size"],4) or "NA")
    code = f"PKG-BX-{series_code}-{seq[key]:04d}"
    vrange = r["value_range"]
    size = r["product_size"]
    pname = r["product_name"]
    label = f"{pname} / {series} / {size}" if size else f"{pname} / {series}"
    stock = clamp(r["closing_stock"], 10, 500)
    cost = {"ECO":35,"PREMIUM":95,"IND":55,"K K":75}.get(series, 50)
    price = round(cost*1.6, 2)
    boxes.append({
        "item_code": code, "sku": code, "item_name": label[:220],
        "item_type":"finished_goods", "supply_policy":"make_or_buy", "uom":"PCS",
        "opening_qty": stock, "standard_cost": float(cost), "standard_selling_price": float(price),
        "series": series, "value_range": vrange, "product_size": size, "design_finish": pname,
        "is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"is_stockable":1,
        "family_code": f"FAM-BX-{series_code}", "family_name": f"Jewellery Boxes — {series}",
        "variant_label": f"{size} | {vrange}"[:255],
        "attrs":{"Design / Finish": pname, "Series": series, "Value Range": vrange, "Product Size": size, "Box Type":"Jewellery Packaging Box"},
        "category_path":["Jewellery Packaging","Finished Jewellery Boxes"],
        "dataset":"packaging_box",
        "description": f"Jewellery packaging box. Design: {pname}. Series: {series}. Range: {vrange}. Size: {size}."
    })

def pl_items(rows, fabric_status, prefix):
    outl=[]; n=0
    for r in rows:
        n+=1
        variant=r.get("variant") or ""
        pname=r.get("product_name") or ""
        name = f"{pname} ({variant})" if variant and variant.lower() not in pname.lower() else pname
        name = name.strip(" ()")
        code=f"{prefix}-{n:04d}"
        stock=clamp(r.get("suggested_stock") or r.get("opening_stock") or 50, 20, 300)
        item_type = "semi_finished"
        outl.append({
            "item_code":code,"sku":code,"item_name":name[:220],"item_type":item_type,
            "supply_policy":"make_or_buy","uom":"PCS","opening_qty":stock,
            "standard_cost": 42.0 if fabric_status=="With Fabric" else 28.0,
            "standard_selling_price": 0.0,
            "is_purchasable":1,"is_manufacturable":1,"is_saleable":0,"is_stockable":1,
            "family_code": f"FAM-PLC-{'WF' if fabric_status=='With Fabric' else 'NF'}",
            "family_name": f"PL Containers — {fabric_status}",
            "variant_label": variant or pname,
            "attrs":{"Fabric Status": fabric_status, "Container Variant": variant or pname, "Product Size":""},
            "category_path":["Jewellery Packaging","PL Containers", fabric_status],
            "dataset":"pl_container",
            "description": f"PL container ({fabric_status}). Variant: {variant}. Product: {pname}."
        })
    return outl

pl_wf = pl_items(norm["pl_with_fabric"], "With Fabric", "PLC-DMD-WF")
pl_nf = pl_items(norm["pl_without_fabric"], "Without Fabric", "PLC-DMD-NF")

catalog = {
    "meta": {"run_hint":"ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2", "counts":{
        "boxes": len(boxes), "pl_wf": len(pl_wf), "pl_nf": len(pl_nf), "rm": len(rms)
    }},
    "packaging_boxes": boxes,
    "pl_with_fabric": pl_wf,
    "pl_without_fabric": pl_nf,
    "packaging_raw_materials": rms,
}
(out/"IMPORT_CATALOG_PACKAGING.json").write_text(json.dumps(catalog, indent=2, ensure_ascii=False), encoding="utf-8")
print(catalog["meta"]["counts"])
print("RM sample:", rms[:3])
