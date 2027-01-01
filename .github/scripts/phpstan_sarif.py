"""Convert PHPStan's staged application diagnostics to repository SARIF locations."""
import json
import os
from pathlib import Path
import subprocess
from urllib.parse import quote

temp = Path(os.environ["RUNNER_TEMP"])
app = temp / "app"
report = json.loads((temp / "phpstan.json").read_text())
tracked = set(subprocess.check_output(["git", "ls-files", "-z"], text=True).split("\0"))


def source_path(filename):
    # Trait diagnostics can include the class context after the actual filename.
    path = Path(filename.partition(" (in context of ")[0])
    rel = path.relative_to(app) if path.is_absolute() else path
    # Match the copy order in phpstan.yml, with overlay files taking precedence.
    for candidate in (Path("overlay") / rel, rel, Path("ssP") / rel):
        if candidate.as_posix() in tracked:
            return candidate.as_posix()
    return None  # Composer-installed modules exist only in the staged app.


rules = {}
results = []
skipped = 0
for filename, diagnostics in report["files"].items():
    source = source_path(filename)
    if not source:
        skipped += len(diagnostics["messages"])
        continue
    for diagnostic in diagnostics["messages"]:
        rule = diagnostic.get("identifier") or "phpstan.diagnostic"
        rules.setdefault(rule, {"id": rule})
        location = {"artifactLocation": {"uri": quote(source)}}
        line = diagnostic.get("line")
        if line and line > 0:
            location["region"] = {"startLine": line}
        results.append({
            "ruleId": rule,
            "level": "warning",
            "message": {"text": diagnostic["message"]},
            "locations": [{"physicalLocation": location}],
        })

sarif = {
    "version": "2.1.0",
    "runs": [{
        "tool": {"driver": {
            "name": "PHPStan",
            "informationUri": "https://phpstan.org/",
            "rules": list(rules.values()),
        }},
        "results": results,
    }],
}
(temp / "phpstan.sarif").write_text(json.dumps(sarif))
print(f"Prepared {len(results)} PHPStan findings for code scanning. "
      f"{skipped} findings outside tracked sources remain in the JSON report.")
