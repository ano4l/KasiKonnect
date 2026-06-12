from __future__ import annotations

from pathlib import Path
import zipfile

from docx import Document
from docx.enum.section import WD_SECTION_START
from docx.enum.table import WD_ALIGN_VERTICAL, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


ROOT = Path(__file__).resolve().parent
SCREENSHOTS = ROOT / "screenshots"
OUT = ROOT / "KasiKonnect-Deliverable-3-User-Manual.docx"

ACCENT = "5B3FF2"
ACCENT_DARK = "1F4D78"
HEADING = "2E74B5"
MUTED = "666A7A"
TABLE_FILL = "E8EEF5"
LIGHT_FILL = "F4F6F9"
BORDER = "D8DEE8"


TECH_STACK = [
    ("Front end", "HTML5", "Structures pages, forms, listing cards, navigation, tables, and admin layouts."),
    ("Styling", "CSS3", "Responsive UI, marketplace cards, forms, badges, dashboards, and mobile behavior."),
    ("Client scripting", "Vanilla JavaScript", "Navigation toggles, validation, galleries, filters, and confirmation prompts."),
    ("Back end", "PHP", "Processes accounts, listings, offers, messaging, bookings, disputes, and admin actions."),
    ("Database access", "PDO MySQL", "Uses prepared statements for secure database queries."),
    ("Database", "MySQL 8.0 / MySQL 5.7+ / MariaDB 10.3+", "Stores users, roles, listings, images, offers, messages, bookings, and disputes."),
    ("Web server", "Apache 2.4", "Serves PHP pages and static assets."),
    ("Local runtime", "Docker Compose", "Runs the PHP/Apache web service and MySQL database for demo and development."),
    ("Icons", "lucide-static", "Provides SVG icons used throughout the UI."),
    ("Uploads", "Local uploads/listings folder", "Stores validated listing images."),
    ("Optional deployment area", "Supabase + Vercel", "Repository includes a static Supabase/Vercel app for auth, database, storage, and Edge Function workflows."),
]


CUSTOMER_FEATURES = [
    ("Registration and login", "Create an account, sign in, and end a session securely.", "register.php, login.php, logout.php"),
    ("Marketplace browsing", "Browse, search, filter, sort, and open active listings.", "index.php, browse.php, listing.php"),
    ("Listing creation", "Create sale, swap, and TimeBox service listings with optional images.", "create-listing.php"),
    ("Own listing management", "Edit or remove listings created by the logged-in user.", "my-listings.php, edit-listing.php, delete-listing.php"),
    ("Offers and negotiation", "Submit price offers or swap proposals, then track received and sent offers.", "make-offer.php, offers.php, offer-action.php"),
    ("Bartering", "Browse swap listings and create barter-specific posts.", "bartering.php"),
    ("Messaging", "Use listing-linked inbox threads and conversation messages.", "inbox.php, conversation.php"),
    ("TimeBox bookings", "Book service slots, manage availability, and view booking history.", "listing.php, book-slot.php, manage-availability.php, my-bookings.php"),
    ("Profile", "View and update profile details and user activity.", "profile.php, edit-profile.php"),
    ("Reports", "Submit listing, user, transaction, booking, or offer reports for admin review.", "report.php"),
]


ADMIN_FEATURES = [
    ("Dashboard", "View live platform totals and recent activity.", "admin/index.php"),
    ("Users", "Search, suspend, and reactivate user accounts.", "admin/users.php"),
    ("Listings", "Search, filter, remove, and restore marketplace listings.", "admin/listings.php"),
    ("Categories", "Add, edit, and delete listing categories.", "admin/categories.php"),
    ("Offers", "Monitor all price and swap offers across the platform.", "admin/offers.php"),
    ("Bookings", "Monitor all service bookings across the platform.", "admin/bookings.php"),
    ("Disputes", "Review reports, update status, and record admin notes.", "admin/disputes.php"),
    ("Roles and permissions", "Assign roles and review permission coverage.", "admin/roles.php"),
]


SCREEN_SECTIONS = [
    {
        "heading": "Public access",
        "purpose": "Visitors can understand the marketplace, register, and sign in before accessing protected customer features.",
        "items": [
            ("Open the public landing page", [
                "Open the application URL.",
                "Review the public marketplace introduction.",
                "Use Register or Sign in to continue.",
            ], "01-public-home.png"),
            ("Register a new account", [
                "Select Register.",
                "Enter username, full name, email address, password, and confirmation.",
                "Submit the form to create the account.",
            ], "02-register-account.png"),
            ("Sign in", [
                "Select Sign in.",
                "Enter username or email and password.",
                "Submit the form to open the logged-in marketplace.",
            ], "03-login-screen.png"),
        ],
    },
    {
        "heading": "Customer marketplace workflows",
        "purpose": "Customers can buy, sell, swap, book services, message other users, and report problems.",
        "items": [
            ("Use the marketplace home", [
                "Review active listing totals and quick actions.",
                "Use the search bar to find campus deals, swaps, or services.",
                "Open Create, Barter board, Offers, Listings, or Inbox from the navigation.",
            ], "04-customer-marketplace-home.png"),
            ("Browse and filter listings", [
                "Open Listings.",
                "Enter a keyword if needed.",
                "Filter by type, category, location, or sort order.",
                "Select Search and open a listing card.",
            ], "05-customer-browse-listings.png"),
            ("Filter for services", [
                "Open Listings.",
                "Set type to Service.",
                "Search and choose a TimeBox service listing.",
            ], "06-customer-service-filter.png"),
            ("Review a sale listing", [
                "Open a sale listing from the marketplace.",
                "Check images, seller, location, condition, price, and description.",
                "Choose Make Offer or report the listing if necessary.",
            ], "07-customer-sale-listing-detail.png"),
            ("Make a price offer", [
                "Open a sale listing.",
                "Select Make Offer.",
                "Enter the offer amount and optional seller message.",
                "Submit the offer and monitor the result under Offers.",
            ], "08-customer-make-price-offer.png"),
            ("Use the barter board", [
                "Open Bartering.",
                "Search or filter swap listings.",
                "Review what each owner wants in exchange.",
                "Select Propose swap when a trade is suitable.",
            ], "09-customer-bartering.png"),
            ("Create a listing", [
                "Select Create.",
                "Choose Item for Sale, Swap Item, or TimeBox Service.",
                "Enter title, description, category, location, and type-specific fields.",
                "Upload images if available and create the listing.",
            ], "10-customer-create-listing.png"),
            ("Manage offers", [
                "Open Offers.",
                "Review received offers and sent offers.",
                "Accept, reject, or cancel offers where the action is available.",
            ], "11-customer-offers.png"),
            ("Open the inbox", [
                "Open Inbox.",
                "Review conversation previews and unread indicators.",
                "Select a thread to continue the conversation.",
            ], "12-customer-inbox.png"),
            ("Send a message", [
                "Open a conversation.",
                "Read the existing thread.",
                "Type a response and select Send.",
            ], "13-customer-conversation.png"),
            ("View a TimeBox service", [
                "Open a service listing.",
                "Review duration, service price, provider, and available slots.",
                "Select an available slot to book.",
            ], "14-customer-timebox-service-detail.png"),
            ("Book a TimeBox slot", [
                "Confirm the selected slot details.",
                "Add notes for the provider if needed.",
                "Select Confirm Booking.",
            ], "15-customer-book-slot.png"),
            ("Review bookings", [
                "Open My Bookings.",
                "Check buyer and seller/service-provider bookings.",
                "Use available status actions where permitted.",
            ], "16-customer-my-bookings.png"),
            ("View the profile", [
                "Open the username/profile link.",
                "Review profile details and active listings.",
                "Edit profile details when contact or location information changes.",
            ], "17-customer-profile.png"),
            ("Submit a report", [
                "Open the report form from a listing or related workflow.",
                "Choose the dispute type.",
                "Enter the related IDs, subject, and detailed description.",
                "Submit for administrator review.",
            ], "18-customer-report-form.png"),
        ],
    },
    {
        "heading": "Administrator workflows",
        "purpose": "Administrators manage platform activity, content, reports, categories, and access control.",
        "items": [
            ("Review the admin dashboard", [
                "Sign in as an administrator.",
                "Open Admin or /admin/.",
                "Review platform counters, recent listings, and trust queue activity.",
            ], "19-admin-dashboard.png"),
            ("Manage users", [
                "Open Users.",
                "Search for an account.",
                "Suspend or activate accounts based on platform rules.",
            ], "20-admin-users.png"),
            ("Manage listings", [
                "Open Listings.",
                "Search or filter by status/type.",
                "Remove unsuitable listings or restore valid listings.",
            ], "21-admin-listings.png"),
            ("Manage categories", [
                "Open Categories.",
                "Add a new category with name, slug, and description.",
                "Edit or delete categories when needed.",
            ], "22-admin-categories.png"),
            ("Monitor offers", [
                "Open Offers.",
                "Filter by offer status.",
                "Review buyer, seller, listing, amount, message, and status.",
            ], "23-admin-offers.png"),
            ("Monitor bookings", [
                "Open Bookings.",
                "Filter by booking status.",
                "Review service, buyer, seller, date, time, price, and status.",
            ], "24-admin-bookings.png"),
            ("Review disputes", [
                "Open Disputes.",
                "Filter by status.",
                "Open reports that require investigation.",
            ], "25-admin-disputes.png"),
            ("Resolve a dispute", [
                "Open a dispute detail page.",
                "Review reporter, reported user, related listing, subject, and description.",
                "Set the status and add admin notes.",
                "Save the update.",
            ], "26-admin-dispute-detail.png"),
            ("Manage roles and permissions", [
                "Open Roles and Permissions.",
                "Review defined roles and permissions.",
                "Assign only the access each user needs.",
                "Remove role assignments that are no longer required.",
            ], "27-admin-roles-permissions.png"),
        ],
    },
]


def hex_to_rgb(value: str) -> RGBColor:
    value = value.lstrip("#")
    return RGBColor(int(value[0:2], 16), int(value[2:4], 16), int(value[4:6], 16))


def set_cell_shading(cell, fill: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for m, v in {"top": top, "start": start, "bottom": bottom, "end": end}.items():
        node = tc_mar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def set_cell_width(cell, width_dxa: int) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_w = tc_pr.find(qn("w:tcW"))
    if tc_w is None:
        tc_w = OxmlElement("w:tcW")
        tc_pr.append(tc_w)
    tc_w.set(qn("w:w"), str(width_dxa))
    tc_w.set(qn("w:type"), "dxa")


def set_table_geometry(table, widths_dxa: list[int]) -> None:
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    tbl_w = tbl_pr.find(qn("w:tblW"))
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:w"), str(sum(widths_dxa)))
    tbl_w.set(qn("w:type"), "dxa")

    tbl_ind = tbl_pr.find(qn("w:tblInd"))
    if tbl_ind is None:
        tbl_ind = OxmlElement("w:tblInd")
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:w"), "120")
    tbl_ind.set(qn("w:type"), "dxa")

    tbl_layout = tbl_pr.find(qn("w:tblLayout"))
    if tbl_layout is None:
        tbl_layout = OxmlElement("w:tblLayout")
        tbl_pr.append(tbl_layout)
    tbl_layout.set(qn("w:type"), "fixed")

    existing_grid = tbl.tblGrid
    if existing_grid is not None:
        tbl.remove(existing_grid)
    grid = OxmlElement("w:tblGrid")
    for w in widths_dxa:
        col = OxmlElement("w:gridCol")
        col.set(qn("w:w"), str(w))
        grid.append(col)
    tbl.insert(1, grid)

    for row in table.rows:
        for idx, cell in enumerate(row.cells):
            if idx < len(widths_dxa):
                set_cell_width(cell, widths_dxa[idx])
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            set_cell_margins(cell)


def set_repeat_table_header(row) -> None:
    tr_pr = row._tr.get_or_add_trPr()
    tbl_header = OxmlElement("w:tblHeader")
    tbl_header.set(qn("w:val"), "true")
    tr_pr.append(tbl_header)


def add_page_number(paragraph) -> None:
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = " PAGE "
    fld_sep = OxmlElement("w:fldChar")
    fld_sep.set(qn("w:fldCharType"), "separate")
    text = OxmlElement("w:t")
    text.text = "1"
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.extend([fld_begin, instr, fld_sep, text, fld_end])


def set_keep(paragraph, with_next=False, lines=True) -> None:
    p_pr = paragraph._p.get_or_add_pPr()
    if with_next:
        p_pr.append(OxmlElement("w:keepNext"))
    if lines:
        p_pr.append(OxmlElement("w:keepLines"))


def set_doc_core(doc: Document) -> None:
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    normal.font.size = Pt(11)
    normal.font.color.rgb = hex_to_rgb("151723")
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.25

    for name, size, color, before, after in [
        ("Heading 1", 16, HEADING, 18, 10),
        ("Heading 2", 13, HEADING, 14, 7),
        ("Heading 3", 12, ACCENT_DARK, 10, 5),
    ]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
        style.font.size = Pt(size)
        style.font.bold = True
        style.font.color.rgb = hex_to_rgb(color)
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.keep_with_next = True

    caption = styles.add_style("Figure Caption", 1)
    caption.font.name = "Calibri"
    caption._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    caption.font.size = Pt(9)
    caption.font.italic = True
    caption.font.color.rgb = hex_to_rgb(MUTED)
    caption.paragraph_format.space_before = Pt(2)
    caption.paragraph_format.space_after = Pt(10)
    caption.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.CENTER

    callout = styles.add_style("Manual Callout", 1)
    callout.font.name = "Calibri"
    callout._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    callout.font.size = Pt(10.5)
    callout.font.color.rgb = hex_to_rgb("1B2140")
    callout.paragraph_format.space_before = Pt(4)
    callout.paragraph_format.space_after = Pt(8)
    callout.paragraph_format.line_spacing = 1.25

    meta = styles.add_style("Manual Metadata", 1)
    meta.font.name = "Calibri"
    meta._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    meta.font.size = Pt(10)
    meta.font.color.rgb = hex_to_rgb(MUTED)
    meta.paragraph_format.space_after = Pt(4)


def add_footer(doc: Document) -> None:
    for section in doc.sections:
        section.different_first_page_header_footer = True
        footer = section.footer
        paragraph = footer.paragraphs[0]
        paragraph.text = "KasiKonnect User Manual - Deliverable 3 | Page "
        paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        for run in paragraph.runs:
            run.font.size = Pt(9)
            run.font.color.rgb = hex_to_rgb(MUTED)
        add_page_number(paragraph)


def add_heading(doc: Document, text: str, level: int = 1):
    paragraph = doc.add_heading(text, level=level)
    set_keep(paragraph, with_next=True)
    return paragraph


def add_callout(doc: Document, label: str, body: str) -> None:
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_geometry(table, [9360])
    table.style = "Table Grid"
    cell = table.cell(0, 0)
    set_cell_shading(cell, LIGHT_FILL)
    p = cell.paragraphs[0]
    p.style = "Manual Callout"
    r = p.add_run(label + ": ")
    r.bold = True
    r.font.color.rgb = hex_to_rgb(ACCENT_DARK)
    p.add_run(body)


def add_table(doc: Document, headers: list[str], rows: list[tuple[str, ...]], widths_dxa: list[int]) -> None:
    table = doc.add_table(rows=1, cols=len(headers))
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.style = "Table Grid"
    set_table_geometry(table, widths_dxa)
    hdr = table.rows[0]
    set_repeat_table_header(hdr)
    for i, header in enumerate(headers):
        cell = hdr.cells[i]
        set_cell_shading(cell, TABLE_FILL)
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        run = p.add_run(header)
        run.bold = True
        run.font.size = Pt(9.5)
        run.font.color.rgb = hex_to_rgb("1F2A44")
    for row_data in rows:
        cells = table.add_row().cells
        for i, value in enumerate(row_data):
            p = cells[i].paragraphs[0]
            p.paragraph_format.space_after = Pt(2)
            run = p.add_run(str(value))
            run.font.size = Pt(9.5)
            if i == 0:
                run.bold = True
    doc.add_paragraph()


def add_bullets(doc: Document, items: list[str]) -> None:
    for item in items:
        p = doc.add_paragraph(item, style="List Bullet")
        p.paragraph_format.left_indent = Inches(0.375)
        p.paragraph_format.first_line_indent = Inches(-0.188)
        p.paragraph_format.space_after = Pt(4)
        p.paragraph_format.line_spacing = 1.25


def add_steps(doc: Document, steps: list[str]) -> None:
    for step in steps:
        p = doc.add_paragraph(step, style="List Number")
        p.paragraph_format.left_indent = Inches(0.375)
        p.paragraph_format.first_line_indent = Inches(-0.188)
        p.paragraph_format.space_after = Pt(4)
        p.paragraph_format.line_spacing = 1.25


def add_figure(doc: Document, filename: str, caption: str) -> None:
    image_path = SCREENSHOTS / filename
    if not image_path.exists():
        raise FileNotFoundError(image_path)
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_keep(p, with_next=True)
    run = p.add_run()
    run.add_picture(str(image_path), width=Inches(6.25))
    drawing = run._r.xpath(".//w:drawing")
    if drawing:
        doc_pr = drawing[0].xpath(".//wp:docPr")
        if doc_pr:
            doc_pr[0].set("title", caption)
            doc_pr[0].set("descr", f"Screenshot: {caption}")
    cap = doc.add_paragraph(caption, style="Figure Caption")
    set_keep(cap)


def add_cover(doc: Document) -> None:
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(4)
    r = p.add_run("KasiKonnect")
    r.bold = True
    r.font.size = Pt(18)
    r.font.color.rgb = hex_to_rgb(ACCENT)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.paragraph_format.space_before = Pt(40)
    title.paragraph_format.space_after = Pt(8)
    r = title.add_run("Deliverable 3 User Manual")
    r.bold = True
    r.font.size = Pt(30)
    r.font.color.rgb = hex_to_rgb("0B1020")

    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    subtitle.paragraph_format.space_after = Pt(18)
    r = subtitle.add_run("Customer and Administrator Operating Guide")
    r.font.size = Pt(15)
    r.font.color.rgb = hex_to_rgb(MUTED)

    add_callout(
        doc,
        "Purpose",
        "This manual instructs users on how to use the KasiKonnect web application effectively. It documents the technical stack, platform features, and role-specific step-by-step procedures with screenshots.",
    )

    add_heading(doc, "Submission Metadata", 2)
    add_table(
        doc,
        ["Field", "Value"],
        [
            ("Application", "KasiKonnect C2C Marketplace"),
            ("Deliverable", "Deliverable 3 - User Manual"),
            ("Criterion", "3.1 User Manual"),
            ("Prepared from", "Current running PHP/MySQL Docker application"),
            ("Screenshot date", "2026-06-12"),
            ("Screenshot coverage", "27 live screenshots covering public, customer, and admin workflows"),
        ],
        [2700, 6660],
    )
    doc.add_page_break()


def add_contents(doc: Document) -> None:
    add_heading(doc, "Contents and Marking Alignment", 1)
    add_table(
        doc,
        ["Manual Area", "Assessment Evidence"],
        [
            ("Technical stack", "Detailed list of PHP, MySQL, JavaScript, Apache, Docker, security, upload, and optional Supabase/Vercel technologies."),
            ("System features", "Feature breakdown for customers and administrators, including route/page mapping."),
            ("Operational guide", "Step-by-step task instructions for public visitors, customers, sellers, service providers, and administrators."),
            ("Screenshots", "Each major task includes a live screenshot captured from the application."),
            ("Submission package", "Markdown source files, feature matrix, checklist, screenshot index, screenshots, and this DOCX manual."),
        ],
        [2600, 6760],
    )
    add_callout(
        doc,
        "Annotation note",
        "Screenshots are intentionally clean and unannotated. Captions and numbered steps identify the relevant interface areas without risking inaccurate arrows or circles.",
    )
    add_heading(doc, "Recommended Reading Path", 2)
    add_steps(
        doc,
        [
            "Start with the Technical Stack section to understand the technologies and runtime.",
            "Read System Features to understand what each user role can do.",
            "Use the Customer Operational Guide for normal marketplace tasks.",
            "Use the Administrator Operational Guide for back-office control and moderation tasks.",
            "Refer to the Screenshot Index in the folder when locating image files directly.",
        ],
    )
    doc.add_page_break()


def add_technical_stack(doc: Document) -> None:
    add_heading(doc, "1. Technical Stack", 1)
    doc.add_paragraph(
        "KasiKonnect is primarily a PHP/MySQL consumer-to-consumer marketplace. The running local application uses Docker Compose to host Apache/PHP and MySQL. The repository also includes an optional Supabase/Vercel static application area for a deployment-oriented variant."
    )
    add_table(doc, ["Layer", "Technology", "Purpose"], TECH_STACK, [1850, 2500, 5010])

    add_heading(doc, "Security and Access Control", 2)
    add_table(
        doc,
        ["Security Area", "Implementation"],
        [
            ("Password handling", "Passwords are hashed with password_hash() and checked with password_verify()."),
            ("Session control", "PHP sessions store logged-in user identity."),
            ("Authorization", "Role-based access control uses roles, permissions, requireAdmin(), and requirePermission()."),
            ("Database safety", "PDO prepared statements reduce SQL injection risk."),
            ("CSRF protection", "Forms include CSRF tokens and server-side verification."),
            ("Output safety", "Displayed values are escaped before being written into HTML."),
            ("Uploads", "Image uploads validate MIME type, file size, and allowed formats."),
        ],
        [2600, 6760],
    )
    doc.add_page_break()


def add_system_features(doc: Document) -> None:
    add_heading(doc, "2. System Features", 1)
    add_heading(doc, "Customer Features", 2)
    add_table(doc, ["Feature", "Purpose", "Main Pages"], CUSTOMER_FEATURES, [2300, 4660, 2400])

    add_heading(doc, "Administrator Features", 2)
    add_table(doc, ["Feature", "Purpose", "Main Pages"], ADMIN_FEATURES, [2300, 4660, 2400])

    add_heading(doc, "Roles", 2)
    add_table(
        doc,
        ["Role", "User Type", "Access Level"],
        [
            ("user", "Standard customer, buyer, seller, or service provider", "Marketplace, listings, offers, messaging, bookings, reports, and profile."),
            ("moderator", "Content or dispute reviewer", "Limited admin access for listings, disputes, offers, and bookings."),
            ("admin", "Platform administrator", "Full admin access, including users, listings, categories, disputes, roles, offers, and bookings."),
        ],
        [1500, 3300, 4560],
    )
    doc.add_page_break()


def add_operational_guides(doc: Document) -> None:
    add_heading(doc, "3. Operational Guide", 1)
    doc.add_paragraph(
        "This section explains how to perform the main tasks in the web application. Each task includes the expected outcome and a screenshot from the running system."
    )
    figure_no = 1
    for section in SCREEN_SECTIONS:
        add_heading(doc, section["heading"], 2)
        doc.add_paragraph(section["purpose"])
        for title, steps, image in section["items"]:
            add_heading(doc, title, 3)
            add_steps(doc, steps)
            add_figure(doc, image, f"Figure {figure_no}: {title}.")
            figure_no += 1
    doc.add_page_break()


def add_scenarios_and_troubleshooting(doc: Document) -> None:
    add_heading(doc, "4. Common User Scenarios", 1)
    scenarios = [
        ("Buyer purchases an item", ["Sign in.", "Open Listings.", "Search for the item.", "Open the listing detail page.", "Make an offer.", "Track the offer under Offers.", "Use Inbox to arrange next steps."]),
        ("Seller publishes an item", ["Sign in.", "Select Create.", "Choose Item for Sale.", "Enter details and upload images.", "Create the listing.", "Monitor Offers and Inbox."]),
        ("User proposes a swap", ["Open Bartering.", "Find a suitable swap listing.", "Select Propose swap.", "Describe the item being offered.", "Submit and track the proposal under Offers."]),
        ("Customer books a service", ["Filter Listings by Service.", "Open a TimeBox service.", "Select an available slot.", "Confirm the booking.", "Track status under My Bookings."]),
        ("Admin resolves a report", ["Open Admin.", "Select Disputes.", "Open a report.", "Review details.", "Update status and admin notes.", "Remove content or suspend a user if required."]),
    ]
    for title, steps in scenarios:
        add_heading(doc, title, 2)
        add_steps(doc, steps)

    add_heading(doc, "5. Troubleshooting", 1)
    add_table(
        doc,
        ["Problem", "Likely Cause", "Action"],
        [
            ("Cannot log in", "Wrong credentials or suspended account", "Re-enter details or contact an administrator."),
            ("Image will not upload", "File type or file size is not allowed", "Use JPG, PNG, GIF, or WebP within the configured size limit."),
            ("No search results", "Filters are too narrow", "Clear filters or use broader keywords."),
            ("Admin page blocked", "User lacks admin permission", "Sign in with an admin account or assign the correct role."),
            ("Cannot book a slot", "Slot is booked, invalid, or belongs to own listing", "Choose another available slot."),
            ("Offer action unavailable", "User is not allowed to act or offer is no longer pending", "Check offer status and user role."),
        ],
        [2300, 3400, 3660],
    )

    add_heading(doc, "6. Submission Checklist", 1)
    add_table(
        doc,
        ["Check", "Status"],
        [
            ("Comprehensive folder named deliverable 3 exists", "Complete"),
            ("Technical stack documented", "Complete"),
            ("System features documented for customers and administrators", "Complete"),
            ("Step-by-step operational guide provided", "Complete"),
            ("Screenshots included and referenced", "Complete - 27 screenshots"),
            ("Enhanced DOCX manual generated", "Complete"),
        ],
        [6200, 3160],
    )


def add_structural_metadata(doc: Document) -> None:
    props = doc.core_properties
    props.title = "KasiKonnect Deliverable 3 User Manual"
    props.subject = "User manual for the KasiKonnect C2C marketplace"
    props.author = "KasiKonnect"
    props.keywords = "KasiKonnect, Deliverable 3, User Manual, PHP, MySQL, JavaScript"
    props.comments = "Generated from the deliverable 3 Markdown package and live screenshots."


def audit_docx(path: Path) -> dict[str, int]:
    with zipfile.ZipFile(path) as zf:
        namelist = zf.namelist()
        image_count = len([n for n in namelist if n.startswith("word/media/")])
        table_count = zf.read("word/document.xml").count(b"<w:tbl>")
        heading_refs = zf.read("word/document.xml").count(b"Heading")
    return {"images": image_count, "tables": table_count, "heading_refs": heading_refs}


def build() -> None:
    missing = [name for sec in SCREEN_SECTIONS for _, _, name in sec["items"] if not (SCREENSHOTS / name).exists()]
    if missing:
        raise FileNotFoundError("Missing screenshots: " + ", ".join(missing))

    doc = Document()
    set_doc_core(doc)
    add_footer(doc)
    add_cover(doc)
    add_contents(doc)
    add_technical_stack(doc)
    add_system_features(doc)
    add_operational_guides(doc)
    add_scenarios_and_troubleshooting(doc)
    add_structural_metadata(doc)
    doc.save(OUT)
    audit = audit_docx(OUT)
    print(f"Created {OUT}")
    print(f"Audit: images={audit['images']} tables={audit['tables']} heading_refs={audit['heading_refs']}")


if __name__ == "__main__":
    build()
