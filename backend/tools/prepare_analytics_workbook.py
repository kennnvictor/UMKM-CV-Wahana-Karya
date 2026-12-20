#!/usr/bin/env python3
"""Prepare private Laravel importer JSON from analytics XLSX workbooks.

Uses only Python's standard library. It never writes to a database and never
modifies the source workbook.
"""

import argparse
import datetime as dt
import hashlib
import json
import posixpath
import re
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

NS = {
    "m": "http://schemas.openxmlformats.org/spreadsheetml/2006/main",
    "r": "http://schemas.openxmlformats.org/officeDocument/2006/relationships",
}
V2_SHEETS = ("orders_real_utc", "orders_simulasi_utc", "search_log_simulasi_utc")
EXPECTED_FINGERPRINT = "f018083832dcc063f6984e2ee953e70a691f76e22ad453b3a31be2b6a78bdded"


def sheets(archive):
    workbook = ET.fromstring(archive.read("xl/workbook.xml"))
    relationships = ET.fromstring(archive.read("xl/_rels/workbook.xml.rels"))
    targets = {item.attrib["Id"]: item.attrib["Target"] for item in relationships}
    result = {}
    for sheet in workbook.find("m:sheets", NS):
        target = targets[sheet.attrib["{" + NS["r"] + "}id"]]
        result[sheet.attrib["name"]] = posixpath.normpath(target.lstrip("/"))
    return result


def read_sheet(archive, path):
    strings = []
    if "xl/sharedStrings.xml" in archive.namelist():
        shared = ET.fromstring(archive.read("xl/sharedStrings.xml"))
        strings = ["".join(text.text or "" for text in item.findall(".//m:t", NS)) for item in shared.findall("m:si", NS)]

    root = ET.fromstring(archive.read(path))
    rows = []
    for row in root.findall(".//m:sheetData/m:row", NS):
        values = {}
        for cell in row.findall("m:c", NS):
            match = re.match(r"[A-Z]+", cell.attrib.get("r", ""))
            if not match:
                continue
            value = cell.find("m:v", NS)
            inline = cell.find("m:is/m:t", NS)
            text = value.text if value is not None else (inline.text if inline is not None else "")
            if cell.attrib.get("t") == "s" and text:
                text = strings[int(text)]
            values[match.group(0)] = text
        rows.append(values)

    if not rows:
        return []

    def column_index(letters):
        index = 0
        for character in letters:
            index = index * 26 + ord(character) - 64
        return index - 1

    header = {}
    for column, value in rows[0].items():
        header[column_index(column)] = str(value).strip()
    records = []
    for row in rows[1:]:
        record = {header[column_index(column)]: value for column, value in row.items() if column_index(column) in header and header[column_index(column)]}
        if any(value not in ("", None) for value in record.values()):
            records.append(record)
    return records


def required_text(value, field):
    if value is None or str(value).strip() == "":
        raise ValueError(f"{field} is required")
    return str(value).strip()


def utc_timestamp(value, field):
    text = required_text(value, field)
    try:
        parsed = dt.datetime.fromisoformat(text.replace("Z", "+00:00"))
    except ValueError as error:
        raise ValueError(f"{field} must be ISO 8601 UTC") from error
    if parsed.tzinfo is None or parsed.utcoffset() != dt.timedelta(0) or not re.search(r"(?:Z|\+00:00)$", text, re.I):
        raise ValueError(f"{field} must have an explicit UTC offset")
    # Validate, then preserve the source UTC instant without a timezone conversion.
    return text[:-6] + "Z" if text.endswith("+00:00") else text


def date_only(value, field):
    if value in (None, ""):
        return None
    text = str(value).strip()
    try:
        parsed = dt.date.fromisoformat(text)
    except ValueError as error:
        raise ValueError(f"{field} must be YYYY-MM-DD") from error
    if parsed.isoformat() != text:
        raise ValueError(f"{field} must be YYYY-MM-DD")
    return text


def integer(value, field, minimum=0):
    if value in (None, ""):
        raise ValueError(f"{field} is required")
    try:
        number = float(str(value).replace(",", ""))
    except ValueError as error:
        raise ValueError(f"{field} must be an integer") from error
    if not number.is_integer() or number < minimum:
        raise ValueError(f"{field} must be an integer >= {minimum}")
    return int(number)


def canonical_source(value, expected):
    source = required_text(value, "data_source").lower()
    aliases = {"real": "actual", "actual": "actual", "simulasi": "simulated", "simulated": "simulated"}
    normalized = aliases.get(source)
    if normalized != expected:
        raise ValueError(f"data_source must identify {expected}")
    return normalized


def convert_order(row, expected_type, source_timezone):
    source_type = canonical_source(row.get("data_source"), expected_type)
    source_status = str(row.get("product_match_status") or "unverified").strip().lower()
    status_map = {"confirmed": "matched", "matched": "matched", "tentative": "tentative", "unmatched": "unmatched", "unverified": "unverified"}
    if source_status not in status_map:
        raise ValueError(f"unsupported product_match_status: {source_status}")

    code = row.get("product_id")
    code = str(code).strip() if code not in (None, "") else None
    return {
        "source_order_id": required_text(row.get("nomor_pesanan"), "nomor_pesanan"),
        "source_type": source_type,
        "source_label": str(row.get("data_source")).strip(),
        "order_timestamp_original": None,
        "order_timestamp_utc": utc_timestamp(row.get("tanggal_pesanan_utc"), "tanggal_pesanan_utc"),
        "source_timezone": source_timezone,
        "estimated_arrival_utc": utc_timestamp(row["estimasi_tiba_utc"], "estimasi_tiba_utc") if row.get("estimasi_tiba_utc") else None,
        "shipment_start_date": date_only(row.get("mulai_dikirim_date"), "mulai_dikirim_date"),
        "requested_arrival_date": date_only(row.get("permintaan_tiba_date"), "permintaan_tiba_date"),
        "procurement_method": row.get("metode_pengadaan") or None,
        "order_status": row.get("status_pesanan") or None,
        "payment_status": row.get("status_pembayaran") or None,
        "shipping_status": row.get("status_pengiriman") or None,
        "subtotal_amount": integer(row.get("harga_produk"), "harga_produk"),
        "shipping_amount": integer(row.get("ongkos_kirim"), "ongkos_kirim"),
        "tax_amount": integer(row.get("ppn"), "ppn"),
        "tax_rate": float(row.get("ppn_rate")),
        "total_amount": integer(row.get("total_harga"), "total_harga"),
        "quantity": integer(row.get("kuantitas"), "kuantitas", 1),
        "product_code": code,
        "product_name": row.get("nama_produk_estimasi") or None,
        # Preserve source meaning while adapting confirmed to the deployed importer's enum.
        "product_match_status": status_map[source_status],
        "product_match_status_source": source_status,
    }


def convert_search(row):
    return {
        "search_id": required_text(row.get("search_id"), "search_id"),
        "timestamp_original": None,
        "timestamp_utc": utc_timestamp(row.get("timestamp_utc"), "timestamp_utc"),
        "source_timezone": "WIB",
        "query": required_text(row.get("query"), "query"),
        "category_filter": required_text(row.get("category_filter"), "category_filter").lower(),
        "sort_by": required_text(row.get("sort_by"), "sort_by").lower(),
        "device": required_text(row.get("device"), "device").lower(),
        "converted_to_inquiry": None,
        "data_source": canonical_source(row.get("data_source"), "simulated"),
    }


def prepare_rows(records, converter):
    prepared, errors = [], []
    for index, record in enumerate(records, start=2):
        try:
            prepared.append(converter(record))
        except (TypeError, ValueError, OverflowError) as error:
            errors.append({"row": index, "error": str(error)})
    return prepared, errors


def write_payload(path, dataset_id, source, fingerprint, records):
    payload = {
        "schema_version": 1,
        "metadata": {
            "dataset_id": dataset_id,
            "source_filename": source.name,
            "source_fingerprint": fingerprint,
            "source_version": "Catalog IQ Export Backend UTC v2",
            "export_timezone_contract": "UTC timestamps; date-only fields preserved",
        },
        "records": records,
    }
    path.write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    return hashlib.sha256(path.read_bytes()).hexdigest()


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("workbook")
    parser.add_argument("--output-dir", default="storage/app/private/analytics/prepared-v2")
    parser.add_argument("--overwrite", action="store_true")
    parser.add_argument("--allow-unverified-fingerprint", action="store_true")
    args = parser.parse_args()
    source = Path(args.workbook)
    output = Path(args.output_dir)
    if not source.is_file():
        raise SystemExit("Workbook missing")
    fingerprint = hashlib.sha256(source.read_bytes()).hexdigest()
    if fingerprint.lower() != EXPECTED_FINGERPRINT and not args.allow_unverified_fingerprint:
        raise SystemExit(f"Workbook SHA-256 does not match the reviewed v2 fingerprint: {fingerprint}")

    paths = {"orders": output / "orders.json", "search_logs": output / "search_logs.json"}
    if not args.overwrite and any(path.exists() for path in paths.values()):
        raise SystemExit("Output exists; pass --overwrite explicitly")

    with zipfile.ZipFile(source) as archive:
        available = sheets(archive)
        missing = [name for name in V2_SHEETS if name not in available]
        if missing:
            raise SystemExit("Required v2 worksheets missing: " + ", ".join(missing))
        real_rows = read_sheet(archive, available["orders_real_utc"])
        simulated_rows = read_sheet(archive, available["orders_simulasi_utc"])
        search_rows = read_sheet(archive, available["search_log_simulasi_utc"])

    actual, actual_errors = prepare_rows(real_rows, lambda row: convert_order(row, "actual", "WITA"))
    simulated, simulated_errors = prepare_rows(simulated_rows, lambda row: convert_order(row, "simulated", "WITA"))
    searches, search_errors = prepare_rows(search_rows, convert_search)
    errors = {"actual_orders": actual_errors, "simulated_orders": simulated_errors, "search_logs": search_errors}
    if any(errors.values()):
        raise SystemExit(json.dumps({"conversion_errors": errors}, ensure_ascii=False, indent=2))

    output.mkdir(parents=True, exist_ok=True)
    order_fingerprint = write_payload(paths["orders"], "catalog-iq-analytics-orders-v1", source, fingerprint, actual + simulated)
    search_fingerprint = write_payload(paths["search_logs"], "catalog-iq-analytics-search-v1", source, fingerprint, searches)
    print(json.dumps({
        "source_sha256": fingerprint,
        "sheets_used": list(V2_SHEETS),
        "actual_order_records": len(actual),
        "simulated_order_records": len(simulated),
        "search_records": len(searches),
        "invalid_records": 0,
        "product_match_status_source_to_importer": {"confirmed": "matched", "tentative": "tentative", "unmatched": "unmatched"},
        "output_files": {str(paths["orders"]): order_fingerprint, str(paths["search_logs"]): search_fingerprint},
        "personal_fields_excluded": True,
    }, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
