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
            if (method, path) == ("post", "/mcp/playground"):
                op = details[method]
                if op.get("operationId") != "mcpPlayground" or op.get("security") != []:
                    sys.exit("Review the playground contract before excluding it from the SDK")
                print("Separate anonymous MCP client: POST /mcp/playground")
                continue
            routes.add(method.upper() + " " + re.sub(r"\{[^}]+\}", "id", path))
target = Path(__file__).resolve().parents[1] / "tests/routes.json"
target.write_text(json.dumps(sorted(routes), indent=2) + "\n")
