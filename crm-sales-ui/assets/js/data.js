/* Standalone Sales Management mock catalog. */
window.SC_DATA = (function () {
  var owners = [
    { id: "U-01", name: "Anjali Mehta", role: "Sales Manager", team: "Team A", territory: "West", initials: "AM" },
    { id: "U-02", name: "Rohan Iyer", role: "Sales Executive", team: "Team A", territory: "West", initials: "RI" },
    { id: "U-03", name: "Priya Nair", role: "Team Lead", team: "Team B", territory: "South", initials: "PN" },
    { id: "U-04", name: "Vikram Shah", role: "Field Sales Executive", team: "Team A", territory: "North", initials: "VS" },
    { id: "U-05", name: "Meera Kapoor", role: "Sales Executive", team: "Team B", territory: "East", initials: "MK" },
    { id: "U-06", name: "Arun Desai", role: "Support Executive", team: "Support", territory: "West", initials: "AD" }
  ];

  var products = [
    { id: "PR-01", code: "SP-100", name: "Smart Plug", category: "IoT", unit: "Nos", price: 2499, tax: 18, status: "Active", types: "Retail Sales, E-commerce Sales, B2C Sales", desc: "Wi-Fi smart plug for energy monitoring." },
    { id: "PR-02", code: "IG-440", name: "Industrial Gateway", category: "IoT", unit: "Nos", price: 28500, tax: 18, status: "Active", types: "B2B Sales, Enterprise Sales, Wholesale Sales", desc: "Plant-floor gateway with dual WAN." },
    { id: "PR-03", code: "IC-500", name: "IoT Controller", category: "Controllers", unit: "Nos", price: 18500, tax: 18, status: "Active", types: "B2B Sales, Field Sales, Enterprise Sales", desc: "Line controller with 16 I/O." },
    { id: "PR-04", code: "AP-220", name: "Automation Panel", category: "Panels", unit: "Nos", price: 64000, tax: 18, status: "Active", types: "B2B Sales, Channel / Distributor Sales", desc: "Pre-wired automation panel." },
    { id: "PR-05", code: "SN-12", name: "Sensor Node", category: "IoT", unit: "Nos", price: 4200, tax: 18, status: "Active", types: "B2B Sales, Service Sales, Subscription Sales", desc: "Wireless sensor node." },
    { id: "PR-06", code: "AMC-01", name: "Annual Maintenance", category: "Services", unit: "Yr", price: 180000, tax: 18, status: "Active", types: "Service Sales, Subscription Sales", desc: "On-site AMC with 4-hour SLA." }
  ];

  var customers = [
    { id: "CUS-2026-0410", name: "Nova Automation", type: "Enterprise", industry: "Industrial IoT", territory: "North", owner: "Vikram Shah", team: "Team A", since: "02 Aug 2026", revenue: 1140000, contact: "Elena Brooks", phone: "+91 98111 33445", email: "sales@novaauto.in", city: "Gurugram", gst: "06AABCN4410Q1Z3", terms: "Net 30", credit: 2500000, priceBook: "Enterprise Price", billing: "Plot 12, Udyog Vihar, Gurugram 122016", shipping: "Same as billing" },
    { id: "CUS-2026-0412", name: "Helios Energy", type: "Enterprise", industry: "Energy", territory: "West", owner: "Anjali Mehta", team: "Team A", since: "10 Mar 2026", revenue: 420000, contact: "Ananya Rao", phone: "+91 90000 77661", email: "hello@helios.in", city: "Mumbai", gst: "27AABCH0412P1Z8", terms: "40% advance", credit: 800000, priceBook: "Enterprise Price", billing: "BKC, Mumbai 400051", shipping: "Field stores, Navi Mumbai" }
  ];

  var inquiries = [
    { id: "INQ-2026-118", company: "ABC Industries", contact: "Rahul Sharma", phone: "+91 98765 44120", email: "rahul.sharma@abcindustries.in", type: "B2B Sales", product: "IoT Controller", qty: 500, budget: 1250000, purchase: "30 Sep 2026", territory: "West", source: "Website", owner: "Anjali Mehta", team: "Team A", details: "500 Smart Controllers for Line 3 with commissioning.", status: "Converted to Opportunity", created: "12 Aug 2026", oppId: "OPP-2026-1024" },
    { id: "INQ-2026-119", company: "SmartWorks Pvt Ltd", contact: "Vikram Desai", phone: "+91 98200 11880", email: "vikram.d@smartworks.in", type: "Enterprise Sales", product: "Industrial Gateway", qty: 20, budget: 570000, purchase: "18 Sep 2026", territory: "South", source: "IndiaMART", owner: "Priya Nair", team: "Team B", details: "Chennai plant gateway cluster.", status: "Converted to Opportunity", created: "14 Aug 2026", oppId: "OPP-2041" },
    { id: "INQ-2026-120", company: "Rays Technologies", contact: "Kabir Singh", phone: "+91 97654 22001", email: "kabir.s@raystech.in", type: "Direct Sales", product: "Smart Plug", qty: 80, budget: 180000, purchase: "15 Oct 2026", territory: "West", source: "Referral", owner: "Rohan Iyer", team: "Team A", details: "Starter kit evaluation for dealer network.", status: "Need Assessment", created: "10 Aug 2026", oppId: null },
    { id: "INQ-2026-121", company: "Walk-in Retail", contact: "Dev Malhotra", phone: "+91 88990 11223", email: "dev.m@gmail.com", type: "Retail Sales", product: "Smart Plug", qty: 12, budget: 45000, purchase: "25 Aug 2026", territory: "West", source: "Walk-in", owner: "Meera Kapoor", team: "Team B", details: "Retail pack pricing.", status: "New", created: "18 Aug 2026", oppId: null },
    { id: "INQ-2026-122", company: "Apex Castings", contact: "Karan Joshi", phone: "+91 98231 44012", email: "karan.j@apexcast.in", type: "Field Sales", product: "Automation Panel", qty: 1, budget: 0, purchase: "—", territory: "West", source: "WhatsApp", owner: "Rohan Iyer", team: "Team A", details: "Shop-floor panel for melting line.", status: "Not Interested", created: "04 Aug 2026", oppId: null },
    { id: "INQ-2026-123", company: "Trade Desk", contact: "Omar Farouk", phone: "+91 98877 22110", email: "omar.f@tradedesk.in", type: "Channel / Distributor Sales", product: "Sensor Node", qty: 0, budget: 0, purchase: "—", territory: "East", source: "Justdial", owner: "Meera Kapoor", team: "Team B", details: "Duplicate of existing inquiry.", status: "Duplicate", created: "01 Aug 2026", oppId: null }
  ];

  var opportunities = [
    { id: "OPP-2026-1024", name: "500 Smart Controllers", company: "ABC Industries", customerId: null, prospect: true, contact: "Rahul Sharma", phone: "+91 98765 44120", email: "rahul.sharma@abcindustries.in", product: "IoT Controller", qty: 500, req: "500 Smart Controllers for Line 3 with commissioning", amount: 1250000, offer: 1175000, stage: "Negotiation", prob: 60, close: "30 Sep 2026", owner: "Anjali Mehta", team: "Team A", territory: "West", source: "Facebook", campaign: "Industrial Automation Campaign", last: "Today 11:20", next: "Revise quote", type: "B2B Sales", days: 6, inquiryId: "INQ-2026-118", crmLeadId: "L-2026-0542", crmOwner: "Anjali Mehta", crmScore: 82, crmDemo: "Completed · Interested", crmLastActivity: "Demo follow-up · 16 Aug", competitor: "Siemens", tags: "hot, line-3, from-crm", overdue: false, timeline: [
      { when: "12 Aug 2026", event: "Lead Created", detail: "L-2026-0542 · Facebook" },
      { when: "13 Aug 2026", event: "Assigned", detail: "Anjali Mehta" },
      { when: "14 Aug 2026", event: "First Call", detail: "Contacted Rahul Sharma" },
      { when: "15 Aug 2026", event: "Requirement Captured", detail: "500 Smart Controllers" },
      { when: "16 Aug 2026", event: "Demo Completed", detail: "Interested" },
      { when: "17 Aug 2026", event: "Qualified", detail: "Score 82%" },
      { when: "17 Aug 2026", event: "Sent to Sales", detail: "OPP-2026-1024" },
      { when: "18 Aug 2026", event: "Quotation V1", detail: "₹12,50,000" },
      { when: "18 Aug 2026", event: "Customer Negotiation", detail: "Target ₹11,00,000" }
    ] },
    { id: "OPP-2026-1025", name: "Gateway evaluation · Apex Castings", company: "Apex Castings", customerId: null, prospect: true, contact: "Karan Joshi", phone: "+91 98231 44012", email: "karan.j@apexcast.in", product: "Industrial Gateway", qty: 8, req: "8 industrial gateways for melting line", amount: 228000, offer: 210000, stage: "Negotiation", prob: 35, close: "25 Sep 2026", owner: "Rohan Iyer", team: "Team A", territory: "West", source: "WhatsApp", campaign: "", last: "Yesterday", next: "Price discussion", type: "Field Sales", days: 5, inquiryId: null, crmLeadId: "L-2026-0604", crmOwner: "Rohan Iyer", crmScore: 81, crmDemo: "Completed · Interested", crmLastActivity: "Sent to Sales", competitor: "Local panel shop", tags: "from-crm, scenario-c", overdue: false, timeline: [
      { when: "08 Aug 2026", event: "Lead Created", detail: "L-2026-0604" },
      { when: "12 Aug 2026", event: "Demo Completed", detail: "Interested" },
      { when: "13 Aug 2026", event: "Sent to Sales", detail: "OPP-2026-1025" },
      { when: "15 Aug 2026", event: "Quotation V1", detail: "₹2,28,000" }
    ] },
    { id: "OPP-2041", name: "Gateway cluster · Chennai plant", company: "SmartWorks Pvt Ltd", customerId: null, prospect: true, contact: "Vikram Desai", phone: "+91 98200 11880", email: "vikram.d@smartworks.in", product: "Industrial Gateway", qty: 20, req: "Chennai plant gateway cluster", amount: 570000, offer: 570000, stage: "Quotation", prob: 45, close: "18 Sep 2026", owner: "Priya Nair", team: "Team B", territory: "South", source: "IndiaMART", last: "Yesterday", next: "Send quote", type: "Enterprise Sales", days: 4, inquiryId: "INQ-2026-119", competitor: "—", tags: "plant", overdue: false },
    { id: "OPP-2038", name: "Nova panel rollout", company: "Nova Automation", customerId: "CUS-2026-0410", prospect: false, contact: "Meera Iyer", phone: "+91 98111 33445", email: "meera.i@novaauto.in", product: "Automation Panel", qty: 12, req: "Panel rollout for existing customer", amount: 1920000, offer: 1920000, stage: "Need Assessment", prob: 35, close: "22 Oct 2026", owner: "Vikram Shah", team: "Team A", territory: "North", source: "Repeat customer", last: "Today 09:10", next: "Confirm specs", type: "Enterprise Sales", days: 2, inquiryId: null, competitor: "—", tags: "repeat", overdue: false },
    { id: "OPP-2027", name: "Annual Maintenance", company: "Nova Automation", customerId: "CUS-2026-0410", prospect: false, contact: "Sofia Martins", phone: "+91 98111 33445", email: "sofia.m@novaauto.in", product: "Annual Maintenance", qty: 1, req: "AMC for installed gateways", amount: 200000, offer: 200000, stage: "Solution / Product Selection", prob: 40, close: "30 Nov 2026", owner: "Vikram Shah", team: "Team A", territory: "North", source: "Repeat customer", last: "Today 09:10", next: "Scope AMC", type: "Service Sales", days: 1, inquiryId: null, competitor: "—", tags: "amc", overdue: false },
    { id: "OPP-2022", name: "Nova UK gateways", company: "Nova Automation", customerId: "CUS-2026-0410", prospect: false, contact: "Elena Brooks", phone: "+44 20 7946 0991", email: "elena.b@novaauto.in", product: "Industrial Gateway", qty: 40, req: "UK plant gateway cluster", amount: 1140000, offer: 1140000, stage: "Won", prob: 100, close: "02 Aug 2026", owner: "Vikram Shah", team: "Team A", territory: "North", source: "Referral", last: "02 Aug", next: "Fulfilment", type: "Enterprise Sales", days: 0, inquiryId: null, competitor: "—", tags: "won", overdue: false, po: "NA-UK-102" },
    { id: "OPP-2026-0888", name: "Orbit loom gateways", company: "Orbit Textiles", customerId: null, prospect: true, contact: "Ravi Menon", phone: "+91 98430 11990", email: "ravi.m@orbittex.in", product: "Industrial Gateway", qty: 12, req: "12 gateways for loom monitoring", amount: 342000, offer: 320000, stage: "Lost", prob: 0, close: "11 Aug 2026", owner: "Meera Kapoor", team: "Team B", territory: "South", source: "IndiaMART", last: "11 Aug", next: "—", type: "Enterprise Sales", days: 0, inquiryId: null, competitor: "Hikvision", tags: "lost", overdue: false, lostReason: "Price" },
    { id: "OPP-2050", name: "Helios field plugs", company: "Helios Energy", customerId: "CUS-2026-0412", prospect: false, contact: "Ananya Rao", phone: "+91 90000 77661", email: "ananya.rao@helios.in", product: "Smart Plug", qty: 100, req: "100 Smart Plugs for field sites", amount: 310000, offer: 294000, stage: "Decision Pending", prob: 70, close: "05 Sep 2026", owner: "Anjali Mehta", team: "Team A", territory: "West", source: "Website", last: "Yesterday", next: "PO follow-up", type: "B2B Sales", days: 8, inquiryId: null, competitor: "—", tags: "closing", overdue: true }
  ];

  var quotes = [
    { id: "QT-7721", customer: "ABC Industries", customerId: null, oppId: "OPP-2026-1024", date: "18 Aug 2026", valid: "12 Sep 2026", amount: 1250000, discount: 75000, tax: 211500, ship: 0, total: 1386500, status: "Negotiation", owner: "Anjali Mehta", version: "V3", terms: "40% advance, balance against dispatch", delivery: "4 weeks", payment: "40% / 60%", requested: 1100000, minPrice: 1120000, versions: [
      { ver: "V1", amount: 1250000, status: "Sent", date: "12 Aug 2026" },
      { ver: "V2", amount: 1210000, status: "Revised", date: "16 Aug 2026" },
      { ver: "V3", amount: 1175000, status: "Negotiation", date: "18 Aug 2026" }
    ] },
    { id: "QT-7718", customer: "SmartWorks Pvt Ltd", customerId: null, oppId: "OPP-2041", date: "16 Aug 2026", valid: "06 Sep 2026", amount: 570000, discount: 20000, tax: 99000, ship: 8000, total: 657000, status: "Sent", owner: "Priya Nair", version: "V1", terms: "Net 30", delivery: "3 weeks", payment: "Net 30", requested: 540000, minPrice: 520000, versions: [{ ver: "V1", amount: 570000, status: "Sent", date: "16 Aug 2026" }] },
    { id: "QT-7704", customer: "Nova Automation", customerId: "CUS-2026-0410", oppId: "OPP-2038", date: "12 Aug 2026", valid: "02 Sep 2026", amount: 1920000, discount: 80000, tax: 331200, ship: 0, total: 2171200, status: "Internal Approval", owner: "Vikram Shah", version: "V1", terms: "Net 30", delivery: "6 weeks", payment: "Net 30", requested: 1800000, minPrice: 1750000, versions: [{ ver: "V1", amount: 1920000, status: "Internal Approval", date: "12 Aug 2026" }] },
    { id: "QT-7691", customer: "Nova Automation", customerId: "CUS-2026-0410", oppId: "OPP-2022", date: "20 Jul 2026", valid: "05 Aug 2026", amount: 1140000, discount: 40000, tax: 198000, ship: 0, total: 1298000, status: "Converted to Order", owner: "Vikram Shah", version: "V2", terms: "Net 30", delivery: "FOB", payment: "Net 30", requested: 1140000, minPrice: 1100000, versions: [
      { ver: "V1", amount: 1180000, status: "Revised", date: "18 Jul 2026" },
      { ver: "V2", amount: 1140000, status: "Accepted", date: "28 Jul 2026" }
    ] },
    { id: "QT-7688", customer: "Orbit Textiles", customerId: null, oppId: "OPP-2026-0888", date: "04 Aug 2026", valid: "18 Aug 2026", amount: 342000, discount: 22000, tax: 57600, ship: 0, total: 377600, status: "Rejected", owner: "Meera Kapoor", version: "V2", terms: "Advance", delivery: "3 weeks", payment: "100% advance", requested: 300000, minPrice: 318000, versions: [
      { ver: "V1", amount: 342000, status: "Sent", date: "04 Aug 2026" },
      { ver: "V2", amount: 320000, status: "Rejected", date: "11 Aug 2026" }
    ] },
    { id: "QT-7730", customer: "Helios Energy", customerId: "CUS-2026-0412", oppId: "OPP-2050", date: "17 Aug 2026", valid: "31 Aug 2026", amount: 310000, discount: 16000, tax: 52920, ship: 0, total: 346920, status: "Viewed", owner: "Anjali Mehta", version: "V1", terms: "40% advance", delivery: "2 weeks", payment: "40% / 60%", requested: 280000, minPrice: 288000, versions: [{ ver: "V1", amount: 310000, status: "Viewed", date: "17 Aug 2026" }] }
  ];

  var orders = [
    { id: "SO-436", customer: "Nova Automation", customerId: "CUS-2026-0410", deal: "OPP-2022", quote: "QT-7691", po: "NA-UK-102", date: "04 Aug 2026", value: 1298000, delivery: "30 Aug 2026", owner: "Vikram Shah", status: "Processing", invoice: "INV-2026-10031", paid: 800000, outstanding: 498000, bill: "Plot 12, Udyog Vihar", ship: "UK plant, London" },
    { id: "SO-437", customer: "Helios Energy", customerId: "CUS-2026-0412", deal: "OPP-2050", quote: "QT-7730", po: "HE-882", date: "18 Aug 2026", value: 346920, delivery: "05 Sep 2026", owner: "Anjali Mehta", status: "Approval Pending", invoice: "—", paid: 0, outstanding: 346920, bill: "BKC Mumbai", ship: "Field stores" }
  ];

  var invoices = [
    { id: "INV-2026-10031", customer: "Nova Automation", customerId: "CUS-2026-0410", order: "SO-436", date: "05 Aug 2026", due: "04 Sep 2026", amount: 1298000, paid: 800000, outstanding: 498000, status: "Partially Paid", owner: "Vikram Shah" },
    { id: "INV-2026-10018", customer: "Helios Energy", customerId: "CUS-2026-0412", order: "SO-401", date: "12 Jun 2026", due: "12 Jul 2026", amount: 420000, paid: 420000, outstanding: 0, status: "Paid", owner: "Anjali Mehta" },
    { id: "INV-2026-10040", customer: "Nova Automation", customerId: "CUS-2026-0410", order: "SO-410", date: "01 Jul 2026", due: "31 Jul 2026", amount: 186000, paid: 0, outstanding: 186000, status: "Overdue", owner: "Vikram Shah" }
  ];

  var payments = [
    { id: "PAY-884", invoice: "INV-2026-10031", customer: "Nova Automation", amount: 800000, date: "12 Aug 2026", mode: "NEFT", txn: "HDFC8821190", by: "Vikram Shah", status: "Collected" },
    { id: "PAY-861", invoice: "INV-2026-10018", customer: "Helios Energy", amount: 420000, date: "20 Jun 2026", mode: "RTGS", txn: "SBIN4410021", by: "Anjali Mehta", status: "Collected" }
  ];

  var deliveries = [
    { id: "DN-221", order: "SO-436", customer: "Nova Automation", items: "40 × Industrial Gateway", qty: 40, dispatch: "12 Aug 2026", eta: "30 Aug 2026", status: "In Transit", tracking: "BLUEDART-IN-99211", pod: "Pending" },
    { id: "DN-218", order: "SO-401", customer: "Helios Energy", items: "80 × Smart Plug", qty: 80, dispatch: "18 Jun 2026", eta: "22 Jun 2026", status: "Delivered", tracking: "DTDC-44190", pod: "Signed" }
  ];

  var returns = [
    { id: "RT-14", customer: "Helios Energy", customerId: "CUS-2026-0412", order: "SO-401", reason: "Damaged in transit", condition: "Unboxed, DOA", qty: 2, resolution: "Replacement", status: "Approved", date: "28 Jun 2026", owner: "Anjali Mehta" }
  ];

  var tickets = [
    { id: "SUP-77", customer: "Nova Automation", customerId: "CUS-2026-0410", product: "Industrial Gateway", order: "SO-436", category: "Commissioning", priority: "High", owner: "Arun Desai", sla: "4h", status: "Open", issue: "Gateway not pairing on VLAN 40", warranty: "In warranty", created: "18 Aug 2026" },
    { id: "SUP-71", customer: "Helios Energy", customerId: "CUS-2026-0412", product: "Smart Plug", order: "SO-401", category: "Warranty", priority: "Medium", owner: "Arun Desai", sla: "24h", status: "Resolved", issue: "Two units DOA — replacement shipped", warranty: "In warranty", created: "28 Jun 2026" }
  ];

  var activities = [
    { id: "ACV-12", name: "Negotiation call — ABC Industries", type: "Call", related: "Rahul Sharma / ABC Industries", relatedType: "Lead", owner: "Anjali Mehta", due: "Today 16:30", priority: "High", status: "Scheduled", reminder: "15 min", when: "2026-08-18T16:30" },
    { id: "ACV-11", name: "Quote review — SmartWorks", type: "Meeting", related: "Vikram Desai", relatedType: "Contact", owner: "Priya Nair", due: "Tomorrow 11:00", priority: "Medium", status: "Scheduled", reminder: "30 min", when: "2026-08-19T11:00" },
    { id: "ACV-10", name: "Site visit — Nova plant", type: "Task", related: "Nova Automation", relatedType: "Account", owner: "Vikram Shah", due: "Yesterday", priority: "High", status: "Overdue", reminder: "1 day", when: "2026-08-17T10:00", checkin: "09:52", checkout: "—" },
    { id: "ACV-09", name: "Product demo — Rays", type: "Meeting", related: "Kabir Singh", relatedType: "Lead", owner: "Rohan Iyer", due: "Fri 11:00", priority: "Medium", status: "In Progress", reminder: "15 min", when: "2026-08-21T11:00" },
    { id: "ACV-08", name: "Collection follow-up — Nova invoice", type: "Follow-up", related: "Elena Brooks", relatedType: "Contact", owner: "Vikram Shah", due: "Today 18:00", priority: "High", status: "Scheduled", reminder: "1 hr", when: "2026-08-18T18:00" },
    { id: "ACV-07", name: "Email recap — Rahul", type: "Task", related: "Rahul Sharma", relatedType: "Lead", owner: "Anjali Mehta", due: "Today 18:30", priority: "Low", status: "Completed", reminder: "—", when: "2026-08-18T11:20" },
    { id: "ACV-06", name: "GreenField qualification call", type: "Call", related: "Sneha Kapoor / GreenField Solar", relatedType: "Lead", owner: "Rohan Iyer", due: "Tomorrow 10:00", priority: "High", status: "Scheduled", reminder: "15 min", when: "2026-08-22T10:00" }
  ];

  var approvals = [
    { id: "AP-18", request: "Excessive discount", record: "QT-7721", customer: "ABC Industries", by: "Anjali Mehta", amount: 1250000, impact: "6% off list", reason: "Close this month", approver: "Owner / Admin", date: "18 Aug 2026", status: "Pending", level: "L2" },
    { id: "AP-17", request: "Sales order", record: "SO-437", customer: "Helios Energy", by: "Anjali Mehta", amount: 346920, impact: "Credit used ₹3.5L of ₹8L", reason: "Repeat order", approver: "Sales Manager", date: "18 Aug 2026", status: "Pending", level: "L1" },
    { id: "AP-16", request: "Below-minimum price", record: "QT-7718", customer: "SmartWorks Pvt Ltd", by: "Priya Nair", amount: 570000, impact: "Near floor", reason: "Enterprise trial", approver: "Anjali Mehta", date: "15 Aug 2026", status: "Approved", level: "L1" },
    { id: "AP-15", request: "Credit limit", record: "CUS-2026-0410", customer: "Nova Automation", by: "Vikram Shah", amount: 2500000, impact: "Limit increase +₹5L", reason: "UK rollout", approver: "Owner / Admin", date: "12 Aug 2026", status: "Sent Back", level: "L2" },
    { id: "AP-14", request: "Return / credit note", record: "RT-14", customer: "Helios Energy", by: "Anjali Mehta", amount: 4998, impact: "2 units replacement", reason: "DOA", approver: "Sales Manager", date: "28 Jun 2026", status: "Approved", level: "L1" }
  ];

  var notifications = [
    { id: "N1", title: "New inquiry assigned", body: "Walk-in Retail · Dev Malhotra.", time: "12 min ago", type: "info", unread: true, href: "#sales/inquiries" },
    { id: "N2", title: "Follow-up due", body: "ABC Industries negotiation call at 4:30 PM.", time: "1 hr ago", type: "warn", unread: true, href: "#sales/activities" },
    { id: "N3", title: "Quote viewed", body: "QT-7730 opened by Helios Energy.", time: "2 hr ago", type: "info", unread: true, href: "#sales/quotations" },
    { id: "N4", title: "Approval required", body: "6% discount on QT-7721.", time: "3 hr ago", type: "warn", unread: true, href: "#sales/approvals" },
    { id: "N5", title: "Invoice overdue", body: "INV-2026-10040 · ₹1.86L outstanding.", time: "Yesterday", type: "danger", unread: false, href: "#sales/invoices" },
    { id: "N6", title: "Target at risk", body: "Team B is at 60% of monthly target.", time: "Yesterday", type: "warn", unread: false, href: "#sales/targets" },
    { id: "N7", title: "Deal won", body: "Nova UK gateways · ₹11.40L.", time: "02 Aug", type: "ok", unread: false, href: "#sales/opportunities?view=won" }
  ];

  var sources = [
    { name: "Website", v: 18 }, { name: "IndiaMART", v: 12 }, { name: "Referral", v: 9 },
    { name: "Walk-in", v: 6 }, { name: "WhatsApp", v: 8 }, { name: "Repeat customer", v: 11 }, { name: "Import", v: 4 }
  ];

  /* CRM dashboard showcase charts (UI mock — matches Capture→Qualify layout) */
  var crmSources = [
    { name: "Facebook", v: 22 }, { name: "Instagram", v: 14 }, { name: "WhatsApp", v: 18 },
    { name: "Google Ads", v: 16 }, { name: "IndiaMART", v: 20 }, { name: "Justdial", v: 11 },
    { name: "TradeIndia", v: 9 }, { name: "Website", v: 17 }, { name: "Referral", v: 12 },
    { name: "Walk-in", v: 7 }, { name: "Manual", v: 5 }
  ];
  var crmFunnel = [
    { stage: "New", value: 88 },
    { stage: "Assigned", value: 74 },
    { stage: "Contacted", value: 58 },
    { stage: "Need Assessment", value: 41 },
    { stage: "Qualified", value: 22 },
    { stage: "Converted", value: 14 }
  ];
  var crmKpis = {
    total: 142, newLeads: 28, contacted: 58, qualified: 22, unqualified: 11,
    converted: 14, conversionPct: 10, followUps: 16, overdue: 5, response: "1.8h"
  };
  var crmTrend = {
    daily: [
      { label: "15", v: 6 }, { label: "16", v: 9 }, { label: "17", v: 7 },
      { label: "18", v: 12 }, { label: "19", v: 8 }, { label: "20", v: 11 }, { label: "21", v: 10 }
    ],
    weekly: [
      { label: "W1", v: 28 }, { label: "W2", v: 34 }, { label: "W3", v: 41 }, { label: "W4", v: 39 }
    ],
    monthly: [
      { label: "May", v: 98 }, { label: "Jun", v: 112 }, { label: "Jul", v: 124 }, { label: "Aug", v: 142 }
    ]
  };

  var trend = [
    { label: "12", v: 8 }, { label: "13", v: 11 }, { label: "14", v: 9 },
    { label: "15", v: 14 }, { label: "16", v: 12 }, { label: "17", v: 16 }, { label: "18", v: 10 }
  ];

  var pipelines = {
    "All Sales": ["New Opportunity", "Requirement Confirmation", "Need Assessment", "Solution / Product Selection", "Quotation", "Negotiation", "Decision Pending", "Won", "Lost", "On Hold"],
    "B2B Sales": ["New Opportunity", "Requirement Confirmation", "Need Assessment", "Solution / Product Selection", "Quotation", "Negotiation", "Decision Pending", "Won", "Lost", "On Hold"],
    "B2C Sales": ["New Opportunity", "Product Selection", "Quotation", "Won", "Lost"],
    "Retail Sales": ["New Opportunity", "Solution / Product Selection", "Quotation", "Won", "Lost"],
    "Wholesale Sales": ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Won", "Lost"],
    "Direct Sales": ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Won", "Lost"],
    "Channel / Distributor Sales": ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Decision Pending", "Won", "Lost"],
    "Inside Sales": ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Won", "Lost"],
    "Field Sales": ["New Opportunity", "Need Assessment", "Solution / Product Selection", "Quotation", "Negotiation", "Won", "Lost"],
    "Enterprise Sales": ["New Opportunity", "Need Assessment", "Solution / Product Selection", "Quotation", "Negotiation", "Decision Pending", "Won", "Lost", "On Hold"],
    "E-commerce Sales": ["New Opportunity", "Quotation", "Won", "Lost"],
    "Service Sales": ["New Opportunity", "Need Assessment", "Solution / Product Selection", "Quotation", "Won", "Lost"],
    "Subscription Sales": ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Won", "Lost"]
  };

  var priceBooks = [
    { id: "PB-01", name: "Standard Price", currency: "INR", skus: 6, status: "Active", from: "01 Apr 2026", until: "31 Mar 2027" },
    { id: "PB-02", name: "Retail Price", currency: "INR", skus: 6, status: "Active", from: "01 Apr 2026", until: "31 Mar 2027" },
    { id: "PB-03", name: "Wholesale Price", currency: "INR", skus: 6, status: "Active", from: "01 Apr 2026", until: "31 Mar 2027" },
    { id: "PB-04", name: "Distributor Price", currency: "INR", skus: 6, status: "Active", from: "01 Apr 2026", until: "31 Mar 2027" },
    { id: "PB-05", name: "Enterprise Price", currency: "INR", skus: 5, status: "Active", from: "01 Apr 2026", until: "31 Mar 2027" },
    { id: "PB-06", name: "Helios Contract", currency: "INR", skus: 2, status: "Active", from: "10 Mar 2026", until: "09 Mar 2027" },
    { id: "PB-07", name: "FY25 Promo", currency: "INR", skus: 3, status: "Expired", from: "01 Apr 2025", until: "31 Mar 2026" }
  ];

  var targets = [
    { scope: "Company", name: "Organisation", target: 10000000, achieved: 7250000, collection: 6200000, period: "Monthly", type: "Revenue", status: "On Track" },
    { scope: "Team", name: "Team A", target: 5000000, achieved: 3900000, collection: 3100000, period: "Monthly", type: "Revenue", status: "On Track" },
    { scope: "Team", name: "Team B", target: 3000000, achieved: 1800000, collection: 1400000, period: "Monthly", type: "Revenue", status: "At Risk" },
    { scope: "Employee", name: "Anjali Mehta", target: 2500000, achieved: 1980000, collection: 1620000, period: "Monthly", type: "Revenue", status: "On Track" },
    { scope: "Employee", name: "Rohan Iyer", target: 1200000, achieved: 640000, collection: 410000, period: "Monthly", type: "Revenue", status: "Behind" },
    { scope: "Employee", name: "Priya Nair", target: 1400000, achieved: 890000, collection: 720000, period: "Monthly", type: "Revenue", status: "At Risk" },
    { scope: "Employee", name: "Vikram Shah", target: 2200000, achieved: 2410000, collection: 1980000, period: "Monthly", type: "Revenue", status: "Exceeded" },
    { scope: "Employee", name: "Meera Kapoor", target: 900000, achieved: 420000, collection: 280000, period: "Monthly", type: "Revenue", status: "Behind" },
    { scope: "Territory", name: "West", target: 4500000, achieved: 3120000, collection: 2500000, period: "Monthly", type: "Revenue", status: "On Track" },
    { scope: "Territory", name: "North", target: 2800000, achieved: 2410000, collection: 1980000, period: "Monthly", type: "Revenue", status: "On Track" },
    { scope: "Product", name: "IoT Controller", target: 3000000, achieved: 2210000, collection: 1800000, period: "Monthly", type: "Revenue", status: "On Track" }
  ];

  opportunities.forEach(function (o) { o.customer = o.company; });

  var allQual = {
    contact: true, requirement: true, fit: true, budget: true, decision_maker: true,
    qty: true, timeline: true, demo: true, quotation: true, no_disqualifier: true
  };

  /* Journey scenarios (UI mock): A success path, B CRM nurture, C Sales lost, plus mid-funnel. */
  var crmLeads = [
    {
      id: "L-2026-0542", numeric_id: 542, company: "ABC Industries", contact: "Rahul Sharma",
      designation: "Plant Head", phone: "+91 98765 44120", phone2: "+91 98765 44121",
      email: "rahul.sharma@abcindustries.in", website: "www.abcindustries.in",
      address: "Plot 14, MIDC Phase 2", city: "Pune", state: "Maharashtra", country: "India", postal: "411019",
      product: "IoT Controller", qty: 500, budget: 1250000, estimated_value: 1250000,
      requirement: "500 Smart Controllers for Line 3 with commissioning",
      purchase: "30 Sep 2026", source: "Facebook", source_type: "Paid", campaign: "Industrial Automation Campaign",
      first_source: "Facebook", utm_source: "facebook", utm_medium: "cpc", utm_campaign: "industrial-automation",
      ad_name: "Controller Lead Ad", touchpoints: 5, sales_type: "B2B Sales", team: "Team A", tags: "hot, line-3",
      territory: "West", owner: "Anjali Mehta", temperature: "Hot", lead_score: 88,
      status: "Converted", qualification_status: "Qualified", buying_intent: "Confirmed",
      demo: "Completed", demo_outcome: "Interested", last_activity: "Demo follow-up · 16 Aug",
      next_follow_up: "—", follow_up_due: false, overdue_follow_up: false,
      created_time: "12 Aug 2026 10:14", created: "12 Aug 2026",
      origin_module: "crm", handed_to_sales: true, handed_to_sales_at: "17 Aug 2026",
      sales_opportunity_id: "OPP-2026-1024", sales_status: "Opportunity Created",
      sales_stage: "Negotiation", sales_owner: "Anjali Mehta", sales_value: 1175000,
      sales_outcome: "In Sales", customer_id: null,
      qualification: allQual,
      timeline: [
        { when: "12 Aug 2026", event: "Lead Created", detail: "Facebook campaign" },
        { when: "13 Aug 2026", event: "Assigned", detail: "Anjali Mehta" },
        { when: "14 Aug 2026", event: "First Call", detail: "Reached Rahul" },
        { when: "15 Aug 2026", event: "Need Assessment", detail: "500 controllers" },
        { when: "16 Aug 2026", event: "Demo Completed", detail: "Interested" },
        { when: "17 Aug 2026", event: "Final Qualified", detail: "Buying intent confirmed" },
        { when: "17 Aug 2026", event: "Sent to Sales", detail: "OPP-2026-1024" }
      ]
    },
    {
      id: "L-2026-0601", numeric_id: 601, company: "GreenField Solar", contact: "Sneha Kapoor",
      phone: "+91 95550 22119", email: "sneha@greenfield.in",
      product: "Sensor Node", qty: 200, budget: 840000, estimated_value: 840000,
      requirement: "200 Sensor Nodes for solar farm monitoring",
      purchase: "15 Oct 2026", source: "Website", campaign: "Solar IoT Push",
      territory: "West", owner: "Rohan Iyer", temperature: "Hot", lead_score: 90,
      status: "Qualified", qualification_status: "Qualified", buying_intent: "Confirmed",
      demo: "Completed", demo_outcome: "Interested", last_activity: "Qualification review · Today",
      next_follow_up: "Today 17:00", follow_up_due: true, overdue_follow_up: false,
      created_time: "18 Aug 2026 09:40", created: "18 Aug 2026",
      origin_module: "crm", handed_to_sales: false, sales_opportunity_id: null,
      customer_id: null,
      qualification: allQual,
      timeline: [
        { when: "18 Aug 2026", event: "Lead Created", detail: "Website form" },
        { when: "19 Aug 2026", event: "Assigned", detail: "Rohan Iyer" },
        { when: "19 Aug 2026", event: "Contacted", detail: "WhatsApp + call" },
        { when: "20 Aug 2026", event: "Demo Completed", detail: "Interested" },
        { when: "21 Aug 2026", event: "Final Qualified", detail: "Ready for Sales" }
      ]
    },
    {
      id: "L-2026-0602", numeric_id: 602, company: "Orbit Textiles", contact: "Ravi Menon",
      phone: "+91 98430 11990", email: "ravi.m@orbittex.in",
      product: "Industrial Gateway", qty: 12, budget: 342000, estimated_value: 342000,
      requirement: "12 gateways for loom monitoring",
      purchase: "—", source: "IndiaMART", campaign: "",
      territory: "South", owner: "Meera Kapoor", temperature: "Cold", lead_score: 35,
      status: "Unqualified", qualification_status: "Unqualified", buying_intent: "No",
      demo: "Completed", demo_outcome: "Not Interested", nurture_outcome: "Not interested",
      next_follow_up: "3 Months", follow_up_due: false, overdue_follow_up: false,
      last_activity: "Demo outcome · Not Interested",
      created_time: "05 Aug 2026 14:20", created: "05 Aug 2026",
      origin_module: "crm", handed_to_sales: false, sales_opportunity_id: null,
      customer_id: null,
      qualification: { contact: true, requirement: true, fit: false, budget: false, decision_maker: true, qty: true, timeline: false, demo: true, interested_demo: false, commercial: false, quotation: false },
      timeline: [
        { when: "05 Aug 2026", event: "Lead Created", detail: "IndiaMART" },
        { when: "08 Aug 2026", event: "Demo Completed", detail: "Not Interested" },
        { when: "08 Aug 2026", event: "Moved to Nurture", detail: "Follow-up in 3 months" }
      ]
    },
    {
      id: "L-2026-0603", numeric_id: 603, company: "Rays Technologies", contact: "Kabir Singh",
      phone: "+91 97654 22001", email: "kabir.s@raystech.in",
      product: "Smart Plug", qty: 80, budget: 180000, estimated_value: 180000,
      requirement: "Starter kit for dealer network",
      purchase: "15 Oct 2026", source: "Referral", campaign: "",
      territory: "West", owner: "Rohan Iyer", temperature: "Warm", lead_score: 55,
      status: "Need Assessment", qualification_status: "In Progress", buying_intent: "",
      demo: "Scheduled", demo_outcome: "", last_activity: "Requirement call",
      next_follow_up: "Tomorrow 11:00", follow_up_due: true, overdue_follow_up: false,
      created_time: "10 Aug 2026 11:05", created: "10 Aug 2026",
      origin_module: "crm", handed_to_sales: false, sales_opportunity_id: null,
      customer_id: null,
      qualification: { contact: true, requirement: true, fit: true, budget: false, decision_maker: false, qty: true, timeline: false, demo: false, interested_demo: false, commercial: false, quotation: false },
      timeline: [
        { when: "10 Aug 2026", event: "Lead Created", detail: "Referral" },
        { when: "11 Aug 2026", event: "Assigned", detail: "Rohan Iyer" },
        { when: "12 Aug 2026", event: "Contacted", detail: "First call" },
        { when: "14 Aug 2026", event: "Need Assessment", detail: "Dealer starter kit" }
      ]
    },
    {
      id: "L-2026-0604", numeric_id: 604, company: "Apex Castings", contact: "Karan Joshi",
      phone: "+91 98231 44012", email: "karan.j@apexcast.in",
      product: "Industrial Gateway", qty: 8, budget: 228000, estimated_value: 228000,
      requirement: "8 industrial gateways for melting line",
      purchase: "25 Sep 2026", source: "WhatsApp", campaign: "",
      territory: "West", owner: "Rohan Iyer", temperature: "Hot", lead_score: 84,
      status: "Converted", qualification_status: "Qualified", buying_intent: "Confirmed",
      demo: "Completed", demo_outcome: "Interested", last_activity: "In Sales negotiation",
      next_follow_up: "—", follow_up_due: false, overdue_follow_up: false,
      created_time: "08 Aug 2026 16:45", created: "08 Aug 2026",
      origin_module: "crm", handed_to_sales: true, handed_to_sales_at: "13 Aug 2026",
      sales_opportunity_id: "OPP-2026-1025", sales_status: "Opportunity Created",
      sales_stage: "Negotiation", sales_owner: "Rohan Iyer", sales_value: 210000,
      sales_outcome: "In Sales", customer_id: null,
      qualification: allQual,
      timeline: [
        { when: "08 Aug 2026", event: "Lead Created", detail: "WhatsApp" },
        { when: "12 Aug 2026", event: "Demo Completed", detail: "Interested" },
        { when: "13 Aug 2026", event: "Sent to Sales", detail: "OPP-2026-1025" }
      ]
    },
    {
      id: "L-2026-0605", numeric_id: 605, company: "Trade Desk East", contact: "Omar Farouk",
      phone: "+91 98877 22110", email: "omar.f@tradedesk.in",
      product: "Sensor Node", qty: 50, budget: 0, estimated_value: 0,
      requirement: "Exploring sensors", purchase: "—", source: "Justdial", campaign: "",
      territory: "East", owner: "Meera Kapoor", temperature: "Cold", lead_score: 20,
      status: "New", qualification_status: "Pending", buying_intent: "",
      demo: "", demo_outcome: "", last_activity: "Lead captured",
      next_follow_up: "Today 18:00", follow_up_due: true, overdue_follow_up: false,
      created_time: "20 Aug 2026 08:12", created: "20 Aug 2026",
      origin_module: "crm", handed_to_sales: false, sales_opportunity_id: null,
      customer_id: null,
      qualification: {},
      timeline: [{ when: "20 Aug 2026", event: "Lead Created", detail: "Justdial" }]
    },
    {
      id: "L-2026-0606", numeric_id: 606, company: "BrightForge Ltd", contact: "Neha Verma",
      phone: "+91 91234 55667", email: "neha@brightforge.in", product: "IoT Controller", qty: 40, budget: 620000,
      source: "Google Ads", campaign: "Controller Search", territory: "North", owner: "Vikram Shah",
      temperature: "Warm", lead_score: 62, status: "Assigned", qualification_status: "Pending",
      last_activity: "Assigned to Vikram", next_follow_up: "Today 15:30", follow_up_due: true, overdue_follow_up: false,
      created_time: "21 Aug 2026 09:05", created: "21 Aug 2026", origin_module: "crm", handed_to_sales: false
    },
    {
      id: "L-2026-0607", numeric_id: 607, company: "Metro Pack", contact: "Imran Qureshi",
      phone: "+91 99887 66554", email: "imran@metropack.in", product: "Automation Panel", qty: 2, budget: 140000,
      source: "Instagram", campaign: "Panel Reels", territory: "West", owner: "Anjali Mehta",
      temperature: "Warm", lead_score: 48, status: "Attempted Contact", qualification_status: "Pending",
      last_activity: "Call not answered ×2", next_follow_up: "Yesterday", follow_up_due: false, overdue_follow_up: true,
      created_time: "19 Aug 2026 13:22", created: "19 Aug 2026", origin_module: "crm", handed_to_sales: false
    },
    {
      id: "L-2026-0608", numeric_id: 608, company: "Coastal Foods", contact: "Priya Menon",
      phone: "+91 90123 44556", email: "priya@coastalfoods.in", product: "Sensor Node", qty: 120, budget: 480000,
      source: "TradeIndia", campaign: "", territory: "South", owner: "Priya Nair",
      temperature: "Hot", lead_score: 71, status: "Contacted", qualification_status: "In Progress",
      last_activity: "Discovery call completed", next_follow_up: "Fri 10:00", follow_up_due: true, overdue_follow_up: false,
      created_time: "17 Aug 2026 10:40", created: "17 Aug 2026", origin_module: "crm", handed_to_sales: false
    },
    {
      id: "L-2026-0609", numeric_id: 609, company: "Delta Labs", contact: "Arjun Patel",
      phone: "+91 93456 77889", email: "arjun@deltalabs.in", product: "Industrial Gateway", qty: 6, budget: 190000,
      source: "Manual", campaign: "", territory: "West", owner: "Rohan Iyer",
      temperature: "Cold", lead_score: 28, status: "Qualification", qualification_status: "In Progress",
      last_activity: "Budget unclear", next_follow_up: "Mon 12:00", follow_up_due: true, overdue_follow_up: false,
      created_time: "16 Aug 2026 15:10", created: "16 Aug 2026", origin_module: "crm", handed_to_sales: false
    },
    {
      id: "L-2026-0610", numeric_id: 610, company: "Skyline Retail", contact: "Tara Joshi",
      phone: "+91 98700 11223", email: "tara@skylineretail.in", product: "Smart Plug", qty: 200, budget: 420000,
      source: "Walk-in", campaign: "", territory: "West", owner: "Meera Kapoor",
      temperature: "Dead", lead_score: 5, status: "Lost", qualification_status: "Unqualified",
      last_activity: "Closed — no budget", next_follow_up: "—", follow_up_due: false, overdue_follow_up: false,
      created_time: "02 Aug 2026 12:00", created: "02 Aug 2026", origin_module: "crm", handed_to_sales: false
    }
  ];

  var crmAccounts = [
    { id: "ACC-CRM-01", name: "ABC Industries", industry: "Manufacturing", customer_type: "Prospect", type: "CRM Account", phone: "+91 98765 44120", email: "accounts@abc.in", territory: "West", owner: "Anjali Mehta", contacts_count: 1, open_opps: 1, lifetime_revenue: 0, status: "Active", since: "2025", last_interaction: "Today", next_activity: "Negotiation call", origin_module: "crm", linkedLeadId: "L-2026-0542" },
    { id: "ACC-CRM-02", name: "GreenField Solar", industry: "Energy", customer_type: "Prospect", type: "CRM Account", phone: "+91 95550 22119", email: "hello@greenfield.in", territory: "West", owner: "Rohan Iyer", contacts_count: 1, open_opps: 0, lifetime_revenue: 0, status: "Active", since: "2026", last_interaction: "Yesterday", next_activity: "Send to Sales", origin_module: "crm", linkedLeadId: "L-2026-0601" },
    { id: "ACC-CRM-03", name: "Apex Castings", industry: "Metals", customer_type: "Prospect", type: "CRM Account", phone: "+91 98231 44012", email: "ops@apexcast.in", territory: "West", owner: "Rohan Iyer", contacts_count: 1, open_opps: 1, lifetime_revenue: 0, status: "Active", since: "2026", last_interaction: "2 days ago", next_activity: "Price discussion", origin_module: "crm", linkedLeadId: "L-2026-0604" },
    { id: "ACC-CRM-04", name: "Nova Automation", industry: "Industrial IoT", customer_type: "Customer", type: "CRM Account", phone: "+91 98111 33445", email: "sales@novaauto.in", territory: "North", owner: "Vikram Shah", contacts_count: 1, open_opps: 2, lifetime_revenue: 1140000, status: "Active", since: "2024", last_interaction: "Today", next_activity: "AMC renewal", origin_module: "crm" }
  ];
  var crmContacts = [
    { id: "CT-1001", name: "Rahul Sharma", account: "ABC Industries", account_id: "ACC-CRM-01", email: "rahul.sharma@abcindustries.in", phone: "+91 98765 44120", designation: "Plant Head", owner: "Anjali Mehta", last_activity: "Demo follow-up", created: "12 Aug 2026" },
    { id: "CT-1002", name: "Sneha Kapoor", account: "GreenField Solar", account_id: "ACC-CRM-02", email: "sneha@greenfield.in", phone: "+91 95550 22119", designation: "Procurement", owner: "Rohan Iyer", last_activity: "Qualification", created: "18 Aug 2026" },
    { id: "CT-1003", name: "Karan Joshi", account: "Apex Castings", account_id: "ACC-CRM-03", email: "karan.j@apexcast.in", phone: "+91 98231 44012", designation: "Maintenance Lead", owner: "Rohan Iyer", last_activity: "Negotiation", created: "08 Aug 2026" },
    { id: "CT-1004", name: "Elena Brooks", account: "Nova Automation", account_id: "ACC-CRM-04", email: "elena@novaauto.in", phone: "+91 98111 33445", designation: "Director", owner: "Vikram Shah", last_activity: "Order follow-up", created: "02 Aug 2026" }
  ];

  return {
    owners: owners, products: products, customers: customers, inquiries: inquiries,
    crmLeads: crmLeads, crmAccounts: crmAccounts, crmContacts: crmContacts, crmCampaigns: [
      { id: "CMP-01", name: "Industrial Automation Campaign", channel: "Facebook", start: "01 Aug 2026", end: "31 Aug 2026", budget: 250000, leads: 42, qualified: 12, opportunities: 5, won: 1, revenue: 1175000, roi: 370, status: "Active" },
      { id: "CMP-02", name: "Solar IoT Push", channel: "Website", start: "10 Aug 2026", end: "30 Sep 2026", budget: 80000, leads: 18, qualified: 4, opportunities: 1, won: 0, revenue: 0, roi: 0, status: "Active" },
      { id: "CMP-03", name: "IndiaMART Gateway Ads", channel: "IndiaMART", start: "01 Jul 2026", end: "31 Jul 2026", budget: 120000, leads: 55, qualified: 9, opportunities: 3, won: 0, revenue: 0, roi: -100, status: "Paused" }
    ],
    _crmLeadSeed: crmLeads, _crmAccountSeed: crmAccounts, _crmContactSeed: crmContacts,
    opportunities: opportunities, quotes: quotes, orders: orders, invoices: invoices,
    payments: payments, deliveries: deliveries, returns: returns, tickets: tickets,
    activities: activities, approvals: approvals, notifications: notifications,
    sources: sources, crmSources: crmSources, crmFunnel: crmFunnel, crmKpis: crmKpis, crmTrend: crmTrend,
    trend: trend, pipelines: pipelines, priceBooks: priceBooks, targets: targets,
    salesTypes: ["All Sales", "B2B Sales", "B2C Sales", "Retail Sales", "Wholesale Sales", "Direct Sales", "Channel / Distributor Sales", "Inside Sales", "Field Sales", "Enterprise Sales", "E-commerce Sales", "Service Sales", "Subscription Sales"],
    roles: ["Owner / Admin", "Sales Manager", "Team Lead", "Sales Executive", "Field Sales Executive", "Finance Viewer", "Support Executive"],
    inquiryStatuses: ["New", "Assigned", "Contacted", "Need Assessment", "Converted to Opportunity", "Not Interested", "Duplicate", "Closed"],
    quoteStatuses: ["Draft", "Internal Approval", "Sent", "Viewed", "Negotiation", "Accepted", "Rejected", "Expired", "Converted to Order"],
    orderStatuses: ["Draft", "Approval Pending", "Confirmed", "Processing", "Partially Fulfilled", "Fulfilled", "Invoiced", "Closed", "On Hold", "Cancelled"],
    taxes: ["GST 18%", "GST 12%", "GST 5%", "Exempt"],
    currencies: ["INR", "USD", "EUR"],
    paymentTerms: ["100% advance", "40% advance, balance against dispatch", "Net 15", "Net 30", "Net 45"],
    deliveryTerms: ["Ex-works", "FOR destination", "FOB", "4 weeks", "6 weeks"]
  };
})();
