"""Actualiza el catálogo existente de CISTEP. Requiere Python 3.8 o superior."""
import argparse
import shutil
import sqlite3
from contextlib import closing
from datetime import datetime
from hashlib import sha256
import json
from pathlib import Path
from uuid import uuid4


PACKAGE = Path(__file__).resolve().parent


def replace_photo(connection, project, resource_id, slug, now):
    source = PACKAGE / "fotos" / (slug + ".jpg")
    photo = source.read_bytes()
    if not photo.startswith(b"\xff\xd8\xff"):
        raise ValueError("El archivo no es un JPEG: " + source.name)

    local_disk = project / "storage" / "app" / "private"
    relative = Path("resource-images") / str(resource_id) / (
        "referencia-cistep-" + slug + "-" + sha256(photo).hexdigest()[:12] + ".jpg"
    )
    destination = local_disk / relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    if not destination.exists():
        temporary = destination.with_suffix("." + uuid4().hex + ".tmp")
        try:
            temporary.write_bytes(photo)
            temporary.replace(destination)
        finally:
            temporary.unlink(missing_ok=True)

    images = connection.execute(
        "SELECT id, path, original_name FROM resource_images WHERE resource_id = ?",
        (resource_id,),
    ).fetchall()
    demo = project / "database" / "seeders" / "demo-images" / (slug + ".jpg")
    demo_bytes = demo.read_bytes() if demo.is_file() else None
    published = next((image for image in images if image[1] == relative.as_posix()), None)
    for image_id, path, original_name in images:
        if original_name != slug + ".jpg" or demo_bytes is None:
            continue
        old_photo = (local_disk / path).resolve()
        if local_disk.resolve() in old_photo.parents and old_photo.is_file():
            if old_photo.read_bytes() == demo_bytes:
                connection.execute("DELETE FROM resource_images WHERE id = ?", (image_id,))

    connection.execute(
        "UPDATE resource_images SET is_cover = 0, updated_at = ? "
        "WHERE resource_id = ? AND is_cover = 1 AND path <> ?",
        (now, resource_id, relative.as_posix()),
    )
    if published:
        connection.execute(
            "UPDATE resource_images SET is_cover = 1, updated_at = ? "
            "WHERE id = ? AND is_cover = 0",
            (now, published[0]),
        )
        return
    connection.execute(
        "INSERT INTO resource_images "
        "(resource_id, path, original_name, mime, size, is_cover, sort, created_at, updated_at) "
        "VALUES (?, ?, ?, 'image/jpeg', ?, 1, 0, ?, ?)",
        (resource_id, relative.as_posix(), "referencia-fotografica-" + slug + ".jpg", len(photo), now, now),
    )


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("proyecto", type=Path, help="carpeta cistep-reservas que contiene artisan")
    parser.add_argument("--base", type=Path, help="ruta alternativa al SQLite activo")
    parser.add_argument("--aplicar", action="store_true", help="guarda los cambios; sin esta opción solo los muestra")
    arguments = parser.parse_args()
    project = arguments.proyecto.resolve()
    database = (arguments.base or (project / "database" / "database.sqlite")).resolve()
    if not (project / "artisan").is_file() or not database.is_file():
        parser.error("Debes indicar la carpeta del proyecto y una base SQLite existente.")

    catalog = json.loads((PACKAGE / "catalogo.json").read_text(encoding="utf-8"))
    mode = "rw" if arguments.aplicar else "ro"
    with closing(sqlite3.connect(database.as_uri() + "?mode=" + mode, uri=True)) as connection:
        connection.execute("PRAGMA foreign_keys = ON")
        rows = connection.execute("SELECT id, name, hourly_rate FROM resources").fetchall()
        plan = []
        for name, tariff, slug, *_ in catalog:
            matches = [row for row in rows if row[1] == name]
            if len(matches) != 1 or tariff <= 0:
                parser.error("No pude identificar un único recurso para: " + name)
            resource_id, _, old_tariff = matches[0]
            plan.append((resource_id, old_tariff, tariff, slug))
            print(f"{name}: Bs. {old_tariff:g} → Bs. {tariff:g} por hora")

        extra = [name for resource_id, name, old_tariff in rows
                 if old_tariff <= 0 and resource_id not in {row[0] for row in plan}]
        if extra:
            print("Recursos adicionales sin tarifa propuesta: " + ", ".join(extra))

        if not arguments.aplicar:
            print("Vista previa: puedes agregar --aplicar para guardar.")
            return

        now = datetime.now()
        timestamp = now.strftime("%Y-%m-%d %H:%M:%S")
        backup = database.with_name(f"{database.stem}-antes-catalogo-{now:%Y%m%d-%H%M%S-%f}.sqlite")
        with closing(sqlite3.connect(backup)) as backup_connection:
            connection.backup(backup_connection)
        print("Respaldo SQLite:", backup)

        with connection:
            connection.execute("BEGIN IMMEDIATE")
            for resource_id, old_tariff, tariff, slug in plan:
                if old_tariff != tariff:
                    connection.execute(
                        "UPDATE resources SET hourly_rate = ?, updated_at = ? WHERE id = ?",
                        (tariff, timestamp, resource_id),
                    )
                replace_photo(connection, project, resource_id, slug, timestamp)
        credits = PACKAGE / "CREDITOS_FOTOS_CISTEP.md"
        if credits != project / credits.name:
            shutil.copyfile(credits, project / credits.name)
        print(f"Catálogo actualizado: {len(plan)} tarifas y portadas.")


if __name__ == "__main__":
    main()
