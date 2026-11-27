# -*- coding: utf-8 -*-
"""Genera import_clientes_historico_2026.sql (marzo + abril + mayo)"""
from __future__ import annotations

import re
import unicodedata
from pathlib import Path

DIR = Path(__file__).parent

MAYO_RAW = r"""
5/2/2026,Elias Muñoz,8314-4355,sedan,Lavado Premium,12000,758-319
5/2/2026,Cristian Chavarria,8654-7557,sedan,Lavado Premium,12000,ACC-112
5/2/2026,Fabian Orozco,8421-4055,SUV5,Lavado Premium,12000,FBN-686
5/2/2026,Marcela Piedra,8320-1169,suv5,Lavado Premium,15000,666-967
5/2/2026,William Calvo,7206-6885,suv5,Lavado Premium,15000,WEA-530
5/2/2026,Jose Cascante,8633-1920,suv5,Lavado Premium,14000,
5/2/2026,Estefanny Navarro,8833-7819,suv5,Lavado Premium,15000,
5/2/2026,Daniela Vargas,8615-7431,sedan,Lavado Premium,12000,858-705
5/2/2026,Jonathan Botero,,suv5,Lavado Premium,0,
5/2/2026,Sandra Salazar,8923-3205,suv5,Lavado Premium,12000,552-008
5/2/2026,Andrea Perez,7042-4666,sedan,Lavado Premium,12000,VGG-971
5/4/2026,Henry Tacsan,,suv5,Lavado Premium,0,
5/4/2026,Stefany Mesen,,suv5,Lavado Premium,0,
5/4/2026,Pamela Garbanzo,8323-4951,suv7,Lavado Premium,17000,
5/4/2026,Juan Araya,8853-9790,suv5,Lavado Premium,15000,
5/4/2026,Jose Pablo Rojas,8576-7319,suv5,Lavado Premium,15000,
5/4/2026,Farid Leon,,suv5,Lavado Premium,15000,CBQ-542
5/5/2026,Francisco Gonzales,8380-3749,suv5,Lavado Premium,14000,FPF-001
5/5/2026,Cinthia Sanchez,8323-8016,suv7,Lavado Premium,15000,BZH-625
5/5/2026,Lorena Camacho,7154-4194,suv5,Lavado Premium,15000,SPK-204
5/5/2026,Maria Laura Estrada,8848-6903,suv5,Lavado Premium,15000,BXD-483
5/5/2026,David Coto,8634-2841,sedan,Lavado Premium,13500,MDV-316
5/5/2026,Eugenia Valverde,8586-8705,sedan,Lavado Premium,11000,BSB-555
5/5/2026,Manrrique Nieto Olga,,sedan,Lavado Premium,15000,
5/6/2026,Geovanny Vindas,,suv5,Lavado Premium,0,
5/6/2026,Milagros Trejos,,Suv5,Lavado Premium,15000,IMG-286
5/6/2026,Adrian Vega,,suv5,Lavado Premium,15000,
5/6/2026,Luis Diego Narvaes,8770-6574,suv5,Lavado Premium,15000,CL771692
5/7/2026,Luis Calvo Bolaños,8703-2400,suv5,Lavado Premium,15000,LCB-001
5/7/2026,Ricardo Martinez,8814-0291,suv5,Lavado Premium,15000,730-056
5/7/2026,Ariela Pereira,8635-4876,suv7,Lavado Premium,18500,ACB-805
5/7/2026,Mauricio,8337-5660,suv5,Lavado Premium,12000,AAA-753
5/7/2026,Fernando Caponi,,sedan,Lavado Premium,12000,BCR-706
5/7/2026,Andres Gamboa,,suv5,Lavado Premium,15000,BTT-158
5/7/2026,Daniel Gonzales,6052-1137,suv 7,Lavado Premium,17000,BXM-900
5/7/2026,Alejandra Vbach,,suv5,Lavado Premium,10000,THX-077
5/8/2026,Yuliana Mendez,8347-4187,suv7,Lavado Premium,17000,FGM-927
5/8/2026,Tomás Martinez,8344-7264,Suv 5,Lavado Premium,15000,BZJ-322
5/8/2026,Andres Aguilar,8302-7366,Suv5,Lavado Premium,15000,LSF-011
5/8/2026,Renato Loria,8829-0089,Suv5,Lavado Premium,16950,BZH-652
5/8/2026,Carolina Diaz,8827-5433,Suv5,Lavado Premium,15000,CDC-304
5/8/2026,Edgar Mendez,,suv7,Lavado Premium,15000,MMV-179
5/8/2026,Katherine Brenes,,sedan,Lavado Premium,12000,BZG-800
5/8/2026,Adriana,8317-0441,Suv5,Lavado Premium,15000,PMC-056
5/8/2026,Bernardo Chacon,8998-3806,suv5,Lavado Premium,16500,CL516698
5/8/2026,Emiliano Fernadez,8703-1964,Suv7,Lavado Premium,17000,EFS-007
5/8/2026,David Picado,8725-2856,Suv5,Lavado Premium,15000,RPC-516
5/9/2026,Alfonso,,Suv5,Lavado Premium,16500,HCC-091
5/9/2026,Juan Valderrama,8922-0606,sedan,Lavado Premium,12000,
5/9/2026,Jose Manuel,8412-2541,Suv5,Lavado Premium,15000,DRK-022
5/9/2026,Ligia Mesen,,Suv5,Lavado Premium,10000,
5/9/2026,Alberto Carillo,8873-9111,sedan,Lavado Premium,12000,BZF-158
5/9/2026,Christian Astua,8341-7910,Suv5,Lavado Premium,15000,BQZ-479
5/9/2026,Nazareth Robles,8888-7097,Suv5,Lavado Premium,16500,ACT-052
5/9/2026,Michael Maribel,,sedan,Lavado Premium,5000,
5/9/2026,Maria Sancho,6097-3110,sedan,Lavado Premium,12000,TMJ-316
5/9/2026,Luis Rodriguez,6050-0570,sedan,Lavado Premium,15000,
5/9/2026,Diego Gonzales,8321-0025,sedan,Lavado Premium,12000,MMS-310
5/9/2026,Vanessa Ugalde,8896-4344,suv5,Lavado Premium,15000,
5/11/2026,Henry Tacsan,,suv5,Lavado Premium,0,
5/11/2026,Lisbeth Montero,8829-3745,suv7,Lavado Premium,20000,865814
5/11/2026,Maria Fernanda Morales,8311-2466,suv5,Lavado Premium,15000,WCF-220
5/11/2026,Gustavo Jimenez,8388-3400,suv5,Lavado Premium,16500,
5/11/2026,Dayana Moreno,8302-7297,suv5,Lavado Premium,15000,FHM-375
5/11/2026,Tomas Asenjo,8804-3046,suv5,Lavado Premium,15000,CL344897
5/11/2026,Gabriel Aguilar,,suv5,Lavado Premium,0,
5/11/2026,Victor Jalife,6122-6605,suv5,Lavado Premium,16500,ADG-430
5/11/2026,Natalia Zuñiga,8714-4946,Suv5,Lavado Premium,15000,BSB-936
5/11/2026,Carlos Aguilar,,Suv5,Lavado Premium,15000,
5/12/2026,Lauren Brenes,8703-7000,Suv7,Lavado Premium,17000,MYS-971
5/12/2026,Catalina Luna,8830-1539,suv5,Lavado Premium,12000,FFL-138
5/12/2026,Gloria Valerin,8437-7750,suv5,Lavado Premium,15000,
5/13/2026,Maritza Blanco,8923-8651,suv5,Limpieza de Tapiceria,60000,CRD-093
5/13/2026,Randall Ramirez,8821-1122,suv5,Lavado Premium,15000,RRJ-333
5/13/2026,Ariela Carrillo,,sedan,Lavado Premium,10000,SMY-008
5/13/2026,Hellen Segura,8869-2608,Suv7,Lavado Premium,17000,BKL-848
5/13/2026,Carlos Emilio,8619-0122,Suv5,Lavado Premium,15000,BSP-885
5/13/2026,Marcela Muñoz,6040-8367,Suv5,Lavado Premium,16500,MAR-777
5/13/2026,Teodora,8849-9063,Suv5,Lavado Premium,12000,
5/13/2026,Emiliano Fernadez,8703-1964,Suv5,Lavado Premium,14000,RRS-369
5/13/2026,Kevin Gomez,8408-2994,suv5,Lavado Premium,15000,BZT-152
5/13/2026,Mauricio Solis,6004-2670,Suv7,Lavado Premium,20000,ADN-663
5/13/2026,Roy Salazar,,Moto,Lavado Premium,7000,
5/14/2026,Oscar Mora,7202-4041,Suv7,Lavado Premium,17000,MMS-339
5/14/2026,Paula Carvajal,,Suv5,Lavado Premium,15000,690-350
5/14/2026,Roberto Fernandez,6040-7879,Suv5,Lavado Premium,16500,PEU-002
5/14/2026,Itzania Marotto,7071-0220,sedan,Lavado Premium,12000,KCD-999
5/14/2026,Hansol Do,,suv7,Lavado Premium,17000,
5/14/2026,Sparkles,,suv5,Lavado Premium,8000,
5/14/2026,Milena Campos,8827-9294,suv5,Lavado Premium,15000,BZL-919
5/15/2026,Johan Duran,8347-2871,suv5,Lavado Premium,24000,DVS-104 / CL290151
5/15/2026,Dexter,,suv7,Lavado Premium,15000,BPG-360
5/15/2026,Juliana Uribe,7182-8467,sedan,Lavado Premium,12000,NLC-294
5/15/2026,David Morales,,suv5,Lavado Premium,15000,DVK-359
5/15/2026,Luis Rodriguez,,sedan/suv5,Lavado Premium,30000,
5/15/2026,Cindi Mena,8930-8787,sedan,Lavado Premium,12000,BZF-540
5/15/2026,Yuliet Arias,8815-9154,suv7,Lavado Premium,17000,BTR-861
5/15/2026,Karen Gregory,,suv5,Lavado Premium,12000,854-751
16/5/2026,Jose Barahona,8809-2629,suv5,Lavado Premium,15000,JBJ-921
16/5/2026,Laura Ramirez,6114-1756,sedan,Lavado Premium,12000,472-596
16/5/2026,Maria Isabel Fernandez,,suv5,Lavado Premium,10000,Joyeria
16/5/2026,Diego Zuñiga,8862-2122,suv7,Lavado Premium,17000,DKC-253
16/5/2026,Rebeca Ruiz,7110-7178,suv5,Lavado Premium,16500,BVF-947
16/5/2026,Brayan Calvo,8676-6710,Sedan,Lavado Premium,10000,FDM-724
16/5/2026,Mario Hernandez,7118-2114,sedan,Lavado Premium,10000,MCS-104
16/5/2026,Aileen Ibarra,6288-4108,sedan,Lavado Premium,13500,
16/5/2026,Manuel Gomez,8827-3256,suv5,Lavado Premium,15000,
16/5/2026,Andrea Ruzicka,7291-6606,suv5,Lavado Premium,15000,ABL-222
16/5/2026,Cristina Font,8328-9627,sedan,Lavado Premium,10000,BKW-376
16/5/2026,Isabel Pizarro,7026-9949,sedan,Lavado Premium,12000,
16/5/2026,Luis Rodriguez,,sedan,Lavado Premium,9000,
18/5/2026,Maikol Guarda,7004-0709,moto,Lavado Premium,5000,
18/5/2026,Steven Solano,,sedan,Lavado Premium,12000,CBK-051
18/5/2026,Natalia Romano,,suv6,Lavado Premium,0,
18/5/2026,Francheska,7258-5982,sedan,Lavado Premium,12000,
18/5/2026,Hansol Do,,suv7,Lavado Premium,10000,
18/5/2026,Diego Ovares,8948-9106,suv5,Lavado Premium,15000,DOR-721
18/5/2026,Ivan Porras,,suv5,Lavado Premium,15000,BZS-035
19/5/2026,Sebastian Morales,8725-6769,suv5,Lavado Premium,16500,AAH-575
19/5/2026,Rheiny,,suv7,Lavado Premium,15000,FMS-110
19/5/2026,Erika Sun,8992-1057,suv5,Lavado Premium,15000,BWY-041
19/5/2026,Nicole Villalta,8456-9458,sedan,Lavado Premium,13500,MVV-093
19/5/2026,Pabo Castillo,8829-6527,suv5,Lavado Premium,15000,
19/5/2026,Gonzalo Ortega,,suv5,Lavado Premium,15000,LCN-974
20/5/2026,Alina Montero,8823-5733,suv5,Lavado Premium,10000,
20/5/2026,Maria Fernanda Castillo,,suv5,Lavado Premium,12000,WYL-021
20/5/2026,Carolina Chacon,8872-4369,sedan,Lavado Premium,10000,ABW-064
20/5/2026,Tatiana Arce,8492-3733,suv5,Lavado Premium,15000,TYL-009
20/5/2026,Gabriela Valerin,8887-5790,suv5,Lavado Premium,15000,CXY-222
20/5/2026,Maria Laura Quesada,8343-1323,suv5,Lavado Premium,15000,CBL-069
20/5/2026,Orlando Armijo,8302-3125,suv5,Lavado Premium,12000,
20/5/2026,Fiorella Rodriguez,8826-8282,suv5,Lavado Premium,15000,BND-743
"""


def strip_accents(s: str) -> str:
    return "".join(c for c in unicodedata.normalize("NFD", s) if unicodedata.category(c) != "Mn")


def slug(s: str) -> str:
    s = strip_accents(s.lower())
    s = re.sub(r"[^a-z0-9]+", "_", s).strip("_")
    return s[:55] or "cliente"


def phone_digits(p: str | None) -> str:
    return re.sub(r"\D", "", p or "")


def phone_last8(p: str | None) -> str:
    d = phone_digits(p)
    if len(d) >= 8:
        return d[-8:]
    return d


def parse_date(s: str) -> str:
    s = s.strip()
    if "/" not in s:
        return s
    parts = s.split("/")
    if len(parts[0]) == 4:  # YYYY-MM-DD already
        return s
    if int(parts[0]) > 12:  # 16/5/2026
        d, m, y = parts
    else:
        m, d, y = parts
    return f"{int(y):04d}-{int(m):02d}-{int(d):02d}"


def map_tier(vehicle: str, amount: float) -> tuple[str, str]:
    vl = re.sub(r"\s+", "", (vehicle or "").lower())
    label = (vehicle or "").strip() or "Vehiculo"
    if not vl:
        if amount >= 17000:
            return "suv_xl", "SUV XL / 7"
        if amount >= 13500:
            return "suv_5", "SUV 5 puestos"
        return "sedan", "Sedan"
    if "suv7" in vl or "suvxl" in vl or "suv6" in vl:
        return "suv_xl", label
    if "sedan" in vl:
        return "sedan", label
    if "moto" in vl or "moti" in vl:
        return "sedan", label
    if "pickup" in vl or "buseta" in vl:
        return "suv_5", label
    return "suv_5", label


def split_plates(raw: str) -> tuple[str | None, str | None]:
    raw = (raw or "").strip()
    if not raw or raw.lower() in ("joyeria",):
        return None, None
    if "/" in raw:
        a, b = [x.strip() for x in raw.split("/", 1)]
        return (a or None), (b or None)
    return raw, None


def parse_csv_line(line: str) -> dict | None:
    line = line.strip()
    if not line:
        return None
    parts = [p.strip() for p in line.split(",")]
    if len(parts) < 6:
        return None
    date_s, name = parts[0], parts[1]
    phone = parts[2] if len(parts) > 2 else ""
    vehicle = parts[3] if len(parts) > 3 else ""
    service = parts[4] if len(parts) > 4 else "Lavado Premium"
    amount_s = parts[5] if len(parts) > 5 else "0"
    plate_raw = parts[6] if len(parts) > 6 else ""
    amount = float(amount_s.replace(",", "")) if amount_s.strip() else 0.0
    tier, vlabel = map_tier(vehicle, amount)
    if amount <= 0:
        amount = {"sedan": 12000.0, "suv_5": 15000.0, "suv_xl": 17000.0}[tier]
    p1, p2 = split_plates(plate_raw)
    pd = phone_last8(phone)
    ck = slug(name) + (f"_{pd}" if pd else "")
    return {
        "full_name": name,
        "phone": phone or None,
        "phone_last8": pd or None,
        "client_key": ck,
        "svc_date": parse_date(date_s),
        "vehicle_tier": tier,
        "vehicle_label": vlabel,
        "service_type": service,
        "custom_amount": amount,
        "plate_display": p1,
        "plate2_display": p2,
    }


def sql_str(v: str | None) -> str:
    if v is None or v == "":
        return "NULL"
    return "'" + v.replace("\\", "\\\\").replace("'", "''") + "'"


def load_marzo_rows() -> list[dict]:
    text = (DIR / "import_clientes_marzo_2026.sql").read_text(encoding="utf-8")
    rows = []
    for m in re.finditer(
        r"\('(\d{4}-\d{2}-\d{2})', '([^']+)', '((?:[^'\\]|\\.)*)', (NULL|'[^']*'), '([^']+)', '((?:[^'\\]|\\.)*)', ([\d.]+), (NULL|'[^']*'), (NULL|'[^']*'), '([^']+)'\)",
        text,
    ):
        date_s, slot, name, phone, tier, vlabel, amt, p1, p2, slug_key = m.groups()
        phone = None if phone == "NULL" else phone.replace("\\'", "'")
        p1 = None if p1 == "NULL" else p1
        p2 = None if p2 == "NULL" else p2
        pd = phone_last8(phone)
        ck = slug_key  # keep slug but also match phone
        if pd:
            ck = slug(name) + f"_{pd}"
        rows.append(
            {
                "full_name": name.replace("\\'", "'"),
                "phone": phone,
                "phone_last8": pd or None,
                "client_key": ck,
                "svc_date": date_s,
                "vehicle_tier": tier,
                "vehicle_label": vlabel.replace("\\'", "'"),
                "service_type": "Lavado Premium",
                "custom_amount": float(amt),
                "plate_display": p1,
                "plate2_display": p2,
            }
        )
    return rows


def load_abril_rows() -> list[dict]:
    text = (DIR / "import_clientes_abril_2026.sql").read_text(encoding="utf-8")
    rows = []
    for m in re.finditer(
        r"\('([^']+)', '([^']+)', '(\d{4}-\d{2}-\d{2})', '([^']+)', '((?:[^'\\]|\\.)*)', (NULL|'[\d-]+'), '([^']+)', '((?:[^'\\]|\\.)*)', '([^']+)', ([\d.]+), (NULL|'[^']*')\)",
        text,
    ):
        _, client_key, date_s, slot, name, phone, tier, vlabel, service, amt, plate = m.groups()
        phone = None if phone == "NULL" else phone
        plate = None if plate == "NULL" else plate
        pd = phone_last8(phone)
        rows.append(
            {
                "full_name": name,
                "phone": phone,
                "phone_last8": pd or None,
                "client_key": client_key,
                "svc_date": date_s,
                "vehicle_tier": tier,
                "vehicle_label": vlabel,
                "service_type": service,
                "custom_amount": float(amt),
                "plate_display": plate,
                "plate2_display": None,
            }
        )
    return rows


def assign_slots(rows: list[dict]) -> None:
    per_day: dict[str, int] = {}
    for r in rows:
        d = r["svc_date"]
        t = per_day.get(d, 0)
        h, mi = 9 + (t * 30) // 60, (t * 30) % 60
        r["slot_time"] = f"{h:02d}:{mi:02d}:00"
        r["import_key"] = f"{r['client_key']}_{d.replace('-', '')}_{t:03d}"
        per_day[d] = t + 1


def main() -> None:
    rows: list[dict] = []
    rows.extend(load_marzo_rows())
    rows.extend(load_abril_rows())
    for line in MAYO_RAW.strip().splitlines():
        r = parse_csv_line(line)
        if r:
            rows.append(r)
    assign_slots(rows)
    print(f"Total filas: {len(rows)}")

    out: list[str] = []
    out.append("""-- =====================================================================
-- IMPORT UNIFICADO: marzo + abril + mayo 2026
-- Ejecutar TODO de una vez en phpMyAdmin (lavacarcronos)
-- - Un cliente por telefono (ultimos 8 digitos) o email
-- - Placas: INSERT con ON DUPLICATE KEY (sin error 1062)
-- =====================================================================

USE lavacarcronos;

SET @role_cliente = (SELECT id FROM roles WHERE name = 'cliente' LIMIT 1);
SET @staff_id = (
    SELECT u.id FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE r.name = 'staff' AND u.is_active = 1
    ORDER BY u.id LIMIT 1
);
SET @staff_id = IFNULL(@staff_id, 1);
SET @created_by = @staff_id;

SET @svc_sedan = (SELECT id FROM services WHERE vehicle_tier = 'sedan' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @svc_suv5 = (SELECT id FROM services WHERE vehicle_tier = 'suv_5' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @svc_xl = (SELECT id FROM services WHERE vehicle_tier = 'suv_xl' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @dur_sedan = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_sedan), 90);
SET @dur_suv5 = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_suv5), 110);
SET @dur_xl = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_xl), 130);
SET @pwd_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
SET @email_domain = 'reservas.cronosplaza.local';

DROP TABLE IF EXISTS import_historico_2026;
CREATE TABLE import_historico_2026 (
    import_key VARCHAR(90) NOT NULL,
    client_key VARCHAR(80) NOT NULL,
    svc_date DATE NOT NULL,
    slot_time TIME NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    phone_digits VARCHAR(20) NULL,
    phone_last8 CHAR(8) NULL,
    vehicle_tier VARCHAR(10) NOT NULL,
    vehicle_label VARCHAR(120) NOT NULL,
    service_type VARCHAR(60) NOT NULL,
    custom_amount DECIMAL(10,2) NOT NULL,
    plate_display VARCHAR(32) NULL,
    plate2_display VARCHAR(32) NULL,
    resolved_user_id INT NULL,
    PRIMARY KEY (import_key),
    KEY idx_ih_client_key (client_key),
    KEY idx_ih_phone_last8 (phone_last8)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO import_historico_2026 (
    import_key, client_key, svc_date, slot_time, full_name, phone,
    vehicle_tier, vehicle_label, service_type, custom_amount, plate_display, plate2_display
) VALUES
""")

    vals = []
    for r in rows:
        vals.append(
            f"({sql_str(r['import_key'])}, {sql_str(r['client_key'])}, {sql_str(r['svc_date'])}, "
            f"{sql_str(r['slot_time'])}, {sql_str(r['full_name'])}, {sql_str(r['phone'])}, "
            f"{sql_str(r['vehicle_tier'])}, {sql_str(r['vehicle_label'])}, {sql_str(r['service_type'])}, "
            f"{r['custom_amount']:.2f}, {sql_str(r['plate_display'])}, {sql_str(r.get('plate2_display'))})"
        )
    for i in range(0, len(vals), 25):
        chunk = vals[i : i + 25]
        end = ";\n\n" if i + 25 >= len(vals) else ",\n"
        out.append(",\n".join(chunk) + end)

    out.append("""
UPDATE import_historico_2026
SET phone_digits = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')
WHERE phone IS NOT NULL AND phone <> '';

UPDATE import_historico_2026
SET phone_last8 = CASE
    WHEN phone_digits IS NOT NULL AND LENGTH(phone_digits) >= 8 THEN RIGHT(phone_digits, 8)
    WHEN phone_digits IS NOT NULL AND phone_digits <> '' THEN phone_digits
    ELSE NULL END;

-- Resolver cliente existente (email o telefono)
UPDATE import_historico_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_historico_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL AND i.phone_last8 <> ''
  AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = i.phone_last8;

-- Nuevos clientes (sin duplicar telefono ni email)
INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
SELECT x.full_name, CONCAT(x.client_key, '@', @email_domain), IFNULL(x.phone, ''), @pwd_hash, @role_cliente, 1
FROM (
    SELECT client_key, MAX(full_name) AS full_name, MAX(IFNULL(phone, '')) AS phone, MAX(phone_last8) AS phone_last8
    FROM import_historico_2026
    WHERE resolved_user_id IS NULL
    GROUP BY client_key
) x
WHERE NOT EXISTS (
    SELECT 1 FROM users u WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND BINARY u.email = BINARY CONCAT(x.client_key, '@', @email_domain)
)
AND NOT EXISTS (
    SELECT 1 FROM users u WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND x.phone_last8 IS NOT NULL AND x.phone_last8 <> ''
      AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = x.phone_last8
);

UPDATE import_historico_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_historico_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL AND i.phone_last8 <> ''
  AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = i.phone_last8;

UPDATE users u
INNER JOIN (
    SELECT resolved_user_id, MAX(IFNULL(phone, '')) AS phone
    FROM import_historico_2026
    WHERE resolved_user_id IS NOT NULL AND phone IS NOT NULL AND phone <> ''
    GROUP BY resolved_user_id
) p ON p.resolved_user_id = u.id
SET u.phone = p.phone
WHERE (u.phone IS NULL OR u.phone = '') AND p.phone <> '';

-- Placas: INSERT IGNORE + UPDATE (compatible MariaDB)
INSERT IGNORE INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT d.plate_normalized, d.plate_display, d.uid, d.vehicle_label, 1
FROM (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(i.plate_display) AS plate_display,
        i.resolved_user_id AS uid,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_historico_2026 i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate_display IS NOT NULL AND i.plate_display <> ''
    GROUP BY 1, 2, 3
) d;

UPDATE client_plates cp
INNER JOIN (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(i.plate_display) AS plate_display,
        i.resolved_user_id AS uid,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_historico_2026 i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate_display IS NOT NULL AND i.plate_display <> ''
    GROUP BY 1, 2, 3
) d ON BINARY cp.plate_normalized = BINARY d.plate_normalized
SET cp.client_id = IFNULL(cp.client_id, d.uid),
    cp.plate_display = d.plate_display,
    cp.vehicle_label = d.vehicle_label,
    cp.is_active = 1;

INSERT IGNORE INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT d.plate_normalized, d.plate_display, d.uid, d.vehicle_label, 1
FROM (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate2_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(i.plate2_display) AS plate_display,
        i.resolved_user_id AS uid,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_historico_2026 i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate2_display IS NOT NULL AND i.plate2_display <> ''
    GROUP BY 1, 2, 3
) d;

UPDATE client_plates cp
INNER JOIN (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate2_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(i.plate2_display) AS plate_display,
        i.resolved_user_id AS uid,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_historico_2026 i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate2_display IS NOT NULL AND i.plate2_display <> ''
    GROUP BY 1, 2, 3
) d ON BINARY cp.plate_normalized = BINARY d.plate_normalized
SET cp.client_id = IFNULL(cp.client_id, d.uid),
    cp.plate_display = d.plate_display,
    cp.vehicle_label = d.vehicle_label,
    cp.is_active = 1;

-- Citas
INSERT INTO appointments (
    client_id, plate_id, staff_id, service_id, custom_amount,
    start_datetime, end_datetime, status, notes, created_by
)
SELECT
    i.resolved_user_id,
    cp.id,
    @staff_id,
    CASE
        WHEN i.vehicle_tier = 'sedan' THEN @svc_sedan
        WHEN i.vehicle_tier = 'suv_xl' THEN @svc_xl
        ELSE @svc_suv5
    END,
    i.custom_amount,
    CONCAT(i.svc_date, ' ', i.slot_time),
    DATE_ADD(CONCAT(i.svc_date, ' ', i.slot_time), INTERVAL
        CASE
            WHEN i.vehicle_tier = 'sedan' THEN @dur_sedan
            WHEN i.vehicle_tier = 'suv_xl' THEN @dur_xl
            ELSE @dur_suv5
        END MINUTE),
    'completada',
    CONCAT(
        'Importacion historica 2026',
        ' | ', i.vehicle_label,
        ' | ', i.service_type,
        ' | Total colones: ', CAST(i.custom_amount AS UNSIGNED),
        CASE WHEN i.plate_display IS NOT NULL AND i.plate_display <> ''
            THEN CONCAT(' | Placa: ', UPPER(i.plate_display)) ELSE '' END,
        CASE WHEN i.plate2_display IS NOT NULL AND i.plate2_display <> ''
            THEN CONCAT(' / ', UPPER(i.plate2_display)) ELSE '' END
    ),
    @created_by
FROM import_historico_2026 i
LEFT JOIN client_plates cp ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
WHERE i.resolved_user_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM appointments a
    WHERE a.client_id = i.resolved_user_id
      AND a.start_datetime = CONCAT(i.svc_date, ' ', i.slot_time)
      AND a.status IN ('pendiente','confirmada','completada')
  );

SELECT COUNT(DISTINCT resolved_user_id) AS clientes_vinculados FROM import_historico_2026;
SELECT COUNT(*) AS citas_nuevas FROM appointments WHERE notes LIKE 'Importacion historica 2026%';

DROP TABLE IF EXISTS import_historico_2026;
""")

    out_path = DIR / "import_clientes_historico_2026.sql"
    out_path.write_text("\n".join(out), encoding="utf-8")
    print(f"Escrito: {out_path}")


if __name__ == "__main__":
    main()
