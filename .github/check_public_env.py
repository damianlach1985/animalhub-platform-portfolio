"""Keep sensitive defaults out of the committed Symfony dotenv file."""

import re
from pathlib import Path

path = Path("apps/backend/.env")
assignment = re.compile(r"^\s*(?:export\s+)?(APP_SECRET|DATABASE_URL)\s*=(.*)$")

for number, line in enumerate(path.read_text().splitlines(), start=1):
    match = assignment.match(line)
    if match and not re.fullmatch(r'''\s*(?:''|"")?\s*(?:#.*)?''', match[2]):
        raise SystemExit(f"{path}:{number}: {match[1]} must be empty")
