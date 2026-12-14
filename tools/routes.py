"""Refresh the route snapshot from the server docs directory (requires PyYAML)."""
import json
import re
import sys
from pathlib import Path

import yaml

docs = Path(sys.argv[1])
routes = set()
for name in ["openapi.yaml", "commerce-pilot.openapi.json"]:
    spec = yaml.safe_load((docs / name).read_text())
    for path, details in spec["paths"].items():
        for method in details.keys() & {"get", "post", "put", "patch", "delete", "head"}:
            routes.add(method.upper() + " " + re.sub(r"\{[^}]+\}", "id", path))
target = Path(__file__).resolve().parents[1] / "tests/routes.json"
target.write_text(json.dumps(sorted(routes), indent=2) + "\n")
