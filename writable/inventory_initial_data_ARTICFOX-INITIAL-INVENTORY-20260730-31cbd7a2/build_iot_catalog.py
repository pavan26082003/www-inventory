import json
from pathlib import Path
out=Path(r"c:\Program Files\Ampps\www\writable\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2")

iot = {
  "finished": [
    {"item_code":"IOT-GW-LORA-0001","sku":"IOT-GW-LORA-0001","item_name":"AstraSense LoRaWAN Environmental Gateway","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":12,"standard_cost":18500,"standard_selling_price":27900,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-GW","category_path":["IoT and Electronics","Finished Devices","Gateways"],"serial_prefix":"ASGW2607","attrs":{"Model":"AS-GW-LORA-ENV","Communication Protocol":"LoRaWAN","Wireless Technology":"LoRa","Frequency Band":"865-867 MHz","IP Rating":"IP65","Supply Voltage":"12 V DC","Manufacturer":"Artic Fox Systems"},"dims":{"length_cm":22,"width_cm":14,"height_cm":6,"weight_kg":0.85},"description":"Outdoor-rated LoRaWAN gateway for environmental sensor networks."},
    {"item_code":"IOT-TAG-BLE-0001","sku":"IOT-TAG-BLE-0001","item_name":"EdgeTrack BLE Asset Tag","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":25,"standard_cost":920,"standard_selling_price":1490,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-TAG","category_path":["IoT and Electronics","Finished Devices","Asset Tracking"],"serial_prefix":"ETAG2607","attrs":{"Model":"ET-BLE-AT1","Wireless Technology":"BLE 5.2","Battery Chemistry":"CR2477","IP Rating":"IP67","Manufacturer":"Artic Fox Systems"},"dims":{"length_cm":5.2,"width_cm":3.4,"height_cm":1.2,"weight_kg":0.028},"description":"Rugged BLE asset tag for indoor and yard tracking."},
    {"item_code":"IOT-SEN-TH-0001","sku":"IOT-SEN-TH-0001","item_name":"ClimateNode Temperature and Humidity Sensor","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":18,"standard_cost":2450,"standard_selling_price":3890,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-SEN","category_path":["IoT and Electronics","Finished Devices","Sensor Nodes"],"serial_prefix":"CLIM2607","attrs":{"Model":"CN-TH-01","Sensor Type":"Temperature and Humidity","Measurement Range":"-40 to 85 C / 0-100 %RH","Wireless Technology":"LoRa","Communication Protocol":"LoRaWAN","Manufacturer":"Artic Fox Systems"},"dims":{"length_cm":9,"width_cm":6,"height_cm":3.5,"weight_kg":0.12},"description":"Battery-powered LoRaWAN temperature and humidity node."},
    {"item_code":"IOT-EM-3PH-0001","sku":"IOT-EM-3PH-0001","item_name":"VoltGuard Three-Phase Energy Monitor","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":8,"standard_cost":11200,"standard_selling_price":16900,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-EM","category_path":["IoT and Electronics","Finished Devices","Energy Monitoring"],"serial_prefix":"VGRD2607","attrs":{"Model":"VG-3PH-EM","Sensor Type":"Energy Metering","Supply Voltage":"230/415 V AC","Communication Protocol":"Modbus RTU / MQTT","Manufacturer":"Artic Fox Systems"},"dims":{"length_cm":12,"width_cm":9,"height_cm":7,"weight_kg":0.45},"description":"DIN-rail three-phase energy monitoring unit."},
    {"item_code":"IOT-WL-DET-0001","sku":"IOT-WL-DET-0001","item_name":"AquaWatch Water-Leak Detection Node","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":15,"standard_cost":1680,"standard_selling_price":2590,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-WL","category_path":["IoT and Electronics","Finished Devices","Sensor Nodes"],"serial_prefix":"AQWT2607","attrs":{"Model":"AW-WL-01","Sensor Type":"Water Leak","Wireless Technology":"LoRa","IP Rating":"IP68","Manufacturer":"Artic Fox Systems"},"description":"Floor-probe water leak detection node for plant rooms."},
    {"item_code":"IOT-AC-IND-0001","sku":"IOT-AC-IND-0001","item_name":"SecureEntry Industrial Access Controller","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":6,"standard_cost":9800,"standard_selling_price":14900,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-AC","category_path":["IoT and Electronics","Finished Devices","Access Control"],"serial_prefix":"SEAC2607","attrs":{"Model":"SE-AC-IND","Interface":"Wiegand / OSDP","Supply Voltage":"12-24 V DC","IP Rating":"IP54","Manufacturer":"Artic Fox Systems"},"description":"Industrial door and gate access controller."},
    {"item_code":"IOT-GW-CELL-0001","sku":"IOT-GW-CELL-0001","item_name":"CellLink Equipment Monitoring Gateway","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":7,"standard_cost":21400,"standard_selling_price":32900,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-CGW","category_path":["IoT and Electronics","Finished Devices","Gateways"],"serial_prefix":"CLNK2607","attrs":{"Model":"CL-EQ-GW","Cellular Technology":"LTE Cat-M1 / NB-IoT","Communication Protocol":"MQTT","Manufacturer":"Artic Fox Systems"},"description":"Cellular gateway for remote equipment monitoring."},
    {"item_code":"IOT-RT-SENS-0001","sku":"IOT-RT-SENS-0001","item_name":"MotionPulse Equipment Runtime Sensor","item_type":"finished_goods","supply_policy":"make_or_buy","uom":"PCS","opening_qty":20,"standard_cost":1320,"standard_selling_price":2100,"serial_tracking_enabled":1,"warranty_tracking_enabled":1,"is_purchasable":1,"is_manufacturable":1,"is_saleable":1,"family_code":"FAM-IOT-RT","category_path":["IoT and Electronics","Finished Devices","Sensor Nodes"],"serial_prefix":"MPRS2607","attrs":{"Model":"MP-RT-01","Sensor Type":"Vibration / Runtime","Wireless Technology":"BLE","Manufacturer":"Artic Fox Systems"},"description":"Clamp-on runtime and vibration sensor for rotating equipment."},
  ],
  "assemblies": [
    {"item_code":"PCB-GW-LORA-0001","sku":"PCB-GW-LORA-0001","item_name":"LoRaWAN Gateway Control PCB Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":30,"standard_cost":4200,"batch_tracking_enabled":1,"is_manufacturable":1,"is_purchasable":0,"category_path":["IoT and Electronics","Electronic Assemblies","PCB Assemblies"],"description":"Assembled and programmed control PCB for LoRaWAN gateway."},
    {"item_code":"PCB-SEN-TH-0001","sku":"PCB-SEN-TH-0001","item_name":"Sensor Node PCB Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":40,"standard_cost":980,"batch_tracking_enabled":1,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","PCB Assemblies"],"description":"TH sensor node PCB assembly."},
    {"item_code":"PCB-EM-3PH-0001","sku":"PCB-EM-3PH-0001","item_name":"Energy Monitor PCB Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":20,"standard_cost":3100,"batch_tracking_enabled":1,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","PCB Assemblies"],"description":"Three-phase energy monitor PCB assembly."},
    {"item_code":"PCB-TAG-BLE-0001","sku":"PCB-TAG-BLE-0001","item_name":"BLE Tracker PCB Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":50,"standard_cost":310,"batch_tracking_enabled":1,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","PCB Assemblies"],"description":"BLE asset tag PCB assembly."},
    {"item_code":"PCB-GW-CELL-0001","sku":"PCB-GW-CELL-0001","item_name":"Cellular Gateway PCB Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":15,"standard_cost":5600,"batch_tracking_enabled":1,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","PCB Assemblies"],"description":"Cellular equipment gateway PCB assembly."},
    {"item_code":"ASM-ANT-HAR-0001","sku":"ASM-ANT-HAR-0001","item_name":"Antenna Harness Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":35,"standard_cost":180,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","Harness Assemblies"],"description":"Pre-terminated antenna harness for gateway products."},
    {"item_code":"ASM-ENC-ABS-0001","sku":"ASM-ENC-ABS-0001","item_name":"Enclosure Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":28,"standard_cost":420,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","Enclosure Assemblies"],"description":"Assembled ABS enclosure with gasket and mounts."},
    {"item_code":"ASM-PWR-IN-0001","sku":"ASM-PWR-IN-0001","item_name":"Power Input Harness","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":40,"standard_cost":95,"is_manufacturable":1,"category_path":["IoT and Electronics","Electronic Assemblies","Harness Assemblies"],"description":"12 V DC power input harness with fuse."},
    {"item_code":"ASM-BAT-PACK-0001","sku":"ASM-BAT-PACK-0001","item_name":"Battery Pack Assembly","item_type":"semi_finished","supply_policy":"make","uom":"PCS","opening_qty":45,"standard_cost":260,"batch_tracking_enabled":1,"expiry_tracking_enabled":1,"is_manufacturable":1,"category_path":["IoT and Electronics","Batteries and Power"],"description":"3.7 V Li-ion battery pack with protection PCB."},
  ],
  "components": [],
  "consumables": [],
  "boms": []
}

comps = [
 ("CMP-MCU-ESP32S3-001","ESP32-S3-WROOM Module",1850,120,"Microcontrollers",1),
 ("CMP-MCU-STM32-001","STM32 Microcontroller",420,200,"Microcontrollers",1),
 ("CMP-RAD-SX1262-001","SX1262 LoRa Radio Module",980,150,"Communication Modules",1),
 ("CMP-CELL-BG95-001","BG95 Cellular Module",2650,80,"Communication Modules",1),
 ("CMP-SEN-SHT40-001","SHT40 Temperature and Humidity Sensor",210,300,"Sensors",1),
 ("CMP-SEN-ACC3-001","Three-Axis Accelerometer",95,250,"Sensors",1),
 ("CMP-CT-3PH-001","Current Transformer",340,100,"Sensors",0),
 ("CMP-IC-ENERGY-001","Energy Metering IC",560,120,"Power Components",1),
 ("CMP-ANT-BLE-001","BLE Antenna",45,200,"Antennas",0),
 ("CMP-ANT-LORA-001","LoRa Antenna",120,180,"Antennas",0),
 ("CMP-ANT-LTE-001","LTE Antenna",160,100,"Antennas",0),
 ("CMP-PCB-FR4-4L-001","FR-4 Four-Layer Bare PCB",380,90,"Bare PCBs",1),
 ("CMP-ENC-ABS-001","ABS Enclosure",220,80,"Enclosures",0),
 ("CMP-ENC-PC-001","Polycarbonate Enclosure",310,60,"Enclosures",0),
 ("CMP-ENC-DIN-001","DIN-Rail Enclosure",275,70,"Enclosures",0),
 ("CMP-CON-USBC-001","USB-C Connector",28,400,"Connectors",0),
 ("CMP-CON-TERM-001","Terminal Block",18,500,"Connectors",0),
 ("CMP-CON-JST-001","JST Connector",12,500,"Connectors",0),
 ("CMP-PSU-12V2A-001","12 V 2 A Power Supply",480,90,"Power Components",0),
 ("BAT-LIION-37-001","3.7 V Lithium-Ion Battery",95,200,"Batteries and Power",1),
 ("BAT-CR2477-001","CR2477 Lithium Battery",35,300,"Batteries and Power",1),
 ("CMP-SCR-SS-001","Stainless-Steel Mounting Screws",2.5,1000,"Fasteners",0),
 ("CMP-GSK-SIL-001","Silicone Gasket",45,200,"Gaskets",0),
 ("CMP-THP-PAD-001","Thermal Pad",15,300,"Mounting Hardware",0),
 ("PKG-LBL-PROD-001","Product Label",3.5,1000,"Product Packaging",0),
 ("PKG-LBL-SER-001","Serial-Number Label",2.8,1000,"Product Packaging",0),
 ("PKG-DOC-UG-001","User Guide",8.0,500,"Product Packaging",0),
 ("PKG-CTN-CORR-001","Corrugated Shipping Carton",22.0,300,"Product Packaging",0),
 ("PKG-BAG-ESD-001","Anti-Static Bag",4.5,800,"Product Packaging",0),
 ("PKG-POUCH-BB-001","Bubble Pouch",6.0,600,"Product Packaging",0),
]
for code,name,cost,qty,leaf,batch in comps:
    parent = "Electronic Components"
    if leaf in ("Enclosures","Gaskets","Fasteners","Mounting Hardware"): parent="Mechanical Components"
    if leaf=="Batteries and Power": parent="Batteries and Power"; path=["IoT and Electronics", parent]
    elif leaf=="Product Packaging": path=["IoT and Electronics","Product Packaging"]
    else: path=["IoT and Electronics", parent, leaf]
    it={"item_code":code,"sku":code,"item_name":name,"item_type":"raw_material","supply_policy":"buy","uom":"PCS","opening_qty":qty,"standard_cost":cost,"is_purchasable":1,"is_manufacturable":0,"is_saleable":0,"batch_tracking_enabled":batch,"category_path":path,"description":name + " for IoT manufacturing."}
    if "Battery" in name:
        it["expiry_tracking_enabled"]=1
        it["item_type"]="raw_material"
        it["category_path"]=["IoT and Electronics","Batteries and Power"]
    iot["components"].append(it)

cons=[
 ("CON-SOLDER-WIRE-001","Solder Wire",450,40,"KG",120),
 ("CON-SOLDER-PASTE-001","Solder Paste",1800,25,"PCS",85),
 ("CON-IPA-001","Isopropyl Alcohol",220,30,"LTR",45),
 ("CON-COAT-CONF-001","Conformal Coating",950,20,"LTR",120),
 ("CON-HS-SLEEVE-001","Heat-Shrink Sleeve",85,50,"ROLL",25),
 ("CON-CABLE-TIE-001","Cable Tie",35,100,"PCS",8),
 ("SPR-ANT-REPL-001","Replacement Antenna",140,40,"PCS",95),
 ("SPR-PSU-REPL-001","Replacement Power Adapter",420,25,"PCS",380),
 ("SPR-ENC-COVER-001","Replacement Enclosure Cover",160,30,"PCS",110),
 ("SPR-GSK-REPL-001","Replacement Gasket",55,40,"PCS",35),
]
for code,name,qty,stock,uom,cost in cons:
    itype="consumable" if code.startswith("CON-") else "spare_part"
    path=["IoT and Electronics","Production Consumables" if itype=="consumable" else "Service Spares"]
    iot["consumables"].append({"item_code":code,"sku":code,"item_name":name,"item_type":itype,"supply_policy":"buy","uom":uom,"opening_qty":stock,"standard_cost":cost,"is_purchasable":1,"batch_tracking_enabled":1 if code.startswith("CON-") else 0,"expiry_tracking_enabled":1 if "Paste" in name or "Coating" in name or "Alcohol" in name else 0,"category_path":path,"description":name+" for production and service."})

# BOMs
iot["boms"]=[
  {"bom_code":"BOM-IOT-GW-LORA-0001","bom_name":"AstraSense LoRaWAN Gateway BOM","output_item_code":"IOT-GW-LORA-0001","lines":[
    ("PCB-GW-LORA-0001",1),("CMP-ENC-ABS-001",1),("CMP-ANT-LORA-001",1),("CMP-PSU-12V2A-001",1),("CMP-GSK-SIL-001",1),("PKG-LBL-PROD-001",1),("PKG-LBL-SER-001",1),("PKG-DOC-UG-001",1),("PKG-CTN-CORR-001",1)
  ]},
  {"bom_code":"BOM-PCB-GW-LORA-0001","bom_name":"Gateway Control PCB Assembly BOM","output_item_code":"PCB-GW-LORA-0001","lines":[
    ("CMP-PCB-FR4-4L-001",1),("CMP-MCU-ESP32S3-001",1),("CMP-RAD-SX1262-001",1),("CMP-CON-TERM-001",2),("CMP-CON-USBC-001",1)
  ]},
  {"bom_code":"BOM-IOT-SEN-TH-0001","bom_name":"ClimateNode TH Sensor BOM","output_item_code":"IOT-SEN-TH-0001","lines":[
    ("PCB-SEN-TH-0001",1),("CMP-ENC-PC-001",1),("CMP-ANT-LORA-001",1),("BAT-LIION-37-001",1),("PKG-LBL-PROD-001",1),("PKG-BAG-ESD-001",1)
  ]},
  {"bom_code":"BOM-PCB-SEN-TH-0001","bom_name":"Sensor Node PCB BOM","output_item_code":"PCB-SEN-TH-0001","lines":[
    ("CMP-PCB-FR4-4L-001",1),("CMP-MCU-ESP32S3-001",1),("CMP-SEN-SHT40-001",1),("CMP-RAD-SX1262-001",1),("CMP-CON-JST-001",2)
  ]},
  {"bom_code":"BOM-IOT-TAG-BLE-0001","bom_name":"EdgeTrack BLE Tag BOM","output_item_code":"IOT-TAG-BLE-0001","lines":[
    ("PCB-TAG-BLE-0001",1),("BAT-CR2477-001",1),("CMP-ANT-BLE-001",1),("PKG-LBL-SER-001",1),("PKG-POUCH-BB-001",1)
  ]},
  {"bom_code":"BOM-PCB-TAG-BLE-0001","bom_name":"BLE Tracker PCB BOM","output_item_code":"PCB-TAG-BLE-0001","lines":[
    ("CMP-PCB-FR4-4L-001",1),("CMP-MCU-ESP32S3-001",1),("CMP-SEN-ACC3-001",1),("CMP-ANT-BLE-001",1)
  ]},
]

(out/"IMPORT_CATALOG_IOT.json").write_text(json.dumps(iot,indent=2),encoding="utf-8")
print("FG",len(iot["finished"]),"ASM",len(iot["assemblies"]),"CMP",len(iot["components"]),"CON",len(iot["consumables"]),"BOM",len(iot["boms"]))
