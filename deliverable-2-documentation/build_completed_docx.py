from __future__ import annotations

from pathlib import Path
from typing import Iterable

from PIL import Image, ImageDraw, ImageFont
from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_ALIGN_VERTICAL
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


PACKAGE_DIR = Path(__file__).resolve().parent
PROJECT_DIR = PACKAGE_DIR.parent
SCREENSHOT_DIR = PACKAGE_DIR / "screenshots"
GENERATED_DIR = PACKAGE_DIR / "_generated"
ASSET_DIR = GENERATED_DIR / "docx-assets"
OUTPUT_DOCX = PACKAGE_DIR / "KasiKonnect-ITECA-Deliverable-2-Completed.docx"

BLUE = RGBColor(46, 116, 181)
DARK_BLUE = RGBColor(31, 77, 120)
INK = RGBColor(0, 0, 0)
MUTED = RGBColor(89, 89, 89)
TABLE_HEADER_FILL = "F2F4F7"
CALLOUT_FILL = "F4F6F9"


def ensure_dirs() -> None:
    ASSET_DIR.mkdir(parents=True, exist_ok=True)


def font_path() -> str | None:
    candidates = [
        Path(r"C:\Windows\Fonts\arial.ttf"),
        Path(r"C:\Windows\Fonts\calibri.ttf"),
    ]
    for candidate in candidates:
        if candidate.exists():
            return str(candidate)
    return None


FONT_PATH = font_path()


def pil_font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    if FONT_PATH:
        return ImageFont.truetype(FONT_PATH, size=size)
    return ImageFont.load_default()


def crop_top(img: Image.Image, device: str) -> Image.Image:
    crop_heights = {
        "desktop": 1000,
        "tablet": 1180,
        "mobile": 980,
    }
    h = min(img.height, crop_heights[device])
    return img.crop((0, 0, img.width, h))


def resize_to_width(img: Image.Image, width: int) -> Image.Image:
    ratio = width / img.width
    height = max(1, int(img.height * ratio))
    return img.resize((width, height), Image.Resampling.LANCZOS)


def draw_panel(draw: ImageDraw.ImageDraw, xy: tuple[int, int, int, int], label: str) -> None:
    x1, y1, x2, y2 = xy
    draw.rectangle(xy, fill="white", outline="#D5D9E2", width=2)
    draw.rectangle((x1, y1, x2, y1 + 44), fill="#F2F4F7", outline="#D5D9E2", width=1)
    draw.text((x1 + 14, y1 + 11), label, fill="#1F4D78", font=pil_font(20, bold=True))


def make_responsive_board(title: str, slug: str, files: dict[str, str]) -> Path:
    specs = [
        ("Desktop", "desktop", 660),
        ("Tablet", "tablet", 380),
        ("Mobile", "mobile", 230),
    ]
    panels: list[tuple[str, Image.Image, int]] = []
    for label, device, width in specs:
        source = SCREENSHOT_DIR / files[device]
        with Image.open(source) as im:
            preview = resize_to_width(crop_top(im.convert("RGB"), device), width)
        panels.append((label, preview, width))

    padding = 28
    header_h = 72
    label_h = 44
    gap = 20
    content_h = max(img.height for _, img, _ in panels)
    board_w = padding * 2 + sum(width for _, _, width in panels) + gap * (len(panels) - 1)
    board_h = header_h + label_h + content_h + padding
    board = Image.new("RGB", (board_w, board_h), "white")
    draw = ImageDraw.Draw(board)
    draw.rectangle((0, 0, board_w - 1, board_h - 1), outline="#CAD1DD", width=2)
    draw.text((padding, 20), title, fill="#0B2545", font=pil_font(28, bold=True))

    x = padding
    for label, preview, width in panels:
        panel_h = label_h + preview.height
        draw_panel(draw, (x, header_h, x + width, header_h + panel_h), label)
        board.paste(preview, (x, header_h + label_h))
        x += width + gap

    out = ASSET_DIR / f"{slug}-responsive-board.jpg"
    board.save(out, quality=88, optimize=True)
    return out


def make_single_preview(title: str, slug: str, file_name: str, device: str = "desktop") -> Path:
    source = SCREENSHOT_DIR / file_name
    with Image.open(source) as im:
        crop = crop_top(im.convert("RGB"), device)
        preview = resize_to_width(crop, 1280)
    header_h = 64
    padding = 22
    board = Image.new("RGB", (preview.width + padding * 2, preview.height + header_h + padding), "white")
    draw = ImageDraw.Draw(board)
    draw.rectangle((0, 0, board.width - 1, board.height - 1), outline="#CAD1DD", width=2)
    draw.rectangle((0, 0, board.width - 1, header_h), fill="#F2F4F7")
    draw.text((padding, 18), title, fill="#1F4D78", font=pil_font(24, bold=True))
    board.paste(preview, (padding, header_h))
    out = ASSET_DIR / f"{slug}-preview.jpg"
    board.save(out, quality=88, optimize=True)
    return out


def set_run_font(run, *, size: float | None = None, bold: bool | None = None,
                 italic: bool | None = None, color: RGBColor | None = None,
                 name: str = "Calibri") -> None:
    run.font.name = name
    run._element.rPr.rFonts.set(qn("w:ascii"), name)
    run._element.rPr.rFonts.set(qn("w:hAnsi"), name)
    if size is not None:
        run.font.size = Pt(size)
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic
    if color is not None:
        run.font.color.rgb = color


def set_cell_shading(cell, fill: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_table_width(table, widths: list[float], indent_dxa: int = 120) -> None:
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    tbl_layout = tbl_pr.find(qn("w:tblLayout"))
    if tbl_layout is None:
        tbl_layout = OxmlElement("w:tblLayout")
        tbl_pr.append(tbl_layout)
    tbl_layout.set(qn("w:type"), "fixed")

    tbl_w = tbl_pr.find(qn("w:tblW"))
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:type"), "dxa")
    tbl_w.set(qn("w:w"), "9360")

    tbl_ind = tbl_pr.find(qn("w:tblInd"))
    if tbl_ind is None:
        tbl_ind = OxmlElement("w:tblInd")
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:type"), "dxa")
    tbl_ind.set(qn("w:w"), str(indent_dxa))

    for row in table.rows:
        for idx, width in enumerate(widths):
            if idx >= len(row.cells):
                continue
            cell = row.cells[idx]
            cell.width = Inches(width)
            tc_pr = cell._tc.get_or_add_tcPr()
            tc_w = tc_pr.find(qn("w:tcW"))
            if tc_w is None:
                tc_w = OxmlElement("w:tcW")
                tc_pr.append(tc_w)
            tc_w.set(qn("w:type"), "dxa")
            tc_w.set(qn("w:w"), str(int(width * 1440)))


def set_cell_margins(cell, top: int = 80, bottom: int = 80, start: int = 120, end: int = 120) -> None:
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.find(qn("w:tcMar"))
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for m, v in (("top", top), ("bottom", bottom), ("start", start), ("end", end)):
        node = tc_mar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def style_table(table, widths: list[float], header: bool = True) -> None:
    table.style = "Table Grid"
    table.autofit = False
    set_table_width(table, widths)
    for row_idx, row in enumerate(table.rows):
        for cell in row.cells:
            set_cell_margins(cell)
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            for p in cell.paragraphs:
                p.paragraph_format.space_after = Pt(2)
                p.paragraph_format.line_spacing = 1.05
                for run in p.runs:
                    set_run_font(run, size=9.2)
        if row_idx == 0:
            tr_pr = row._tr.get_or_add_trPr()
            tbl_header = tr_pr.find(qn("w:tblHeader"))
            if tbl_header is None:
                tbl_header = OxmlElement("w:tblHeader")
                tr_pr.append(tbl_header)
            tbl_header.set(qn("w:val"), "true")
        if header and row_idx == 0:
            for cell in row.cells:
                set_cell_shading(cell, TABLE_HEADER_FILL)
                for p in cell.paragraphs:
                    for run in p.runs:
                        set_run_font(run, size=9.5, bold=True, color=DARK_BLUE)


def add_page_number(paragraph) -> None:
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    run = paragraph.add_run("Page ")
    set_run_font(run, size=9.5, color=MUTED)
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    run._r.append(fld_begin)

    run = paragraph.add_run()
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = "PAGE"
    run._r.append(instr)

    run = paragraph.add_run()
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.append(fld_end)


def configure_document(doc: Document) -> None:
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
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.10

    for style_name, size, color, before, after in [
        ("Heading 1", 16, BLUE, 16, 8),
        ("Heading 2", 13, BLUE, 12, 6),
        ("Heading 3", 12, DARK_BLUE, 8, 4),
    ]:
        style = styles[style_name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(size)
        style.font.color.rgb = color
        style.font.bold = True
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.line_spacing = 1.10

    for style_name in ["List Bullet", "List Number"]:
        style = styles[style_name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(11)
        style.paragraph_format.left_indent = Inches(0.5)
        style.paragraph_format.first_line_indent = Inches(-0.25)
        style.paragraph_format.space_after = Pt(4)
        style.paragraph_format.line_spacing = 1.167

    header = section.header.paragraphs[0]
    header.text = ""
    header.alignment = WD_ALIGN_PARAGRAPH.LEFT
    run = header.add_run("KasiKonnect C2C Marketplace | Deliverable 2 Documentation")
    set_run_font(run, size=9.5, color=MUTED)

    footer = section.footer.paragraphs[0]
    footer.text = ""
    add_page_number(footer)


def add_title_block(doc: Document) -> None:
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(30)
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run("Project Deliverable 2")
    set_run_font(run, size=24, bold=True, color=INK)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(12)
    run = p.add_run("Documentation and Coding")
    set_run_font(run, size=16, color=DARK_BLUE, bold=True)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(28)
    run = p.add_run("KasiKonnect C2C Marketplace")
    set_run_font(run, size=15, color=MUTED)

    rows = [
        ("Faculty Name", "Information Technology"),
        ("Module Code", "ITECA3-34"),
        ("Module Name", "Web Development and e-Commerce"),
        ("Student Name", "______________________________"),
        ("Student Number", "______________________________"),
        ("Submission Date", "______________________________"),
        ("Project Title", "KasiKonnect C2C Marketplace"),
    ]
    table = doc.add_table(rows=1, cols=2)
    table.rows[0].cells[0].text = "Field"
    table.rows[0].cells[1].text = "Value"
    for label, value in rows:
        row = table.add_row()
        row.cells[0].text = label
        row.cells[1].text = value
    style_table(table, [2.0, 4.5])

    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14)
    p.paragraph_format.space_after = Pt(0)
    run = p.add_run("Note: PlantUML diagram placeholders are included in the design section for the student to replace with rendered diagrams.")
    set_run_font(run, size=10, italic=True, color=MUTED)
    doc.add_page_break()


def add_toc(doc: Document) -> None:
    doc.add_heading("Table of Contents", level=1)
    rows = [
        ("2.1", "Introduction"),
        ("2.2", "Prototyping"),
        ("2.3", "Designing"),
        ("2.4", "Coding"),
        ("2.5", "Conclusion"),
    ]
    table = doc.add_table(rows=1, cols=2)
    table.rows[0].cells[0].text = "Section"
    table.rows[0].cells[1].text = "Heading"
    for number, heading in rows:
        row = table.add_row()
        row.cells[0].text = number
        row.cells[1].text = heading
    style_table(table, [1.2, 5.3])
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(12)
    run = p.add_run("The structure follows the ITECA deliverable scaffold: introduction, responsive prototype evidence, design artefacts, final coding evidence, and conclusion.")
    set_run_font(run, size=10.5, color=MUTED)
    doc.add_page_break()


def add_bullet(doc: Document, text: str) -> None:
    p = doc.add_paragraph(style="List Bullet")
    p.add_run(text)


def add_number(doc: Document, text: str) -> None:
    p = doc.add_paragraph(style="List Number")
    p.add_run(text)


def add_callout(doc: Document, title: str, body: str) -> None:
    table = doc.add_table(rows=1, cols=1)
    cell = table.cell(0, 0)
    cell.text = ""
    set_cell_shading(cell, CALLOUT_FILL)
    set_cell_margins(cell, top=110, bottom=110, start=140, end=140)
    p = cell.paragraphs[0]
    r = p.add_run(title)
    set_run_font(r, size=10.5, bold=True, color=DARK_BLUE)
    p = cell.add_paragraph()
    r = p.add_run(body)
    set_run_font(r, size=10.5)
    style_table(table, [6.5], header=False)


def add_figure(doc: Document, image_path: Path, caption: str, width: float = 6.35) -> None:
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(2)
    run = p.add_run()
    inline_shape = run.add_picture(str(image_path), width=Inches(width))
    inline_shape._inline.docPr.set("title", caption[:240])
    inline_shape._inline.docPr.set("descr", caption[:240])
    cap = doc.add_paragraph()
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    cap.paragraph_format.space_after = Pt(8)
    r = cap.add_run(caption)
    set_run_font(r, size=9.5, italic=True, color=MUTED)


def add_placeholder(doc: Document, title: str, puml_file: str, description: str) -> None:
    table = doc.add_table(rows=1, cols=1)
    cell = table.cell(0, 0)
    cell.text = ""
    set_cell_shading(cell, CALLOUT_FILL)
    set_cell_margins(cell, top=180, bottom=180, start=180, end=180)
    p = cell.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run(title)
    set_run_font(r, size=13, bold=True, color=DARK_BLUE)
    p = cell.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run(f"Insert rendered PlantUML diagram here: {puml_file}")
    set_run_font(r, size=10.5, italic=True, color=MUTED)
    p = cell.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run(description)
    set_run_font(r, size=10)
    style_table(table, [6.5], header=False)
    doc.add_paragraph()


def read_lines(path: Path, start: int, end: int) -> str:
    lines = path.read_text(encoding="utf-8", errors="replace").splitlines()
    snippet = "\n".join(lines[start - 1:end])
    return snippet.replace("\t", "    ")


def add_code_block(doc: Document, title: str, source: str, code: str, explanation: str) -> None:
    doc.add_heading(title, level=3)
    p = doc.add_paragraph()
    r = p.add_run(source)
    set_run_font(r, size=9.5, bold=True, color=MUTED)

    table = doc.add_table(rows=1, cols=1)
    cell = table.cell(0, 0)
    cell.text = ""
    set_cell_shading(cell, "F7F7F7")
    set_cell_margins(cell, top=100, bottom=100, start=120, end=120)
    p = cell.paragraphs[0]
    p.paragraph_format.space_after = Pt(0)
    p.paragraph_format.line_spacing = 1.0
    r = p.add_run(code)
    set_run_font(r, name="Courier New", size=7.6, color=INK)
    style_table(table, [6.5], header=False)

    p = doc.add_paragraph()
    r = p.add_run("Explanation: ")
    set_run_font(r, size=10.5, bold=True, color=DARK_BLUE)
    r = p.add_run(explanation)
    set_run_font(r, size=10.5)


def add_rows(table, rows: Iterable[tuple[str, ...]]) -> None:
    for row_values in rows:
        row = table.add_row()
        for idx, value in enumerate(row_values):
            row.cells[idx].text = value


def add_intro(doc: Document) -> None:
    doc.add_heading("2.1 Introduction", level=1)
    intro = (
        "KasiKonnect is a gated consumer-to-consumer e-commerce web application for students who need a safer way to buy, sell, barter, "
        "and book services within a campus-style community. The system combines a public call-to-action page with authenticated marketplace "
        "features, including listing creation, search and filtering, item swaps, price offers, direct messaging, bookable service slots, user "
        "profiles, reports, and an admin dashboard. The project is implemented with PHP, MySQL, HTML, CSS, and vanilla JavaScript, with "
        "Supabase added for optional Google OAuth and magic-link authentication. Security is a core part of the design: passwords are hashed, "
        "database access uses prepared PDO statements, state-changing actions use CSRF tokens, and admin screens are protected by role-based "
        "permissions. This deliverable documents the interface prototypes, system design diagrams, database structure, and selected code "
        "samples that demonstrate how KasiKonnect meets the required web development and e-commerce functionality."
    )
    doc.add_paragraph(intro)
    add_callout(
        doc,
        "Project focus",
        "The report is framed around the ITECA deliverable brief and keeps the evidence grouped under the required Introduction, Prototyping, Designing, Coding, and Conclusion sections.",
    )
    doc.add_page_break()


def screenshot_rows() -> list[tuple[str, str, str, str]]:
    return [
        ("Public CTA", "public-cta-desktop.png", "public-cta-tablet.png", "public-cta-mobile.png"),
        ("Sign in / auth", "auth-login-desktop.png", "auth-login-tablet.png", "auth-login-mobile.png"),
        ("Marketplace home", "marketplace-home-desktop.png", "marketplace-home-tablet.png", "marketplace-home-mobile.png"),
        ("Browse listings", "browse-listings-desktop.png", "browse-listings-tablet.png", "browse-listings-mobile.png"),
        ("Bartering board", "bartering-desktop.png", "bartering-tablet.png", "bartering-mobile.png"),
        ("Profile dashboard", "profile-dashboard-desktop.png", "profile-dashboard-tablet.png", "profile-dashboard-mobile.png"),
        ("Admin dashboard", "admin-dashboard-desktop.png", "admin-dashboard-tablet.png", "admin-dashboard-mobile.png"),
    ]


def add_prototyping(doc: Document, boards: dict[str, Path]) -> None:
    doc.add_heading("2.2 Prototyping", level=1)
    doc.add_paragraph(
        "The responsive prototype evidence was captured from the local KasiKonnect application at http://127.0.0.1:8090. "
        "Each preview board shows the same screen in desktop, tablet, and smart-phone layouts. The full source captures remain in the screenshots folder."
    )

    doc.add_heading("Main Website", level=2)
    for title, slug in [
        ("Public CTA responsive prototype", "public-cta"),
        ("Authentication responsive prototype", "auth-login"),
        ("Marketplace home responsive prototype", "marketplace-home"),
        ("Browse listings responsive prototype", "browse-listings"),
        ("Bartering board responsive prototype", "bartering"),
        ("Profile dashboard responsive prototype", "profile-dashboard"),
    ]:
        add_figure(doc, boards[slug], f"{title}: desktop, tablet, and mobile crops.", width=6.35)

    doc.add_heading("Admin Website", level=2)
    add_figure(doc, boards["admin-dashboard"], "Admin dashboard responsive prototype: desktop, tablet, and mobile crops.", width=6.35)

    doc.add_heading("Screenshot Source Index", level=2)
    table = doc.add_table(rows=1, cols=4)
    for idx, text in enumerate(["Screen", "Desktop", "Tablet", "Mobile"]):
        table.rows[0].cells[idx].text = text
    add_rows(table, screenshot_rows())
    style_table(table, [1.45, 1.95, 1.95, 2.0])
    doc.add_page_break()


def add_designing(doc: Document) -> None:
    doc.add_heading("2.3 Designing", level=1)
    doc.add_heading("Class Responsibility Collaborator (CRC) Cards", level=2)
    crc_rows = [
        ("User", "Register, sign in, manage profile details, create listings, make offers, send messages, book services, file reports.", "Listing, Offer, Conversation, Message, Booking, Dispute, Role"),
        ("Auth", "Manage sessions, validate credentials, hash and verify passwords, enforce login, check roles and permissions.", "User, Role, Permission, SupabaseAuth"),
        ("SupabaseAuth", "Start Google OAuth, request magic links, verify Supabase sessions, find or create a matching local account.", "Auth, User, Supabase Auth API"),
        ("Listing", "Store sale, swap, or service listing data; support listing status changes; provide searchable marketplace records.", "User, Category, ListingImage, Offer, ServiceAvailability, Booking"),
        ("ListingImage", "Store uploaded image path, primary image flag, and image ordering for a listing.", "Listing"),
        ("Category", "Organise listings and provide filtering options for browse and barter screens.", "Listing"),
        ("Offer", "Record price offers and swap offers; manage pending, accepted, rejected, and cancelled states.", "Listing, User, Conversation"),
        ("BarterListing", "Represent swap-only listings and match them with swap offers from other users.", "Listing, Offer, Category, User"),
        ("Conversation", "Link two users in a thread, optionally attached to a listing or offer.", "User, Message, Listing, Offer"),
        ("Message", "Store the message body, sender, read status, and timestamp for a conversation.", "Conversation, User"),
        ("ServiceAvailability", "Store dates and time slots for bookable service listings and track whether a slot has been claimed.", "Listing, Booking"),
        ("Booking", "Reserve a service availability slot, record buyer/seller details, price, notes, and status.", "ServiceAvailability, Listing, User"),
        ("Dispute", "Record reports about users, listings, transactions, or bookings and store admin resolution notes.", "User, Listing, Offer, Booking, AdminDashboard"),
        ("Role", "Define account roles such as admin, moderator, or user.", "User, Permission"),
        ("Permission", "Define granular access rights such as manage users, manage listings, view bookings, or resolve disputes.", "Role, Auth"),
        ("AdminDashboard", "Show platform statistics and moderation tools for users, listings, offers, bookings, disputes, categories, and roles.", "User, Listing, Offer, Booking, Dispute, Role, Permission"),
    ]
    table = doc.add_table(rows=1, cols=3)
    table.rows[0].cells[0].text = "Class / module"
    table.rows[0].cells[1].text = "Responsibilities"
    table.rows[0].cells[2].text = "Collaborators"
    add_rows(table, crc_rows)
    style_table(table, [1.45, 3.35, 2.70])

    doc.add_heading("Design Diagrams", level=2)
    doc.add_paragraph(
        "The PlantUML source files are included in the plantuml folder. Placeholders are provided below so the rendered diagrams can be inserted without changing the report structure."
    )
    diagram_rows = [
        ("Enhanced Entity Relationship Diagram", "plantuml/eerd.puml", "Database entities, key attributes, primary keys, foreign keys, and relationships."),
        ("Context Diagram", "plantuml/context-diagram.puml", "External actors and high-level data exchanged with KasiKonnect."),
        ("DFD Level 0", "plantuml/dfd-level-0.puml", "The marketplace as one process with external actors and data stores."),
        ("DFD Level 1", "plantuml/dfd-level-1.puml", "Internal processes for users, listings, offers, messages, bookings, disputes, and administration."),
        ("Use Case Diagram", "plantuml/use-case-diagram.puml", "Buyer, seller, admin, and moderator actions inside the platform."),
    ]
    table = doc.add_table(rows=1, cols=3)
    for idx, text in enumerate(["Diagram", "PlantUML file", "What it shows"]):
        table.rows[0].cells[idx].text = text
    add_rows(table, diagram_rows)
    style_table(table, [2.15, 2.10, 3.25])

    for title, puml, desc in diagram_rows:
        add_placeholder(doc, title, puml, desc)

    doc.add_heading("Diagram Assumptions", level=2)
    for item in [
        "Listings use a single-table inheritance approach with listing_type distinguishing sale, swap, and time-service records.",
        "A standard user can act as both buyer and seller depending on the action being performed.",
        "The moderator actor is treated as a restricted admin role because the database supports permissions through roles.",
        "Supabase is represented as an external authentication service because the local PHP app still owns marketplace users, roles, listings, bookings, and reports.",
    ]:
        add_bullet(doc, item)
    doc.add_page_break()


def add_coding(doc: Document, final_previews: dict[str, Path]) -> None:
    doc.add_heading("2.4 Coding", level=1)
    doc.add_paragraph(
        "This section provides selected evidence from the completed website. The screenshots show final user-facing and admin screens, while the code samples show focused parts of the implementation rather than printing every source file."
    )

    doc.add_heading("Final Website Screenshots", level=2)
    for title, slug in [
        ("Final marketplace home", "marketplace-home-final"),
        ("Final browse listings", "browse-listings-final"),
        ("Final bartering board", "bartering-final"),
        ("Final admin dashboard", "admin-dashboard-final"),
    ]:
        add_figure(doc, final_previews[slug], f"{title} screenshot evidence.", width=6.35)

    doc.add_heading("Code Sample Source Map", level=2)
    table = doc.add_table(rows=1, cols=4)
    for idx, text in enumerate(["Category", "Source", "Lines", "Purpose"]):
        table.rows[0].cells[idx].text = text
    add_rows(
        table,
        [
            ("PHP", "includes/auth.php", "15-41", "Login guard and current-user lookup."),
            ("PHP", "browse.php", "15-60", "Prepared filtering query for marketplace search."),
            ("PHP", "includes/functions.php", "55-76", "CSRF token generation and verification."),
            ("HTML/template", "login.php", "33-82", "Email/password, Google OAuth, and magic-link sign-in UI."),
            ("JavaScript", "assets/js/app.js", "36-101", "Dynamic listing fields and client-side validation."),
            ("CSS", "assets/css/style.css", "1-28", "Application design tokens."),
            ("MySQL", "database/schema.sql", "38-61, 84-112", "Users, roles, listings, and listing images table structure."),
        ],
    )
    style_table(table, [1.25, 1.65, 1.15, 3.50])

    add_code_block(
        doc,
        "Sample PHP Code: Protected Pages and Current User",
        "includes/auth.php, lines 15-41",
        read_lines(PROJECT_DIR / "includes" / "auth.php", 15, 41),
        "This code keeps marketplace pages behind a valid session, redirects guests to the login page, and loads the authenticated user with a prepared PDO query.",
    )
    add_code_block(
        doc,
        "Sample PHP Code: Marketplace Search and Filtering",
        "browse.php, lines 15-60",
        read_lines(PROJECT_DIR / "browse.php", 15, 60),
        "The browse page builds a safe WHERE clause from search, type, category, condition, location, and price filters, then binds all user input as prepared statement parameters.",
    )
    add_code_block(
        doc,
        "Sample PHP Code: CSRF Protection",
        "includes/functions.php, lines 55-76",
        read_lines(PROJECT_DIR / "includes" / "functions.php", 55, 76),
        "State-changing forms receive a hidden token, and submitted tokens are checked with hash_equals before the application accepts the request.",
    )
    add_code_block(
        doc,
        "Sample HTML / Template Code: Auth Screen",
        "login.php, lines 33-82",
        read_lines(PROJECT_DIR / "login.php", 33, 82),
        "The sign-in template combines the main email/password form with Supabase Google OAuth and magic-link actions while reusing CSRF fields.",
    )
    add_code_block(
        doc,
        "Sample JavaScript Code: Listing Fields and Validation",
        "assets/js/app.js, lines 36-101",
        read_lines(PROJECT_DIR / "assets" / "js" / "app.js", 36, 101),
        "The script updates visible form fields based on listing type and checks common validation rules before submission.",
    )
    add_code_block(
        doc,
        "Sample CSS Code: Design Tokens",
        "assets/css/style.css, lines 1-28",
        read_lines(PROJECT_DIR / "assets" / "css" / "style.css", 1, 28),
        "The root CSS variables define the visual system used across the marketplace: colour palette, spacing radii, shadows, font stack, and transitions.",
    )

    doc.add_heading("Sample MySQL Table Screenshots / Structures", level=2)
    doc.add_paragraph(
        "The project schema is stored in database/schema.sql. The table below identifies the MySQL tables that should be visible in the final database screenshot set, and the code samples show representative table definitions."
    )
    table = doc.add_table(rows=1, cols=3)
    for idx, text in enumerate(["Table", "Role in system", "Evidence expected"]):
        table.rows[0].cells[idx].text = text
    add_rows(
        table,
        [
            ("users", "Stores account identity, profile fields, hashed password, status, and timestamps.", "phpMyAdmin/MySQL table screenshot or schema view."),
            ("roles / permissions / user_roles", "Supports role-based access control for admin and moderator actions.", "RBAC table screenshots or schema view."),
            ("categories / listings / listing_images", "Stores marketplace catalogue data and listing images.", "Catalogue table screenshots or schema view."),
            ("offers", "Stores price offers and swap offers with workflow status.", "Offer table screenshot or schema view."),
            ("conversations / messages", "Stores direct message threads and message bodies.", "Messaging table screenshots or schema view."),
            ("service_availability / bookings", "Stores bookable service slots and claimed bookings.", "Booking table screenshots or schema view."),
            ("disputes", "Stores reports and admin resolution notes.", "Dispute table screenshot or schema view."),
        ],
    )
    style_table(table, [1.85, 3.05, 2.60])

    add_code_block(
        doc,
        "Sample MySQL Code: Users and User Roles",
        "database/schema.sql, lines 38-61",
        read_lines(PROJECT_DIR / "database" / "schema.sql", 38, 61),
        "These tables store local account data and connect each user to one or more roles for permission checks.",
    )
    add_code_block(
        doc,
        "Sample MySQL Code: Listings and Listing Images",
        "database/schema.sql, lines 84-112",
        read_lines(PROJECT_DIR / "database" / "schema.sql", 84, 112),
        "The listing table supports sale, swap, and bookable service items in one structure, while listing_images stores uploaded image paths for each listing.",
    )
    doc.add_page_break()


def add_conclusion(doc: Document) -> None:
    doc.add_heading("2.5 Conclusion", level=1)
    doc.add_paragraph(
        "KasiKonnect delivers a complete gated C2C marketplace that supports the major activities required for a student trading platform: account access, buying and selling, bartering, service bookings, messaging, dispute reporting, and administration. The implementation uses a clear PHP and MySQL structure with prepared statements, session-based authentication, role-based access control, CSRF protection, and secure upload handling. The database design supports the main e-commerce workflows while keeping sale, swap, and service listings in a unified listing model. The responsive screenshots show that the interface adapts across desktop, tablet, and mobile layouts, and the included diagram placeholders document where the rendered PlantUML artefacts should be inserted. Overall, the project demonstrates both functional web development and e-commerce design, while leaving room for future improvements such as payment integration, notification emails, richer moderation analytics, and production hosting hardening."
    )


def build_assets() -> tuple[dict[str, Path], dict[str, Path]]:
    boards = {}
    for title, slug, files in [
        ("Public CTA", "public-cta", {"desktop": "public-cta-desktop.png", "tablet": "public-cta-tablet.png", "mobile": "public-cta-mobile.png"}),
        ("Sign In / Auth", "auth-login", {"desktop": "auth-login-desktop.png", "tablet": "auth-login-tablet.png", "mobile": "auth-login-mobile.png"}),
        ("Marketplace Home", "marketplace-home", {"desktop": "marketplace-home-desktop.png", "tablet": "marketplace-home-tablet.png", "mobile": "marketplace-home-mobile.png"}),
        ("Browse Listings", "browse-listings", {"desktop": "browse-listings-desktop.png", "tablet": "browse-listings-tablet.png", "mobile": "browse-listings-mobile.png"}),
        ("Bartering Board", "bartering", {"desktop": "bartering-desktop.png", "tablet": "bartering-tablet.png", "mobile": "bartering-mobile.png"}),
        ("Profile Dashboard", "profile-dashboard", {"desktop": "profile-dashboard-desktop.png", "tablet": "profile-dashboard-tablet.png", "mobile": "profile-dashboard-mobile.png"}),
        ("Admin Dashboard", "admin-dashboard", {"desktop": "admin-dashboard-desktop.png", "tablet": "admin-dashboard-tablet.png", "mobile": "admin-dashboard-mobile.png"}),
    ]:
        boards[slug] = make_responsive_board(title, slug, files)

    final_previews = {
        "marketplace-home-final": make_single_preview("Final Marketplace Home", "marketplace-home-final", "marketplace-home-desktop.png", "desktop"),
        "browse-listings-final": make_single_preview("Final Browse Listings", "browse-listings-final", "browse-listings-desktop.png", "desktop"),
        "bartering-final": make_single_preview("Final Bartering Board", "bartering-final", "bartering-desktop.png", "desktop"),
        "admin-dashboard-final": make_single_preview("Final Admin Dashboard", "admin-dashboard-final", "admin-dashboard-desktop.png", "desktop"),
    }
    return boards, final_previews


def main() -> None:
    ensure_dirs()
    boards, final_previews = build_assets()
    doc = Document()
    configure_document(doc)
    add_title_block(doc)
    add_toc(doc)
    add_intro(doc)
    add_prototyping(doc, boards)
    add_designing(doc)
    add_coding(doc, final_previews)
    add_conclusion(doc)
    doc.save(OUTPUT_DOCX)
    print(OUTPUT_DOCX)


if __name__ == "__main__":
    main()
