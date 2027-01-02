"""Convert PHPCS JSON to SARIF for files tracked in this checkout."""
import json
import os
from pathlib import Path
import subprocess
from urllib.parse import quote

root = Path.cwd()
temp = Path(os.environ["RUNNER_TEMP"])
report = json.loads((temp / "phpcs.json").read_text())
tracked = set(subprocess.check_output(["git", "ls-files", "-z"], text=True).split("\0"))
rules = {}
results = []
skipped = 0

for filename, details in report["files"].items():
    # Map the temporary SSP checkout back to its tracked source paths.
    path = (temp / "ssP" / filename).resolve()
    if path.is_relative_to(temp / "ssP"):
        path = root / "ssP" / path.relative_to(temp / "ssP")
    if not path.is_relative_to(root) or path.relative_to(root).as_posix() not in tracked:
        skipped += len(details["messages"])
        continue
    uri = quote(path.relative_to(root).as_posix())
    for message in details["messages"]:
        rule = message["source"] or "phpcs.diagnostic"
        rules.setdefault(rule, {"id": rule})
        location = {"artifactLocation": {"uri": uri}}
        if message["line"] > 0:
            location["region"] = {"startLine": message["line"]}
            if message["column"] > 0:
                location["region"]["startColumn"] = message["column"]
        results.append({
            "ruleId": rule,
            "level": {"ERROR": "warning", "WARNING": "note"}[message["type"]],
            "message": {"text": message["message"]},
            "locations": [{"physicalLocation": location}],
        })

sarif = {
    "version": "2.1.0",
    "runs": [{
        "tool": {"driver": {
            "name": "PHP_CodeSniffer",
            "informationUri": "https://github.com/PHPCSStandards/PHP_CodeSniffer",
            "rules": list(rules.values()),
        }},
        "results": results,
    }],
}
(temp / "phpcs.sarif").write_text(json.dumps(sarif))
print(f"Prepared {len(results)} PHPCS findings for code scanning. "
      f"{skipped} findings outside tracked files remain in the JSON report.")
