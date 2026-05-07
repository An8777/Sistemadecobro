with open('Index.html', 'r', encoding='utf-8', newline='') as f:
    content = f.read()

lines = content.splitlines(keepends=True)
new_lines = []
removed = 0
for i, line in enumerate(lines):
    stripped = line.strip()
    # Eliminar cualquier linea suelta que empiece con + y contenga parseFloat(p.precio)
    if stripped.startswith('+') and 'parseFloat(p.precio)' in stripped:
        print(f"Eliminando linea {i+1}: {repr(line)}")
        removed += 1
        continue
    new_lines.append(line)

fixed = ''.join(new_lines)

with open('Index.html', 'w', encoding='utf-8', newline='') as f:
    f.write(fixed)
e: {len(new_lines)}")

print(f"Eliminadas {removed} lineas. Total restant