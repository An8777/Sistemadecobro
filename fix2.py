with open('Index.html', 'r', encoding='utf-8', newline='') as f:
    content = f.read()

import re
# Buscar strings JS que contengan un salto de linea real dentro de comillas simples
# Patron: ' ... \n (sin backslash antes del salto)
matches = [(m.start(), m.group()) for m in re.finditer(r"'[^'\\]*\n", content)]
for pos, match in matches:
    lineno = content[:pos].count('\n') + 1
    print(f"L{lineno}: {repr(match[:100])}")
