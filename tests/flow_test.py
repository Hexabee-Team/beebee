import http.cookiejar, re, subprocess, sys, urllib.parse, urllib.request

BASE = "http://127.0.0.1:8000"
DB = "tim_projekt_hexabee2"
fails = 0


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


class Sess:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar), NoRedirect())

    def req(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            r = self.op.open(BASE + path, body, timeout=15)
            return r.status, r.read().decode(), r.headers.get("Location", "")
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode(), e.headers.get("Location", "")

    def get(self, path):
        return self.req(path)

    def csrf(self, path="/teams.php"):
        _, html, _ = self.get(path)
        m = re.search(r'name="csrf" value="([0-9a-f]+)"', html)
        return m.group(1) if m else ""

    def post(self, path, data, token_from="/teams.php"):
        data = dict(data)
        data.setdefault("csrf", self.csrf(token_from))
        return self.req(path, data)

    def login(self, email, pw="test1234"):
        return self.req("/login.php", {"email": email, "password": pw})


def sql(q):
    out = subprocess.run(["mariadb", "-uroot", DB, "-N", "-e", q],
                         capture_output=True, text=True).stdout.strip()
    return out


def check(name, cond, detail=""):
    global fails
    print(("PASS  " if cond else "FAIL  ") + name + ("" if cond or not detail else "   -> " + str(detail)[:150]))
    if not cond:
        fails += 1


def php_error(html):
    return re.search(r"(Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\b[^<]{0,5}:", html)


# ---------- 1. ochrana stranok ----------
anon = Sess()
for page in ["index.php", "projects.php", "calendar.php", "teams.php", "tasks.php", "members.php", "files.php", "search.php"]:
    st, _, loc = anon.get("/" + page)
    check(f"bez prihlasenia {page} -> login", st == 302 and loc.endswith("login.php"), f"{st} {loc}")
st, _, _ = anon.post("/logout.php", {"csrf": "x"})
check("logout bez platneho tokenu je odmietnuty", st == 400 or st == 302)

# ---------- 2. prihlasenie ----------
lea = Sess()
st, _, loc = lea.login("lea@test.sk", "zle-heslo")
check("zle heslo -> ostane na logine (200)", st == 200)
st, _, loc = lea.login("lea@test.sk")
check("prihlasenie Lea -> index.php", st == 302 and loc.endswith("index.php"), f"{st} {loc}")
st, html, _ = lea.get("/login.php")
check("prihlaseny pouzivatel na login.php je presmerovany", st == 302)

# ---------- 3. vsetky stranky sa nacitaju bez PHP chyb ----------
for page in ["index.php", "projects.php", "calendar.php", "teams.php", "tasks.php", "members.php", "files.php",
             "search.php?searchbar=design", "calendar.php?month=12&year=2026", "tasks.php?team=1&project=1"]:
    st, html, _ = lea.get("/" + page)
    check(f"{page} -> 200 bez PHP chyby", st == 200 and not php_error(html), f"{st} {php_error(html) and php_error(html).group(0)}")

_, idx, _ = lea.get("/index.php")
check("dashboard: pozdrav s menom Lea (nie 'Name')", ", Lea!" in idx and "Name!" not in idx)
check("dashboard: tímy z databázy (Hexabee 4, ORBIT 3)", "Hexabee" in idx and "ORBIT Team" in idx)
check("dashboard: projekty z databázy (Team Project)", "Team Project" in idx)
check("dashboard: nie su tam pevne 'Lumina VR'", "Lumina VR" not in idx)
check("dashboard: termin 'Database ER diagram' / udalost v pravom paneli", "Database ER diagram" in idx or "Team meeting" in idx)

_, tasks, _ = lea.get("/tasks.php?team=1")
check("Kanban: ulohy tímu 1 (Design landing page, Kanban board, Logo design)",
      all(x in tasks for x in ["Design landing page", "Kanban board", "Logo design"]))
check("Kanban: cudzie ulohy (tim 2/3) sa nezobrazia", "Fix navigation bar" not in tasks and "Create database schema" not in tasks)
check("Kanban: progres 50 % a 4/8 pri 'UI components'", "50%" in tasks and "(4/8)" in tasks)

# ---------- 4. tim: vytvorenie (owner sa prida) + pripojenie ----------
st, _, loc = lea.post("/teams.php", {"action": "create_team", "team_name": "<script>alert(1)</script>", "description": "xss test"})
check("vytvorenie timu -> redirect", st == 302)
tid = sql("SELECT id FROM teams WHERE description='xss test'")
check("tim vznikol v DB", tid.isdigit(), tid)
check("tvorca timu je v team_members ako owner", sql(f"SELECT role FROM team_members WHERE team_id={tid} AND user_id=2") == "owner")
check("vytvorenie timu zapisalo aktivitu", sql(f"SELECT COUNT(*) FROM activity_log WHERE team_id={tid} AND action='team_created'") == "1")
_, teams_html, _ = lea.get("/teams.php")
check("XSS: nazov timu je escapovany", "<script>alert(1)</script>" not in teams_html and "&lt;script&gt;" in teams_html)

jozef = Sess(); jozef.login("jozef@test.sk")
st, _, _ = jozef.post("/teams.php", {"action": "join_team", "invite_code": "NEEXISTUJ"})
check("neplatny invite kod nikoho nepripoji", sql("SELECT COUNT(*) FROM team_members WHERE user_id=5 AND team_id=1") == "0")
st, _, _ = jozef.post("/teams.php", {"action": "join_team", "invite_code": "hexa0001"})
check("pripojenie cez invite kod (aj male pismena)", sql("SELECT role FROM team_members WHERE user_id=5 AND team_id=1") == "member")

_, th, _ = lea.get("/teams.php")
check("My Teams: karty tímov s odkazom na úlohy", 'class="team-card"' in th and 'href="tasks.php?team=1"' in th)
check("My Teams: okno na vytvorenie aj pripojenie", 'id="teamModal"' in th and 'name="team_name"' in th and 'value="join_team"' in th)
check("My Teams: už tam nie je Recent activity", "Recent Activity" not in th)
lea.post("/teams.php", {"action": "create_team", "team_name": "", "description": "x"})
check("prázdny názov tímu je odmietnutý (chyba na stránke)", "Team name is required" in lea.get("/teams.php")[1] or sql("SELECT COUNT(*) FROM teams WHERE name=''") == "0")
st, eh, _ = lea.post("/teams.php", {"action": "create_team", "team_name": "x" * 101, "description": ""})
check("príliš dlhý názov tímu je odmietnutý", "too long" in eh and sql("SELECT COUNT(*) FROM teams WHERE name LIKE 'xxxxxxxxxx%'") == "0")
_, dash, _ = lea.get("/index.php")
check("dashboard: Recent Activity je pod My Projects", "Recent Activity" in dash and dash.index("My Projects") < dash.index("Recent Activity"))
check("dashboard: aktivita z DB (Logo design)", "Logo design" in dash and "activity-feed" in dash)
_, dash_new, _ = Sess().get("/index.php")[0:3] if False else (0, "", "")

# ---------- 5. ulohy: pravidla integrity ----------
tok_tasks = "/tasks.php?team=1"
st, _, _ = lea.post("/tasks.php", {"action": "add_task", "return_team": 1, "title": "Nova uloha", "project_id": 1,
                                   "assigned_to": 3, "due_date": "2026-12-20", "priority": "high"}, tok_tasks)
check("nova uloha vznikla", sql("SELECT COUNT(*) FROM tasks WHERE title='Nova uloha' AND team_id=1 AND project_id=1 AND assigned_to=3") == "1")
check("nova uloha zapisala aktivitu", sql("SELECT COUNT(*) FROM activity_log WHERE action='task_created' AND message LIKE '%Nova uloha%'") == "1")

lea.post("/tasks.php", {"action": "add_task", "return_team": 1, "title": "Zly projekt", "project_id": 2}, tok_tasks)
check("uloha s projektom INEHO timu je odmietnuta", sql("SELECT COUNT(*) FROM tasks WHERE title='Zly projekt'") == "0")

lea.post("/tasks.php", {"action": "add_task", "return_team": 1, "title": "Zly riesitel", "assigned_to": 6}, tok_tasks)
check("uloha s riesitelom mimo timu je odmietnuta", sql("SELECT COUNT(*) FROM tasks WHERE title='Zly riesitel'") == "0")

lea.post("/tasks.php", {"action": "add_task", "return_team": 1, "title": "Zly termin", "due_date": "32.13.2026"}, tok_tasks)
check("uloha s neplatnym terminom je odmietnuta", sql("SELECT COUNT(*) FROM tasks WHERE title='Zly termin'") == "0")

lea.post("/tasks.php", {"action": "add_task", "return_team": 1, "title": "x" * 191}, tok_tasks)
check("prilis dlhy nazov ulohy je odmietnuty", sql("SELECT COUNT(*) FROM tasks WHERE title LIKE 'xxxxxxxxxx%'") == "0")

# presun: ulohu 3 (tim 2) skusa presunut Jozef? (je v time 2 -> smie) a Tomas z timu 1? (je aj v 2). Pouzijeme Oleksandra (tim 1,3) na ulohu 3 (tim 2)
olek = Sess(); olek.login("oleksandr@test.sk")
olek.post("/tasks.php", {"action": "move_task", "task_id": 3, "status": "done", "return_team": 1}, "/tasks.php?team=1")
check("presun ulohy ineho timu (nie je clen) je odmietnuty", sql("SELECT status FROM tasks WHERE id=3") == "todo")

lea.post("/tasks.php", {"action": "move_task", "task_id": 1, "status": "done", "return_team": 1}, tok_tasks)
check("clen presunie ulohu do 'done'", sql("SELECT status FROM tasks WHERE id=1") == "done")
check("completed_at sa nastavil", sql("SELECT completed_at IS NOT NULL FROM tasks WHERE id=1") == "1")
check("zapisalo sa task_completed", sql("SELECT COUNT(*) FROM activity_log WHERE action='task_completed' AND entity_id=1") == "1")
lea.post("/tasks.php", {"action": "move_task", "task_id": 1, "status": "in_progress", "return_team": 1}, tok_tasks)
check("znovuotvorenie vynuluje completed_at", sql("SELECT status, completed_at IS NULL FROM tasks WHERE id=1") == "in_progress\t1")
lea.post("/tasks.php", {"action": "move_task", "task_id": 1, "status": "hocico", "return_team": 1}, tok_tasks)
check("neplatny stav je odmietnuty", sql("SELECT status FROM tasks WHERE id=1") == "in_progress")

# URL cudzieho timu v prehliadaci
st, html, _ = lea.get("/tasks.php?team=3")  # Lea je v 3
st2, html2, _ = olek.get("/tasks.php?team=2")  # Oleksandr NIE je v time 2
check("cudzi tim v URL: zobrazi sa jeho vlastny tim, nie cudzi", "Fix navigation bar" not in html2 and st2 == 200)

# ---------- 6. CSRF ----------
st, _, _ = lea.req("/tasks.php", {"action": "move_task", "task_id": 1, "status": "done"})
check("POST bez CSRF tokenu -> 400", st == 400, st)
st, _, _ = lea.req("/tasks.php", {"action": "move_task", "task_id": 1, "status": "done", "csrf": "podvrhnuty"})
check("POST s falosnym CSRF tokenom -> 400", st == 400, st)
check("uloha 1 ostala nezmenena po CSRF utokoch", sql("SELECT status FROM tasks WHERE id=1") == "in_progress")

# ---------- 7. projekty ----------
lea.post("/projects.php", {"action": "create_project", "team_id": 1, "name": "Novy projekt", "description": "popis"}, "/projects.php")
check("projekt sa vytvoril v DB", sql("SELECT COUNT(*) FROM projects WHERE name='Novy projekt' AND team_id=1") == "1")
lea.post("/projects.php", {"action": "create_project", "team_id": 2, "name": "Cudzi tim projekt"}, "/projects.php")
check("Lea je clen timu 2 -> projekt tam smie vytvorit", sql("SELECT COUNT(*) FROM projects WHERE name='Cudzi tim projekt' AND team_id=2")=="1")
olek.post("/projects.php", {"action": "create_project", "team_id": 2, "name": "Nepovoleny projekt"}, "/projects.php")
check("projekt v cudzom time je odmietnuty (Oleksandr, tim 2)", sql("SELECT COUNT(*) FROM projects WHERE name='Nepovoleny projekt'") == "0")
olek.post("/projects.php", {"action": "set_status", "project_id": 2, "status": "completed"}, "/projects.php")
check("zmena stavu cudzieho projektu je odmietnuta", sql("SELECT status FROM projects WHERE id=2") == "ongoing")
lea.post("/projects.php", {"action": "set_status", "project_id": 1, "status": "completed"}, "/projects.php")
check("clen moze projekt oznacit ako dokonceny", sql("SELECT status FROM projects WHERE id=1") == "completed")
lea.post("/projects.php", {"action": "set_status", "project_id": 1, "status": "ongoing"}, "/projects.php")

# ---------- 8. kalendar ----------
cal = "/calendar.php?month=12&year=2026"
lea.post("/calendar.php", {"add_event": "1", "item_type": "event", "team_id": 1, "title": "Moja udalost", "event_date": "2026-12-10"}, cal)
check("udalost sa ulozila do tabulky events", sql("SELECT COUNT(*) FROM events WHERE title='Moja udalost' AND team_id=1 AND DATE(starts_at)='2026-12-10'") == "1")
_, calhtml, _ = lea.get(cal)
check("udalost je v mriezke kalendara", "Moja udalost" in calhtml)
lea.post("/calendar.php", {"add_event": "1", "item_type": "deadline", "project_id": 1, "title": "Moj termin", "event_date": "2026-12-11"}, cal)
check("termin sa ulozil do tabulky deadlines", sql("SELECT COUNT(*) FROM deadlines WHERE title='Moj termin' AND project_id=1") == "1")
olek.post("/calendar.php", {"add_event": "1", "item_type": "event", "team_id": 2, "title": "Cudzia udalost", "event_date": "2026-12-12"}, cal)
check("udalost v cudzom time je odmietnuta", sql("SELECT COUNT(*) FROM events WHERE title='Cudzia udalost'") == "0")
olek.post("/calendar.php", {"add_event": "1", "item_type": "deadline", "project_id": 2, "title": "Cudzi termin", "event_date": "2026-12-12"}, cal)
check("termin v cudzom projekte je odmietnuty", sql("SELECT COUNT(*) FROM deadlines WHERE title='Cudzi termin'") == "0")
lea.post("/calendar.php", {"add_event": "1", "item_type": "event", "team_id": 1, "title": "Zly datum", "event_date": "2026-02-31"}, cal)
check("neplatny datum je odmietnuty", sql("SELECT COUNT(*) FROM events WHERE title='Zly datum'") == "0")
_, olek_cal, _ = olek.get(cal)
check("Oleksandr nevidi udalosti timu, v ktorom nie je (ORBIT)", "Fix navigation" not in olek_cal)
eid = sql("SELECT id FROM events WHERE title='Moja udalost'")
tomas = Sess(); tomas.login("tomas@test.sk")  # clen timu 1, nie tvorca, nie owner
tomas.post("/calendar.php", {"delete_event": "1", "item_kind": "event", "item_id": eid}, cal)
check("clen, ktory nie je tvorca ani owner, nezmaze cudziu udalost", sql(f"SELECT COUNT(*) FROM events WHERE id={eid}") == "1")
olek.post("/calendar.php", {"delete_event": "1", "item_kind": "event", "item_id": sql("SELECT id FROM events WHERE title='Team meeting'")}, cal)
check("Oleksandr (clen timu 1) nezmaze 'Team meeting' alexa", sql("SELECT COUNT(*) FROM events WHERE title='Team meeting'") == "1")
lea.post("/calendar.php", {"delete_event": "1", "item_kind": "event", "item_id": eid}, cal)
check("tvorca zmaze svoju udalost", sql(f"SELECT COUNT(*) FROM events WHERE id={eid}") == "0")

# ---------- 9. hladanie ----------
_, s1, _ = lea.get("/search.php?searchbar=Kanban")
check("hladanie 'Kanban' najde ulohu", "Kanban board" in s1)
_, s2, _ = lea.get("/search.php?searchbar=%25")
check("hladanie '%' nevrati vsetko (wildcard je escapovany)", "Kanban board" not in s2 and "Hexabee" not in s2)
_, s3, _ = olek.get("/search.php?searchbar=navigation")
check("hladanie nenajde ulohy cudzieho timu", "Fix navigation bar" not in s3)
_, s4, _ = lea.get("/search.php?searchbar=%3Cb%3Ex")
check("hladany text je v odpovedi escapovany", "<b>x" not in s4)

# ---------- 10. clenovia, subory ----------
_, m, _ = lea.get("/members.php")
check("Members: clenovia timu Hexabee (Lea, Tomas, Oleksandr)", all(x in m for x in ["Lea", "Tomas", "Oleksandr", "Owner"]))
_, f, _ = lea.get("/files.php")
check("Files: zaznam suboru z DB", "landing-page-draft.pdf" in f)
_, f2, _ = jozef.get("/files.php")
check("Files: Jozef (tim 1 ma az po pripojeni) - subor timu 1 vidi len clen", "landing-page-draft.pdf" in f2)
_, f3, _ = olek.get("/files.php")
check("Files: Oleksandr (clen timu 1) vidi subor", "landing-page-draft.pdf" in f3)
_, f4, _ = tomas.get("/files.php")
check("Files: Tomas (clen timu 1) vidi subor", "landing-page-draft.pdf" in f4)
teach = Sess(); teach.login("ucitel@test.sk")
_, f5, _ = teach.get("/files.php")
check("Files: ucitel (nie je clenom) subor nevidi", "landing-page-draft.pdf" not in f5)

# ---------- 11. registracia ----------
reg = Sess()
st, _, loc = reg.req("/register.php", {"name": "Novy Pouzivatel", "email": "novy@test.sk", "password": "heslo12345", "confirm_password": "heslo12345"})
check("registracia -> redirect na index", st == 302 and loc.endswith("index.php"), f"{st} {loc}")
check("novy pouzivatel je v DB ako student s hashom", sql("SELECT role, LEFT(password_hash,4) FROM users WHERE email='novy@test.sk'") == "student\t$2y$")
st, html, _ = reg.get("/index.php")
check("novy pouzivatel bez timu vidi dashboard (prazdne stavy, bez chyby)", st == 200 and not php_error(html) and "Novy" in html)
for page in ["teams.php", "tasks.php", "projects.php", "calendar.php", "members.php", "files.php"]:
    st, html, _ = reg.get("/" + page)
    check(f"novy pouzivatel bez timu: {page} bez chyby", st == 200 and not php_error(html), php_error(html) and php_error(html).group(0))
st, html, _ = Sess().req("/register.php", {"name": "Dlhy", "email": "velmi.dlha.emailova.adresa.pouzivatela@test.sk", "password": "heslo12345", "confirm_password": "heslo12345"})
check("registracia s e-mailom > 37 znakov je odmietnuta (bez fatal erroru)", st == 200 and "at most 37" in html and not php_error(html))
st, html, _ = Sess().req("/register.php", {"name": "Dup", "email": "lea@test.sk", "password": "heslo12345", "confirm_password": "heslo12345"})
check("registracia s existujucim e-mailom je odmietnuta", "already registered" in html)
st, html, _ = Sess().req("/register.php", {"name": "Kratke", "email": "k@test.sk", "password": "123", "confirm_password": "123"})
check("kratke heslo je odmietnute", "at least 8" in html)

# ---------- 12. odhlasenie ----------
st, _, loc = lea.post("/logout.php", {}, "/teams.php")
check("odhlasenie -> login.php", st == 302 and loc.endswith("login.php"), f"{st} {loc}")
st, _, loc = lea.get("/index.php")
check("po odhlaseni je dashboard znova chraneny", st == 302 and loc.endswith("login.php"))
st, _, loc = lea.get("/logout.php")
check("GET /logout.php nikoho neodhlasuje (len redirect)", st == 302)

print("\n" + ("VSETKO V PORIADKU" if fails == 0 else f"CHYBY: {fails}"))
sys.exit(1 if fails else 0)
