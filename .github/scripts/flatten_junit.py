#!/usr/bin/env python3
"""Flatten nested PHPUnit JUnit XML into a single-level suite structure."""

from __future__ import annotations

import copy
import os
import sys
import xml.etree.ElementTree as ET


def main() -> int:
    if len(sys.argv) < 3:
        print(
            "Usage: python3 flatten_junit.py <input.xml> <output.xml> [repo-prefix]",
            file=sys.stderr,
        )
        return 1

    input_path = sys.argv[1]
    output_path = sys.argv[2]
    repo_prefix = (sys.argv[3] if len(sys.argv) > 3 else os.getcwd()).rstrip("/") + "/"

    tree = ET.parse(input_path)
    root = tree.getroot()

    suites: dict[str, dict[str, object]] = {}
    total_tests = 0
    total_assertions = 0
    total_errors = 0
    total_failures = 0
    total_skipped = 0
    total_time = 0.0

    for case in root.findall(".//testcase"):
        class_name = (
            case.attrib.get("classname")
            or case.attrib.get("class")
            or "DefaultSuite"
        )
        file_attr = case.attrib.get("file", "")
        if repo_prefix != "/" and file_attr.startswith(repo_prefix):
            file_attr = file_attr[len(repo_prefix) :]

        if class_name not in suites:
            suite_attrs = {"name": class_name}
            if file_attr:
                suite_attrs["file"] = file_attr
            suites[class_name] = {
                "elem": ET.Element("testsuite", suite_attrs),
                "tests": 0,
                "assertions": 0,
                "errors": 0,
                "failures": 0,
                "skipped": 0,
                "time": 0.0,
            }

        copied_case = copy.deepcopy(case)
        if file_attr:
            copied_case.set("file", file_attr)
        suites[class_name]["elem"].append(copied_case)

        assertions = int(case.attrib.get("assertions", "0") or "0")
        elapsed = float(case.attrib.get("time", "0") or "0")
        errors = len(case.findall("./error"))
        failures = len(case.findall("./failure"))
        skipped = len(case.findall("./skipped"))

        entry = suites[class_name]
        entry["tests"] = int(entry["tests"]) + 1
        entry["assertions"] = int(entry["assertions"]) + assertions
        entry["errors"] = int(entry["errors"]) + errors
        entry["failures"] = int(entry["failures"]) + failures
        entry["skipped"] = int(entry["skipped"]) + skipped
        entry["time"] = float(entry["time"]) + elapsed

        total_tests += 1
        total_assertions += assertions
        total_errors += errors
        total_failures += failures
        total_skipped += skipped
        total_time += elapsed

    out_root = ET.Element(
        "testsuites",
        {
            "tests": str(total_tests),
            "assertions": str(total_assertions),
            "errors": str(total_errors),
            "failures": str(total_failures),
            "skipped": str(total_skipped),
            "time": f"{total_time:.6f}",
        },
    )

    for entry in suites.values():
        elem = entry["elem"]
        assert isinstance(elem, ET.Element)
        elem.set("tests", str(entry["tests"]))
        elem.set("assertions", str(entry["assertions"]))
        elem.set("errors", str(entry["errors"]))
        elem.set("failures", str(entry["failures"]))
        elem.set("skipped", str(entry["skipped"]))
        elem.set("time", f"{float(entry['time']):.6f}")
        out_root.append(elem)

    out_dir = os.path.dirname(output_path)
    if out_dir:
        os.makedirs(out_dir, exist_ok=True)

    ET.indent(out_root, space="  ")
    ET.ElementTree(out_root).write(output_path, encoding="utf-8", xml_declaration=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())