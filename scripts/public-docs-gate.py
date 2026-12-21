#!/usr/bin/env python3
"""Gate: public WenPai product repos must only expose docs/README.md under docs/ and zero internal notes."""

from __future__ import annotations

import re
import runpy
import subprocess
import sys
from pathlib import Path

CWD = Path(__file__).resolve().parents[1]
CANDIDATES = [
    Path.home() / "Projects/linuxjoy/scripts/wenpai/wenpai-public-docs-gate.py",
    Path("/Users/feibisi-studio/Projects/linuxjoy/scripts/wenpai/wenpai-public-docs-gate.py"),
]
FORBIDDEN_BASENAMES = {"APPROVAL.md", "HANDOFF.md", "CLAUDE.md", "MEMORY.md"}
FORBIDDEN_NAME_RE = re.compile(
    r"(?i)(^|/)("
    r"sop[-_]|packaging\.md|after-gate|changelog-draft|"
    r"feicode-.*approval|release-closeout|full-audit|"
    r"session-brief|write.gate"
    r")"
)
SKIP_TOP_DIRS = {".git", "node_modules", "vendor", "lib", "dist", ".forgejo", ".github"}


def _iter_repo_files(cwd: Path) -> list[str]:
    rels: set[str] = set()
    try:
        out = subprocess.check_output(["git", "-C", str(cwd), "ls-files", "-z"], stderr=subprocess.DEVNULL)
        rels.update(n.decode("utf-8") for n in out.split(b"\0") if n)
    except Exception:
        for p in cwd.rglob("*"):
            if p.is_file():
                rel = p.relative_to(cwd).as_posix()
                if rel.split("/", 1)[0] not in SKIP_TOP_DIRS:
                    rels.add(rel)
    docs = cwd / "docs"
    if docs.exists():
        for p in docs.rglob("*"):
            if p.is_file():
                rels.add(p.relative_to(cwd).as_posix())
    for name in FORBIDDEN_BASENAMES:
        if (cwd / name).exists():
            rels.add(name)
    return sorted(rels)


def main() -> int:
    for gate in CANDIDATES:
        if gate.is_file():
            sys.argv = [str(gate), "--cwd", str(CWD), *sys.argv[1:]]
            runpy.run_path(str(gate), run_name="__main__")
            return 0

    bad: list[str] = []
    for rel in _iter_repo_files(CWD):
        top = rel.split("/", 1)[0]
        if top in SKIP_TOP_DIRS:
            continue
        name = Path(rel).name
        if name in FORBIDDEN_BASENAMES:
            bad.append(f"{rel}: forbidden basename {name}")
        elif rel.startswith("docs/") and rel != "docs/README.md":
            bad.append(f"{rel}: docs/ may only contain README.md")
        elif FORBIDDEN_NAME_RE.search(rel) and name.lower() not in {"readme.md", "readme.txt", "license", "license.md"}:
            bad.append(f"{rel}: path looks like an internal runbook")

    if bad:
        print("public-docs-gate: FAIL", file=sys.stderr)
        for item in bad:
            print(f"  {item}", file=sys.stderr)
        return 1
    docs_state = "docs/README.md only" if (CWD / "docs").exists() else "no docs/"
    print(f"public-docs-gate: PASS ({docs_state})")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
