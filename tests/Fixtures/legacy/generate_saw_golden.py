"""Generate SAW golden fixture by executing the legacy Flask code with a fake DB and fake mailer.

Usage: python generate_saw_golden.py <legacy_backend_dir> <output_json>
"""
import copy
import json
import random
import sys

backend_dir, output_path = sys.argv[1], sys.argv[2]
sys.path.insert(0, backend_dir)

from flask import Flask

import app.hasil_penilaian_saw.routes as manual_mod
import app.hasil_penilaian_saw.task as scheduled_mod
import app.penilaian_mahasiswa.routes as penilaian_mod


class FakeCollection:
    def __init__(self, docs=None):
        self.docs = docs or []

    def find(self, query=None, projection=None):
        result = []
        for doc in self.docs:
            doc = copy.deepcopy(doc)
            if projection:
                doc = {k: v for k, v in doc.items() if k in projection}
            result.append(doc)
        return result

    def find_one(self, query):
        for doc in self.docs:
            if all(doc.get(k) == v for k, v in query.items()):
                return copy.deepcopy(doc)
        return None

    def delete_many(self, query):
        self.docs = []

    def insert_many(self, docs):
        self.docs.extend(copy.deepcopy(docs))

    def update_one(self, *args, **kwargs):
        pass


class FakeDB:
    def __init__(self, penilaian, mahasiswa):
        self.penilaian_mahasiswa = FakeCollection(penilaian)
        self.mahasiswa = FakeCollection(mahasiswa)
        self.hasil_penilaian_saw = FakeCollection()
        self.jadwal_saw = FakeCollection()
        self.admins = FakeCollection([{"username": "admin", "email": "admin@example.test"}])


def make_row(npm, nama, jabatan, program, kinerja, lomba, ipk, kehadiran_persen):
    doc = {
        "npm": npm,
        "nama": nama,
        "semester": 3,
        "jabatan_struktur": jabatan,
        "keterlibatan_program_kerja": program,
        "penilaian_kinerja": kinerja,
        "keikutsertaan_lomba": lomba,
        "ipk": ipk,
        "persentase_kehadiran": kehadiran_persen / 100.0,
    }
    doc["keaktifan_organisasi"] = penilaian_mod._calculate_keaktifan(doc)
    return doc


def build_input():
    rows = []
    org_levels = [(5, 5, 5, 5), (3, 3, 3, 3), (2, 2, 2, 2), (1, 1, 1, 1), (0, 0, 0, 0),
                  (4, 4, 4, 4), (5, 3, 1, 0), (0, 5, 5, 5), (2, 3, 4, 5)]
    ipks = [4.0, 3.99, 2.75, 2.74, 2.0, 1.99, 1.0, 0.99, 0.0]
    hadir = [100, 99, 85, 84, 75, 74, 60, 59, 0]
    for i in range(9):
        rows.append(make_row(f"B{i + 1:03d}", f"Batas {i + 1}", *org_levels[i], ipks[i], hadir[i]))
    rows.append(make_row("D001", "Kembar A", 3, 3, 3, 3, 3.2, 90))
    rows.append(make_row("D002", "Kembar B", 3, 3, 3, 3, 3.2, 90))
    rows.append(make_row("T001", "Tepat 0.7 A", 5, 5, 5, 5, 2.5, 80))
    rows.append(make_row("T002", "Tepat 0.7 B", 1, 1, 1, 1, 3.0, 90))

    rng = random.Random(42)
    for i in range(30):
        rows.append(make_row(
            f"R{i + 1:03d}", f"Acak {i + 1}",
            rng.randint(0, 5), rng.randint(0, 5), rng.randint(0, 5), rng.randint(0, 5),
            round(rng.uniform(0.5, 4.0), 2), rng.randint(40, 100),
        ))

    mahasiswa = []
    for i, row in enumerate(rows):
        email = None if i % 7 == 3 else f"{row['npm'].lower()}@example.test"
        mahasiswa.append({"npm": row["npm"], "email": email})
    mahasiswa = [m for m in mahasiswa if m["email"]]
    return rows, mahasiswa


def run(path, rows, mahasiswa):
    emails = []
    admin_notified = []

    def warning(to, nama, weak, assessment, mail_config, period):
        emails.append({"type": "peringatan", "to": to, "nama": nama, "kriteria_lemah": weak, "periode": period})

    def congrats(to, nama, assessment, mail_config, period):
        emails.append({"type": "apresiasi", "to": to, "nama": nama, "periode": period})

    def admin(to, period, mail_config):
        admin_notified.append({"to": to, "periode": period})

    for mod in (manual_mod, scheduled_mod):
        mod.send_saw_warning_email = warning
        mod.send_saw_congrats_email = congrats
    scheduled_mod.send_admin_notification_email = admin

    flask_app = Flask("golden")
    flask_app.db = FakeDB(copy.deepcopy(rows), copy.deepcopy(mahasiswa))
    flask_app.config.update(MAIL_SERVER="smtp.test", MAIL_PORT=587, MAIL_USERNAME="u", MAIL_PASSWORD="p")

    if path == "manual":
        manual_mod._run_saw_calculation_logic(flask_app, "Manual")
    else:
        scheduled_mod.create_app = lambda init_scheduler=False: flask_app
        scheduled_mod.scheduled_saw_task("Semester Genap 2025", "job-golden")

    return {
        "hasil": flask_app.db.hasil_penilaian_saw.docs,
        "emails": emails,
        "admin_notified": admin_notified,
    }


rows, mahasiswa = build_input()
golden = {
    "bobot": manual_mod.BOBOT_SAW,
    "input": {"penilaian": rows, "mahasiswa": mahasiswa},
    "expected": {"manual": run("manual", rows, mahasiswa), "terjadwal": run("terjadwal", rows, mahasiswa)},
}

with open(output_path, "w") as fh:
    json.dump(golden, fh, indent=2, ensure_ascii=False)
print("rows:", len(rows), "with email:", len(mahasiswa))
