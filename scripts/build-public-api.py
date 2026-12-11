#!/usr/bin/env python3
"""
Build static public calendar API artifacts for Wenpai WPDate (v1).

Reads official `data/holiday-cn-*.json` snapshots, enforces 5 anti-dirty-data
assertions, and generates zero-compute static files ready for deployment behind:
- https://api.wpcy.com/date/v1/
- https://api.wpcy.net/date/v1/

Generated files:
- meta.json & manifest.json (SHA-256 & byte-length checksum manifest)
- cn/{year}.json (per-year statutory holidays & makeup workdays)
- cn/latest.json (rolling multi-year O(1) overrides dictionary + days array)
- cn/holidays.ics & cn/holidays-off-only.ics (RFC 5545 iCalendar subscriptions)
"""

from __future__ import annotations

import argparse
import copy
import datetime as dt
import hashlib
import json
import re
import sys
from pathlib import Path
from typing import Any, Dict, List, Optional, Tuple

DATE_RE = re.compile(r"^(\d{4})-(\d{2})-(\d{2})$")
GOV_URL_RE = re.compile(r"^https?://([a-z0-9.-]+\.)?gov\.cn/", re.IGNORECASE)

ENDPOINTS = [
    "https://api.wpcy.com/date/v1",
    "https://api.wpcy.net/date/v1",
]


class ValidationError(ValueError):
    """Raised when a holiday-cn snapshot violates anti-dirty-data rules."""


def canonical_content_sha256(year: int, days: List[Dict[str, Any]]) -> str:
    tokens = sorted(
        f"{item['date']}:{item['name']}:{1 if item['is_off_day'] else 0}"
        for item in days
    )
    payload = f"{year}|" + ",".join(tokens)
    return hashlib.sha256(payload.encode("utf-8")).hexdigest()


def validate_year_dataset(
    raw: Dict[str, Any],
    expected_year: Optional[int] = None,
    allow_weekday_override: bool = False,
) -> Dict[str, Any]:
    """Run all 5 anti-dirty-data assertions and return normalized year structure."""
    year = raw.get("year")
    if type(year) is not int or year < 2000 or year > 2100:
        raise ValidationError(f"Invalid or missing integer year: {year!r}")
    if expected_year is not None and year != expected_year:
        raise ValidationError(f"Year mismatch: expected {expected_year}, got {year}")

    papers = raw.get("papers")
    if not isinstance(papers, list) or not papers:
        raise ValidationError(f"Year {year}: `papers` must be a non-empty list")
    clean_papers = [str(p).strip() for p in papers if isinstance(p, str) and str(p).strip()]
    if not any(GOV_URL_RE.match(p) for p in clean_papers):
        raise ValidationError(f"Year {year}: `papers` must include at least one gov.cn URL")

    days_in = raw.get("days")
    if not isinstance(days_in, list) or not (20 <= len(days_in) <= 50):
        count = len(days_in) if isinstance(days_in, list) else -1
        raise ValidationError(f"Year {year}: `days` count {count} outside [20, 50]")

    seen_dates = set()
    normalized_days: List[Dict[str, Any]] = []
    overrides: Dict[str, Dict[str, Any]] = {}
    off_day_count = 0

    for idx, entry in enumerate(days_in):
        if not isinstance(entry, dict):
            raise ValidationError(f"Year {year} entry #{idx}: not an object")

        ymd = entry.get("date")
        if not isinstance(ymd, str) or not DATE_RE.match(ymd):
            raise ValidationError(f"Year {year} entry #{idx}: invalid date format {ymd!r}")

        try:
            parsed_date = dt.date.fromisoformat(ymd)
        except ValueError as exc:
            raise ValidationError(f"Year {year} entry #{idx}: invalid calendar date {ymd!r}") from exc

        if parsed_date.year != year:
            raise ValidationError(f"Year {year} entry #{idx}: date {ymd} belongs to another year")
        if ymd in seen_dates:
            raise ValidationError(f"Year {year}: duplicate date {ymd}")
        seen_dates.add(ymd)

        is_off = entry.get("isOffDay") if "isOffDay" in entry else entry.get("is_off_day")
        if type(is_off) is not bool:
            raise ValidationError(f"Year {year} {ymd}: `isOffDay` must be strict boolean")

        name = entry.get("name")
        if not isinstance(name, str) or not name.strip():
            raise ValidationError(f"Year {year} {ymd}: empty holiday name")
        clean_name = name.strip()

        if is_off:
            off_day_count += 1
            kind = "statutory_holiday"
        else:
            kind = "workday_override"
            if not allow_weekday_override and parsed_date.isoweekday() < 6:
                raise ValidationError(
                    f"Year {year} {ymd}: workday override falls on weekday ({parsed_date.isoweekday()})"
                )

        normalized_days.append(
            {
                "date": ymd,
                "name": clean_name,
                "isOffDay": is_off,
                "is_off_day": is_off,
                "kind": kind,
            }
        )

    if off_day_count < 20:
        raise ValidationError(f"Year {year}: statutory off-days {off_day_count} < 20")

    normalized_days.sort(key=lambda x: x["date"])
    for item in normalized_days:
        overrides[item["date"]] = {
            "name": item["name"],
            "isOffDay": item["isOffDay"],
            "is_off_day": item["is_off_day"],
            "kind": item["kind"],
        }

    return {
        "schema_version": "1.0",
        "region": "CN",
        "timezone": "Asia/Shanghai",
        "year": year,
        "source": str(raw.get("source") or "holiday-cn"),
        "published": True,
        "papers": clean_papers,
        "content_sha256": canonical_content_sha256(year, normalized_days),
        "overrides": overrides,
        "days": normalized_days,
    }


def build_ics(days: List[Dict[str, Any]], dtstamp: str, off_only: bool = False) -> str:
    cal_name = "中国法定节假日（文派日历）" if not off_only else "中国法定放假日（文派日历）"
    lines = [
        "BEGIN:VCALENDAR",
        "VERSION:2.0",
        "PRODID:-//WPCY.COM//WPDate Public Calendar v1//CN",
        "CALSCALE:GREGORIAN",
        "METHOD:PUBLISH",
        f"X-WR-CALNAME:{cal_name}",
        "X-WR-TIMEZONE:Asia/Shanghai",
    ]

    for item in days:
        if off_only and not item["is_off_day"]:
            continue
        start_d = dt.date.fromisoformat(item["date"])
        end_d = start_d + dt.timedelta(days=1)
        summary = (
            f"{item['name']}（休）"
            if item["is_off_day"]
            else f"{item['name']}调休补班（班）"
        )
        lines.extend(
            [
                "BEGIN:VEVENT",
                f"UID:cn-{item['date']}@api.wpcy.com",
                f"DTSTAMP:{dtstamp}",
                f"DTSTART;VALUE=DATE:{start_d.strftime('%Y%m%d')}",
                f"DTEND;VALUE=DATE:{end_d.strftime('%Y%m%d')}",
                f"SUMMARY:{summary}",
                "TRANSP:TRANSPARENT",
                "END:VEVENT",
            ]
        )

    lines.append("END:VCALENDAR")
    return "\r\n".join(lines) + "\r\n"


def write_bytes_and_hash(target: Path, data: bytes) -> Dict[str, Any]:
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(data)
    return {
        "sha256": hashlib.sha256(data).hexdigest(),
        "bytes": len(data),
    }


def dump_json_bytes(obj: Dict[str, Any]) -> bytes:
    return (json.dumps(obj, ensure_ascii=False, indent=2) + "\n").encode("utf-8")


def run_dirty_gate_self_tests(sample: Dict[str, Any]) -> None:
    """Verify all 5 anti-dirty-data assertions deterministically reject bad inputs."""
    cases: List[Tuple[str, Dict[str, Any]]] = []

    c_dup = copy.deepcopy(sample)
    c_dup["days"][1]["date"] = c_dup["days"][0]["date"]
    cases.append(("duplicate_date", c_dup))

    c_gov = copy.deepcopy(sample)
    c_gov["papers"] = ["https://blog.invalid-source.org/holiday"]
    cases.append(("missing_gov_cn", c_gov))

    c_bad_date = copy.deepcopy(sample)
    c_bad_date["days"][0]["date"] = f"{sample['year']}-02-30"
    cases.append(("invalid_calendar_date", c_bad_date))

    c_empty = copy.deepcopy(sample)
    c_empty["days"] = []
    cases.append(("empty_days", c_empty))

    c_wk = copy.deepcopy(sample)
    c_wk["days"].append({"name": "异常调休", "date": f"{sample['year']}-03-11", "isOffDay": False})
    cases.append(("weekday_makeup_override", c_wk))

    for label, broken in cases:
        try:
            validate_year_dataset(broken, expected_year=sample["year"])
        except ValidationError:
            continue
        raise AssertionError(f"Dirty-data gate failed to reject case: {label}")


def verify_output_dir(output_dir: Path) -> Dict[str, Any]:
    meta_path = output_dir / "meta.json"
    if not meta_path.is_file():
        raise FileNotFoundError(f"Missing meta.json in {output_dir}")

    meta = json.loads(meta_path.read_text(encoding="utf-8"))
    files = meta.get("files")
    if not isinstance(files, dict) or not files:
        raise ValueError("meta.json has empty `files` manifest")

    for rel_path, spec in files.items():
        fpath = output_dir / rel_path
        if not fpath.is_file():
            raise FileNotFoundError(f"Listed artifact missing on disk: {rel_path}")
        raw = fpath.read_bytes()
        actual_sha = hashlib.sha256(raw).hexdigest()
        if actual_sha != spec.get("sha256") or len(raw) != spec.get("bytes"):
            raise ValueError(f"Checksum or size mismatch for {rel_path}")
        if rel_path.endswith(".json"):
            parsed = json.loads(raw.decode("utf-8"))
            if parsed.get("schema_version") != "1.0":
                raise ValueError(f"Invalid schema_version in {rel_path}")
        elif rel_path.endswith(".ics"):
            text = raw.decode("utf-8")
            if "BEGIN:VCALENDAR" not in text or "END:VCALENDAR" not in text:
                raise ValueError(f"Malformed ICS in {rel_path}")

    return meta


def build_public_api(
    input_dir: Path,
    output_dir: Path,
    release_id: str,
    generated_at: str,
    dtstamp: str,
    allow_weekday_override: bool = False,
) -> Dict[str, Any]:
    files = sorted(input_dir.glob("holiday-cn-*.json"))
    if not files:
        raise FileNotFoundError(f"No holiday-cn-*.json snapshots found in {input_dir}")

    year_datasets: Dict[int, Dict[str, Any]] = {}
    first_raw: Optional[Dict[str, Any]] = None

    for fpath in files:
        m = re.search(r"holiday-cn-(\d{4})\.json$", fpath.name)
        expected_yr = int(m.group(1)) if m else None
        raw = json.loads(fpath.read_text(encoding="utf-8"))
        if first_raw is None:
            first_raw = raw
        normalized = validate_year_dataset(
            raw,
            expected_year=expected_yr,
            allow_weekday_override=allow_weekday_override,
        )
        normalized["release_id"] = release_id
        normalized["generated_at"] = generated_at
        year_datasets[normalized["year"]] = normalized

    if first_raw is not None:
        run_dirty_gate_self_tests(first_raw)

    years_sorted = sorted(year_datasets.keys())
    manifest_files: Dict[str, Dict[str, Any]] = {}

    merged_overrides: Dict[str, Dict[str, Any]] = {}
    merged_days: List[Dict[str, Any]] = []
    source_papers: Dict[str, List[str]] = {}

    for yr in years_sorted:
        yd = year_datasets[yr]
        rel = f"cn/{yr}.json"
        manifest_files[rel] = write_bytes_and_hash(output_dir / rel, dump_json_bytes(yd))
        source_papers[str(yr)] = yd["papers"]
        merged_overrides.update(yd["overrides"])
        merged_days.extend(yd["days"])

    merged_days.sort(key=lambda x: x["date"])
    latest_payload = {
        "schema_version": "1.0",
        "region": "CN",
        "timezone": "Asia/Shanghai",
        "release_id": release_id,
        "generated_at": generated_at,
        "years": years_sorted,
        "source_papers": source_papers,
        "overrides": merged_overrides,
        "days": merged_days,
    }
    manifest_files["cn/latest.json"] = write_bytes_and_hash(
        output_dir / "cn/latest.json",
        dump_json_bytes(latest_payload),
    )

    ics_all = build_ics(merged_days, dtstamp=dtstamp, off_only=False).encode("utf-8")
    manifest_files["cn/holidays.ics"] = write_bytes_and_hash(output_dir / "cn/holidays.ics", ics_all)

    ics_off = build_ics(merged_days, dtstamp=dtstamp, off_only=True).encode("utf-8")
    manifest_files["cn/holidays-off-only.ics"] = write_bytes_and_hash(
        output_dir / "cn/holidays-off-only.ics",
        ics_off,
    )

    meta_payload = {
        "schema_version": "1.0",
        "service": "wpdate-public-calendar",
        "region": "CN",
        "timezone": "Asia/Shanghai",
        "release_id": release_id,
        "generated_at": generated_at,
        "primary_gateway": ENDPOINTS[0],
        "mirror_gateway": ENDPOINTS[1],
        "endpoints": ENDPOINTS,
        "years": years_sorted,
        "source_papers": source_papers,
        "files": manifest_files,
    }
    meta_bytes = dump_json_bytes(meta_payload)
    write_bytes_and_hash(output_dir / "meta.json", meta_bytes)
    write_bytes_and_hash(output_dir / "manifest.json", meta_bytes)

    return verify_output_dir(output_dir)


def main(argv: Optional[List[str]] = None) -> int:
    repo_root = Path(__file__).resolve().parent.parent
    shanghai_tz = dt.timezone(dt.timedelta(hours=8))
    now_sh = dt.datetime.now(shanghai_tz).replace(microsecond=0)

    parser = argparse.ArgumentParser(description="Build WPDate static public calendar API artifacts.")
    parser.add_argument("--input-dir", type=Path, default=repo_root / "data", help="Directory containing holiday-cn-*.json")
    parser.add_argument("--output-dir", type=Path, required=True, help="Target static output directory (v1 root)")
    parser.add_argument("--release-id", type=str, default=now_sh.strftime("%Y.%m.%d-1"), help="Release version identifier")
    parser.add_argument("--generated-at", type=str, default=now_sh.isoformat(), help="ISO-8601 timestamp")
    parser.add_argument("--allow-weekday-override", action="store_true", help="Allow weekday isOffDay=false entries")
    args = parser.parse_args(argv)

    dtstamp = dt.datetime.now(dt.timezone.utc).strftime("%Y%m%dT%H%M%SZ")
    meta = build_public_api(
        input_dir=args.input_dir,
        output_dir=args.output_dir,
        release_id=args.release_id,
        generated_at=args.generated_at,
        dtstamp=dtstamp,
        allow_weekday_override=args.allow_weekday_override,
    )
    print(
        json.dumps(
            {
                "ok": True,
                "output_dir": str(args.output_dir),
                "release_id": meta["release_id"],
                "years": meta["years"],
                "artifacts_count": len(meta["files"]) + 2,
                "files": meta["files"],
            },
            ensure_ascii=False,
            indent=2,
        )
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
