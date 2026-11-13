import base64
import csv
import html
import os
import platform
import random
import re
import sys
import time
from datetime import date, datetime, timedelta
from urllib.parse import parse_qs, urlparse

import selenium
from selenium import webdriver
from selenium.common.exceptions import NoAlertPresentException
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ------------------------------------------------------------------ SETTINGS
BASE_URL = "http://127.0.0.1:8000"
PASSWORD = "password"
ACCOUNTS = {
    "student": "bala@edutrack.test",
    "member2": "danish@edutrack.test", 
    "leader": "aina@edutrack.test",
    "lecturer": "lecturer@edutrack.test",
    "admin": "admin@edutrack.test",
}

# Pages that are opened directly when a sidebar link cannot be found (edit if your URLs differ)
ROUTES = {
    "dashboard": "/student-dashboard",
    "tasks": "/tasks",
    "workgroup": None,                       # real URL is /workgroups/{id}, so this page is opened by clicking its link
    "contribution": "/contribution",
    "history": "/history",
    "settings": "/settings",
    "cgpa": "/cgpa-planner",
    "lec_dashboard": "/lecturer",
    "plagiarism": "/lecturer/plagiarism/checker",
    "reports_create": "/reports/create",
    "adm_subjects": "/admin/subjects",
    "adm_workgroups": "/admin/workgroups",
    "adm_system": "/admin/system-data",
}

# Names of real students in your database (used by the "create workgroup using member names" test)
STUDENT_NAMES = []   # e.g. ["Aina", "Bala", "Chen"]  (only needed if existing workgroups have too few members)

# Logical field name -> possible name="" / id="" / placeholder / label text on the real pages
FIELDS = {
    "name": ["name"],
    "email": ["email"],
    "password": ["password"],
    "password_confirm": ["password_confirmation", "confirm_password", "password_confirm", "confirm"],
    "current_password": ["current_password", "old_password"],
    "institution": ["institution", "university", "study"],
    "course": ["course", "programme", "program"],
    "account_type": ["account_type", "user_type", "role"],
    "student_role": ["student_role", "team_role", "student_type", "role"],
    "title": ["title", "task_title"],
    "status": ["status"],
    "assignee": ["assigned_to", "assignee", "assigned"],
    "due_date": ["due_date", "due", "deadline"],
    "hours": ["actual_hours", "hours"],
    "completion": ["completion_percentage", "completion", "progress_percentage"],
    "workgroup_name": ["workgroup_name", "name"],
    "progress_date": ["progress_date", "recorded_at", "date"],
    "progress_value": ["completion_percentage", "completion", "progress"],
    "cgpa": ["cgpa", "cgpa_goal", "target"],
    "cgpa_date": ["recorded_at", "date"],
    "student": ["student_id", "student"],
    "workgroup": ["workgroup_id", "workgroup"],
    "existing_report": ["report_id", "existing_report", "report"],
    "code": ["code", "subject_code"],
    "subject_name": ["name", "subject_name"],
    "lecturer": ["lecturer_id", "lecturer"],
    "credits": ["credits", "credit_hours", "credit"],
    "semester": ["semester"],
    "subject": ["subject_id", "subject"],
    "leader": ["leader_id", "team_leader_id", "leader", "team_leader"],
    "members": ["members", "member_names", "member_ids"],
}
# ---------------------------------------------------------------------------

HERE = os.path.dirname(os.path.abspath(__file__))
RESULTS_DIR = os.path.join(HERE, "results")
SHOTS_DIR = os.path.join(RESULTS_DIR, "screenshots")
DL_DIR = os.path.join(RESULTS_DIR, "downloads")
FIX_DIR = os.path.join(RESULTS_DIR, "_fixtures")
for _d in (SHOTS_DIR, DL_DIR, FIX_DIR):
    os.makedirs(_d, exist_ok=True)

driver = None
results = []
ALERTS = []              # text of browser pop-ups (alert / confirm) that the script accepted
LAST = {"el": None}      # last form field typed into (used to find the right Save button)
SCRATCH = {}             # a brand-new student account created once and re-used by profile tests

ERROR_MARKERS = ["Exception trace", "Whoops", "Server Error", "UNHANDLED"]
UPPER = "ABCDEFGHIJKLMNOPQRSTUVWXYZ"
LOWER = "abcdefghijklmnopqrstuvwxyz"


# ------------------------------------------------------------------ BASIC HELPERS
def current_path():
    return urlparse(driver.current_url).path


def page_text():
    return driver.find_element(By.TAG_NAME, "body").text


def has_text(text):
    return text.lower() in page_text().lower()


def expect(condition, fail_message):
    """If the condition is false, the test FAILS with this message."""
    if not condition:
        raise AssertionError(fail_message)


def visible(elements):
    return [e for e in elements if e.is_displayed()]


def ci(text):
    """XPath: this element's text contains `text` (ignoring upper/lower case)."""
    return f"contains(translate(normalize-space(.), '{UPPER}', '{LOWER}'), '{text.lower()}')"


def ci_exact(text):
    return f"translate(normalize-space(.), '{UPPER}', '{LOWER}') = '{text.lower()}'"


def settle(seconds=0.8):
    """Short pause, and accept browser alert/confirm pop-ups (their text is remembered in ALERTS)."""
    time.sleep(seconds)
    for _ in range(3):
        try:
            alert = driver.switch_to.alert
            ALERTS.append(alert.text)
            alert.accept()
            time.sleep(0.5)
        except NoAlertPresentException:
            break


def collect_alerts(seconds=4):
    """Wait a few seconds for late pop-ups (e.g. after a fetch finishes) and remember their text."""
    end = time.time() + seconds
    while time.time() < end:
        settle(0.3)


def click_el(el):
    driver.execute_script("arguments[0].scrollIntoView({block:'center'});", el)
    try:
        el.click()
    except Exception:
        driver.execute_script("arguments[0].click();", el)
    settle()


def wait_text(text, timeout=6):
    """Wait until the page shows `text` (useful for flash messages that appear a moment later)."""
    end = time.time() + timeout
    while time.time() < end:
        try:
            if has_text(text):
                return True
        except Exception:
            pass
        time.sleep(0.3)
    return False


def expect_text(text, timeout=6, what=None):
    expect(wait_text(text, timeout), what or f"Expected the page to show '{text}' but it did not")


def percents():
    return re.findall(r"\d+(?:\.\d+)?\s*%", page_text())


def unique(prefix):
    return f"{prefix}{random.randint(10000, 99999)}"


def future_date(days=14):
    return (date.today() + timedelta(days=days)).isoformat()


def date_variants(d=None):
    d = d or date.today()
    return [d.isoformat(), d.strftime("%d/%m/%Y"), d.strftime("%d-%m-%Y"),
            f"{d.day} {d.strftime('%b')} {d.year}", f"{d.strftime('%b')} {d.day}, {d.year}",
            f"{d.day} {d.strftime('%B')} {d.year}", f"{d.strftime('%B')} {d.day}, {d.year}"]


def count_date(d=None):
    text = page_text()
    return sum(text.count(v) for v in date_variants(d))

def page_inventory():
    links = [e.text.strip() for e in driver.find_elements(By.CSS_SELECTOR, "a, button") if e.is_displayed() and e.text.strip()]
    fields = [(e.tag_name, e.get_attribute("name") or e.get_attribute("id")) for e in
              driver.find_elements(By.CSS_SELECTOR, "input, select, textarea") if e.is_displayed()]
    return f"URL {current_path()} | buttons/links: {links[:25]} | fields: {fields[:15]}"


def workgroup_id():
    """Find the leader's workgroup id from links on the dashboard or My Tasks page."""
    for page in ("/student-dashboard", "/tasks"):
        open_path(page)
        m = re.search(r"/workgroups/([A-Za-z0-9_-]+)", driver.page_source)
        if m:
            return m.group(1)
    raise AssertionError("Could not find a workgroup id on the dashboard or /tasks. " + page_inventory())


def open_edit_page():
    """From a task's page (/tasks/{id}), open /tasks/{id}/edit directly."""
    m = re.search(r"/tasks/([A-Za-z0-9_-]+)", current_path())
    expect(m, f"Not on a task page: {current_path()}")
    open_path(f"/tasks/{m.group(1)}/edit")


# ------------------------------------------------------------------ NAVIGATION HELPERS
def open_path(path):
    driver.get(BASE_URL + path)
    time.sleep(0.5)


def go(labels, route_key=None):
    """Click a link by its text (exact match first, then 'contains'); otherwise open the fallback route."""
    for label in labels:
        for xpath in (f"//a[{ci_exact(label)}]", f"//a[{ci(label)}]"):
            found = visible(driver.find_elements(By.XPATH, xpath))
            if found:
                click_el(found[0])
                return
    if route_key and ROUTES.get(route_key):
        open_path(ROUTES[route_key])
        return
    raise AssertionError(f"Link not found: {' / '.join(labels)}")


def click_text(*labels, required=True, scope=None):
    """Click the first visible button/link/tab whose text matches one of `labels` (in the order given)."""
    root = scope if scope is not None else driver
    prefix = "." if scope is not None else ""
    for label in labels:
        for exact in (True, False):
            cond = ci_exact(label) if exact else ci(label)
            xpath = (f"{prefix}//*[(self::a or self::button or self::label or self::summary or @role='button' or @role='tab')"
                     f" and {cond}]")
            found = visible(root.find_elements(By.XPATH, xpath))
            if not found:
                low = label.lower()
                found = visible(root.find_elements(
                    By.XPATH,
                    f"{prefix}//input[(@type='submit' or @type='button') and "
                    f"contains(translate(@value,'{UPPER}','{LOWER}'),'{low}')]"))
            if found:
                click_el(found[0])
                return True
    if required:
        raise AssertionError(f"Button/link not found: {' / '.join(labels)}")
    return False


def confirm_dialog():
    """Click 'Yes / Confirm / Delete' in an on-page modal, if one is showing."""
    for label in ("yes", "confirm", "delete", "ok", "proceed", "log out", "logout", "sign out"):
        found = visible(driver.find_elements(
            By.XPATH,
            f"//*[contains(@class,'modal') or @role='dialog' or self::dialog]//button[{ci(label)}]"))
        if found:
            click_el(found[-1])
            return True
    return False


def table_rows():
    rows = visible(driver.find_elements(By.CSS_SELECTOR, "table tbody tr"))
    return rows or visible(driver.find_elements(By.CSS_SELECTOR, "main li, .card li, ul.list li"))


def row_for(text):
    found = visible(driver.find_elements(By.XPATH, f"//tr[{ci(text)}] | //li[{ci(text)}]"))
    expect(found, f"No row containing '{text}' was found on the page")
    return found[0]


def click_in_row(row_text, *labels):
    row = row_for(row_text)
    if not click_text(*labels, required=False, scope=row):
        raise AssertionError(f"No '{labels[0]}' button found in the row of '{row_text}'")
    confirm_dialog()
    settle(0.5)

def click_delete_for(title):
    """Find the card containing `title`, climb up until it has a Delete button, and click it."""
    matches = visible(driver.find_elements(By.XPATH, f"//*[{ci(title)}]"))
    expect(matches, f"Task '{title}' not found on the page. {page_inventory()}")
    node = matches[-1]                      # the deepest element that contains the title
    for _ in range(8):
        btns = visible(node.find_elements(
            By.XPATH, f".//*[self::button or self::a or self::input[@type='submit']]"
                      f"[{ci('delete')} or contains(@value,'Delete')]"))
        if btns:
            click_el(btns[0])
            confirm_dialog()
            settle(0.5)
            return
        node = node.find_element(By.XPATH, "..")
    raise AssertionError("No Delete button on the task card. " + page_inventory())


# ------------------------------------------------------------------ FORM HELPERS
def find_field(key, required=True, allow_hidden=False):
    names = FIELDS.get(key, [key])
    passes = []
    for n in names:                                   # pass 1: exact name / id
        passes += [(By.NAME, n), (By.ID, n)]
    for n in names:                                   # pass 2: partial name / id / placeholder
        passes += [(By.CSS_SELECTOR, f"[name*='{n}' i]"), (By.CSS_SELECTOR, f"[id*='{n}' i]"),
                   (By.CSS_SELECTOR, f"[placeholder*='{n}' i]")]
    for by, sel in passes:
        for el in driver.find_elements(by, sel):
            if el.get_attribute("type") == "hidden" or el.tag_name not in ("input", "select", "textarea"):
                continue
            if allow_hidden or el.is_displayed():
                return el
    for n in names:                                   # pass 3: <label>
        for lab in visible(driver.find_elements(By.XPATH, f"//label[{ci(n.replace('_', ' '))}]")):
            target = lab.get_attribute("for")
            try:
                if target:
                    return driver.find_element(By.ID, target)
                return lab.find_element(By.CSS_SELECTOR, "input,select,textarea")
            except Exception:
                pass
    if required:
        raise AssertionError(f"Field not found: '{key}' (tried {names}). {page_inventory()}")
    return None


def set_value(key, value):
    el = find_field(key)
    LAST["el"] = el
    if el.tag_name == "select":
        choose(key, text=str(value))
        return
    kind = (el.get_attribute("type") or "").lower()
    if kind == "datetime-local" and len(str(value)) == 10:
        value = f"{value}T09:00"
    if kind in ("date", "time", "datetime-local", "number", "range"):
        driver.execute_script(
            "arguments[0].value = arguments[1];"
            "arguments[0].dispatchEvent(new Event('input',{bubbles:true}));"
            "arguments[0].dispatchEvent(new Event('change',{bubbles:true}));", el, str(value))
    else:
        el.clear()
        el.send_keys(str(value))


def choose(key, text=None, index=None):
    """Pick an option in a <select>. `index` counts only real options (skips the empty placeholder)."""
    el = find_field(key)
    LAST["el"] = el
    expect(el.tag_name == "select", f"Field '{key}' is not a drop-down list")
    sel = Select(el)
    if text is not None:
        for o in sel.options:
            if text.lower() in o.text.lower():
                sel.select_by_visible_text(o.text)
                return o.text
        raise AssertionError(f"Option '{text}' not found in the '{key}' list")
    real = [o for o in sel.options if (o.get_attribute("value") or "").strip()]
    expect(len(real) > (index or 0), f"The '{key}' list has no option number {(index or 0) + 1}")
    real[index or 0].click()
    return real[index or 0].text


def pick_choice(key, text):
    """Account-type style controls: a drop-down, a tab/button with that text, or a radio button."""
    for n in FIELDS.get(key, [key]):                       # 1) a drop-down with an exact name/id
        for el in driver.find_elements(By.CSS_SELECTOR, f"select[name='{n}'], select[id='{n}']"):
            if el.is_displayed():
                sel = Select(el)
                for o in sel.options:
                    if text.lower() in o.text.lower():
                        sel.select_by_visible_text(o.text)
                        return
    if click_text(text, required=False):                   # 2) a tab / button / label with that text
        time.sleep(0.5)
        return
    radios = driver.find_elements(By.CSS_SELECTOR, f"input[type='radio'][value*='{text.lower().replace(' ', '_')}' i]")
    radios += driver.find_elements(By.CSS_SELECTOR, f"input[type='radio'][value*='{text.lower().replace(' ', '')}' i]")
    for r in radios:                                       # 3) a radio button
        driver.execute_script("arguments[0].click();", r)
        settle(0.3)
        return
    raise AssertionError(f"Could not find the '{text}' choice on the page (button, tab, radio or drop-down)")


def fill_required_blanks():
    """Fill any visible required box that is still empty (extra fields such as staff ID, department...)."""
    for el in driver.find_elements(By.CSS_SELECTOR, "form [required]"):
        try:
            if not el.is_displayed() or el.get_attribute("value"):
                continue
            kind = (el.get_attribute("type") or "text").lower()
            if el.tag_name == "select":
                opts = [o for o in Select(el).options if (o.get_attribute("value") or "").strip()]
                if opts:
                    opts[0].click()
            elif kind == "checkbox":
                if not el.is_selected():
                    driver.execute_script("arguments[0].click();", el)
            elif kind == "number":
                driver.execute_script("arguments[0].value = '1';", el)
            elif kind in ("text", "tel", "search") or el.tag_name == "textarea":
                el.send_keys("Test 123")
        except Exception:
            pass


def submit_form(*fallback_labels):
    """Click the Save/Submit button of the form we are filling in (not the Log Out button)."""
    el = LAST["el"]
    btns = []
    if el is not None:
        try:
            form = el.find_element(By.XPATH, "./ancestor::form")
            btns = visible(form.find_elements(
                By.CSS_SELECTOR, "button[type='submit'], input[type='submit'], button:not([type])"))
        except Exception:
            btns = []
    if btns:
        click_el(btns[-1])
        time.sleep(0.7)
    else:
        click_text(*(fallback_labels or ("save", "create", "update", "submit")))
        time.sleep(0.7)
    LAST["el"] = None


def upload(path):
    inputs = driver.find_elements(By.CSS_SELECTOR, "input[type='file']")
    expect(inputs, "No file upload box found on the page")
    inputs[0].send_keys(path)
    time.sleep(0.5)


# ------------------------------------------------------------------ DOWNLOAD / FIXTURE HELPERS
def clear_downloads():
    for f in os.listdir(DL_DIR):
        try:
            os.remove(os.path.join(DL_DIR, f))
        except OSError:
            pass


def wait_download(ext=None, timeout=20):
    end = time.time() + timeout
    while time.time() < end:
        files = [f for f in os.listdir(DL_DIR) if not f.endswith((".crdownload", ".tmp"))]
        if ext:
            files = [f for f in files if f.lower().endswith(ext)]
        if files:
            return files[0]
        time.sleep(0.5)
    return None


def download_diag(path):
    """What the download address answers (status, type, file name) - shown when a download test fails."""
    try:
        return driver.execute_async_script(
            "var cb = arguments[arguments.length - 1];"
            "fetch(arguments[0], {credentials: 'same-origin'}).then(r => cb('HTTP ' + r.status + ', type: ' + "
            "(r.headers.get('content-type') || '?') + ', ' + (r.headers.get('content-disposition') || 'no file name header')))"
            ".catch(e => cb('ERROR ' + e));", path)
    except Exception as error:
        return f"ERROR {error}"


def check_download(path, ext, button_name):
    got = wait_download(None, 20)
    if not got:
        raise AssertionError(f"Nothing was downloaded after clicking {button_name}. The address {path} answers: {download_diag(path)}")
    expect(got.lower().endswith(ext), f"A file was downloaded but it is '{got}', not a {ext} file")
    return got


def make_png(path):
    data = base64.b64decode(
        "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==")
    with open(path, "wb") as f:
        f.write(data)


def make_pdf(path, lines):
    """Write a tiny text-based PDF (so the plagiarism checker can read its text)."""
    content = ""
    y = 740
    for line in lines:
        content += f"BT /F1 11 Tf 50 {y} Td ({line}) Tj ET\n"
        y -= 18
    objs = ["<< /Type /Catalog /Pages 2 0 R >>",
            "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R "
            "/Resources << /Font << /F1 5 0 R >> >> >>",
            f"<< /Length {len(content)} >>\nstream\n{content}endstream",
            "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>"]
    out = b"%PDF-1.4\n"
    offsets = []
    for i, obj in enumerate(objs, 1):
        offsets.append(len(out))
        out += f"{i} 0 obj\n{obj}\nendobj\n".encode()
    xref = len(out)
    out += f"xref\n0 {len(objs) + 1}\n0000000000 65535 f \n".encode()
    for off in offsets:
        out += f"{off:010d} 00000 n \n".encode()
    out += f"trailer\n<< /Size {len(objs) + 1} /Root 1 0 R >>\nstartxref\n{xref}\n%%EOF".encode()
    with open(path, "wb") as f:
        f.write(out)


def field_value(key):
    """Current value of a form field (for a drop-down: the text of the selected option)."""
    el = find_field(key)
    if el.tag_name == "select":
        return Select(el).first_selected_option.text.strip()
    return (el.get_attribute("value") or "").strip()


def wait_any(texts, timeout=6):
    end = time.time() + timeout
    while time.time() < end:
        for t in texts:
            if has_text(t):
                return t
        time.sleep(0.3)
    return None


def fetch_text(path):
    """Ask the website for a page/JSON using the browser's logged-in session (used to help debugging)."""
    try:
        return driver.execute_async_script(
            "var cb = arguments[arguments.length - 1];"
            "fetch(arguments[0], {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})"
            ".then(r => r.text()).then(cb).catch(e => cb('ERROR ' + e));", path)
    except Exception as error:
        return f"ERROR {error}"


# ------------------------------------------------------------------ LOGIN / SESSION HELPERS
def fresh_session():
    """Forget any logged-in user and open the login page."""
    driver.get(BASE_URL + "/login")
    driver.delete_all_cookies()
    driver.get(BASE_URL + "/login")

LOGIN_TABS = {
    "student": None,
    "leader": None,
    "lecturer": None,
    "admin": None
}



def type_into(box, value, tries=4):
    for _ in range(tries):
        box.click()
        box.clear()
        box.send_keys(value)
        if box.get_attribute("value") == value:
            return
        # fallback: set it with JavaScript and fire the events
        driver.execute_script(
            "arguments[0].value = arguments[1];"
            "arguments[0].dispatchEvent(new Event('input',{bubbles:true}));"
            "arguments[0].dispatchEvent(new Event('change',{bubbles:true}));", box, value)
        if box.get_attribute("value") == value:
            return
        time.sleep(0.5)
    raise AssertionError("Selenium could not enter the login credentials correctly.")


def log_in(email, password=PASSWORD, tab=None, wait=8):
    fresh_session()
    WebDriverWait(driver, 10).until(
        lambda d: d.execute_script("return document.readyState") == "complete")
    time.sleep(0.5)                       # let any page script finish

    if tab:
        click_text(tab, required=False)

    w = WebDriverWait(driver, 10)
    email_box = w.until(EC.element_to_be_clickable((By.NAME, "email")))
    password_box = w.until(EC.element_to_be_clickable((By.NAME, "password")))

    type_into(email_box, email)
    type_into(password_box, password)

    w.until(EC.element_to_be_clickable((By.CSS_SELECTOR, "button[type='submit']"))).click()

    end = time.time() + wait
    while time.time() < end and current_path() == "/login":
        time.sleep(0.3)


def login_error_text():
    for css in (".form-error", "[role='alert']", ".alert", ".error", ".invalid-feedback"):
        found = visible(driver.find_elements(By.CSS_SELECTOR, css))
        if found and found[0].text.strip():
            return found[0].text.strip()
    return ""


def log_in_as(role):
    for attempt in (1, 2):
        log_in(ACCOUNTS[role], tab=LOGIN_TABS.get(role))
        if current_path() != "/login":
            return
        text = page_text().lower()
        if attempt == 1 and ("too many" in text or "throttle" in text):       # the site is rate-limiting logins
            found = re.search(r"(\d+)\s*seconds?", text)
            time.sleep(min(int(found.group(1)) + 2 if found else 62, 90))
            continue
        break
    raise AssertionError(f"Could not log in as {role} ({ACCOUNTS[role]}). The page says: "
                         f"'{login_error_text() or page_text()[:150]}'")


def is_blocked(target):
    """True if opening `target` did NOT show the page (redirected away or 403)."""
    driver.get(BASE_URL + target)
    text = page_text().lower()
    return (current_path() != target
            or "403" in text or "forbidden" in text
            or "unauthorized" in text or "access denied" in text)


def page_loads(target, title_has=None):
    driver.get(BASE_URL + target)
    expect(current_path() == target, f"Expected {target} but ended up at {current_path()}")
    source = driver.page_source
    for marker in ERROR_MARKERS:
        expect(marker not in source, f"The page shows an error message ('{marker}')")
    expect(driver.title.strip().lower() not in ("not found", "page not found"), "The page says Not Found")
    if title_has:
        expect(title_has.lower() in driver.title.lower(), f"Unexpected page title: '{driver.title}'")
    return f"Page opened normally (title: '{driver.title}')"


def no_error_on_page():
    source = driver.page_source
    for marker in ERROR_MARKERS:
        expect(marker not in source, f"The page shows an error message ('{marker}')")


def register(account_type="Student", student_role=None, email=None, name=None,
             password="Password1", auto_login=False):
    email = email or f"{unique('auto')}@edutrack.test"
    name = name or f"Auto {unique('')}"
    fresh_session()
    driver.get(BASE_URL + "/register")
    time.sleep(0.5)
    # no account-type choice any more: sign-up is for students only
    set_value("email", email)
    set_value("name", name)
    set_value("password", password)
    set_value("password_confirm", password)
    set_value("institution", "Test University")
    set_value("course", "Software Engineering")
    fill_required_blanks()
    submit_form("sign up")
    end = time.time() + 8
    while time.time() < end and current_path() == "/register":
        time.sleep(0.3)
    if auto_login and current_path() == "/login":
        log_in(email, password)
    return email, password, name


def scratch_student():
    """A brand-new student account (created once) so profile/photo tests never damage the seeded users."""
    if not SCRATCH:
        email, password, name = register("Student", "Team Member", auto_login=True)
        expect(current_path() != "/register", f"Could not create the scratch student account (still at {current_path()})")
        SCRATCH.update(email=email, password=password, name=name)
    else:
        log_in(SCRATCH["email"], SCRATCH["password"])
    return SCRATCH


# ============================================================ TESTS: AUTHENTICATION
def t_login_lands(role, must_contain):
    def fn():
        log_in_as(role)
        expect(must_contain in current_path(),
               f"Expected the address to contain '{must_contain}' but ended up at {current_path()}")
        return f"Logged in and landed on {current_path()}"
    return fn


def t_wrong_password():
    log_in(ACCOUNTS["student"], "this-password-is-wrong", tab="Student", wait=2)
    expect(current_path() == "/login", f"Wrong password was accepted (ended up at {current_path()})")
    return "Stayed on the login page"


def t_empty_login():
    fresh_session()
    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    time.sleep(1)
    expect(current_path() == "/login", f"Empty form was accepted (ended up at {current_path()})")
    return "Empty form was not accepted"


def t_logout():
    log_in_as("student")
    candidates = driver.find_elements(
        By.XPATH,
        f"//*[self::a or self::button or self::input[@type='submit']]"
        f"[contains(translate(normalize-space(.), '{UPPER}', '{LOWER}'), 'log out')"
        f" or contains(translate(normalize-space(.), '{UPPER}', '{LOWER}'), 'logout')"
        f" or contains(translate(normalize-space(.), '{UPPER}', '{LOWER}'), 'sign out')]")
    expect(candidates, "No Log Out link or button found on the page")
    shown = [c for c in candidates if c.is_displayed()]
    if not shown:                                   # Log Out may be hidden inside a profile menu: open it first
        click_text("profile", "account", "menu", required=False)
        shown = [c for c in candidates if c.is_displayed()]
    target = shown[0] if shown else candidates[0]
    click_el(target)
    confirm_dialog()                                # in case a "Are you sure?" pop-up appears
    for _ in range(20):                             # wait up to ~6 s for the redirect after logging out
        if current_path() in ("/", "/login") or "login" in current_path():
            break
        time.sleep(0.3)
    after_click = current_path()
    driver.get(BASE_URL + "/student-dashboard")
    expect(current_path() == "/login",
           f"After clicking Log Out, the student dashboard still opened (page after the click: {after_click})")
    return "Session ended: the dashboard now redirects to /login"


def t_guest_redirect():
    fresh_session()
    wrongly_opened = []
    for target in ["/student-dashboard", "/contribution", "/lecturer", "/admin"]:
        driver.get(BASE_URL + target)
        if current_path() != "/login":
            wrongly_opened.append(target)
    expect(not wrongly_opened, "Opened without logging in: " + ", ".join(wrongly_opened))
    return "All protected pages redirected to /login"


# ============================================================ TESTS: SIGN UP
def t_register_page():
    fresh_session()
    driver.get(BASE_URL + "/register")
    expect(current_path() == "/register", f"Ended up at {current_path()}")
    expect(len(driver.find_elements(By.CSS_SELECTOR, "button[type='submit']")) > 0, "No submit button found")
    return "Sign-up page opened with a submit button"


def t_register_empty():
    fresh_session()
    driver.get(BASE_URL + "/register")
    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    time.sleep(1)
    expect(current_path() == "/register", f"Empty sign-up was accepted (ended up at {current_path()})")
    return "Empty sign-up form was not accepted"


def t_register(account_type, student_role, must_contain):
    def fn():
        email, pw, _ = register(account_type, student_role)
        expect(current_path() == "/login", f"Expected redirect to /login but ended up at {current_path()}")
        expect_text("Account created")
        log_in(email, pw)
        expect(must_contain in current_path(),
               f"After login expected '{must_contain}' but ended up at {current_path()}")
        return f"Account {email} created, then logged in and landed on {current_path()}"
    return fn


def t_register_duplicate():
    email, _, _ = register("Student", "Team Member")
    expect(current_path() != "/register", "First sign-up failed, cannot test duplicates")
    register("Student", "Team Member", email=email)
    expect(current_path() == "/register" or has_text("already"),
           "A second account with the same email was accepted")
    return "Duplicate email was refused"


# ============================================================ TESTS: ACCESS / PAGES
def t_blocked(role, target):
    def fn():
        log_in_as(role)
        expect(is_blocked(target), f"A {role} was able to open {target}")
        return f"{role} was blocked from {target}"
    return fn


def t_page(role, target, title_has=None):
    def fn():
        log_in_as(role)
        return page_loads(target, title_has)
    return fn


def t_student_sidebar():
    log_in_as("student")
    problems = []
    links = [("Contribution", "/contribution"), ("CGPA Planner", "/cgpa-planner"),
             ("History", "/history"), ("Settings", "/settings"), ("Dashboard", "dashboard")]
    for label, fragment in links:
        try:
            driver.find_element(By.LINK_TEXT, label).click()
            time.sleep(0.7)
            if fragment not in current_path():
                problems.append(f"'{label}' opened {current_path()}")
        except Exception:
            problems.append(f"'{label}' link not found")
    expect(not problems, "; ".join(problems))
    return "All 5 sidebar links open the correct page"


def t_content(role, link_labels, route_key, words=(), need_rows=False, need_percent=False):
    """Open a page (through its menu link) and check that it shows the expected content."""
    def fn():
        log_in_as(role)
        go(link_labels, route_key)
        time.sleep(0.5)
        no_error_on_page()
        missing = [w for w in words if not has_text(w)]
        expect(not missing, f"The page does not show: {', '.join(missing)}")
        if need_rows:
            expect(len(table_rows()) > 0, "No rows/items are listed on the page")
        if need_percent:
            expect(percents(), "No percentage values are displayed on the page")
        return f"Page shows: {', '.join(words) if words else 'content'}" + \
               (f" ({len(table_rows())} rows)" if need_rows else "")
    return fn


# ============================================================ TESTS: CGPA PLANNER / STUDENT SETTINGS
def cgpa_rows():
    return driver.find_elements(By.CSS_SELECTOR, "#cgpaRows tr")


def t_cgpa_add_row():
    log_in_as("student")
    driver.get(BASE_URL + "/cgpa-planner")
    before = len(cgpa_rows())
    driver.find_element(By.ID, "addSubjectBtn").click()
    after = len(cgpa_rows())
    expect(after == before + 1, f"Rows before: {before}, after clicking Add New Subject: {after}")
    return f"A new row was added ({before} -> {after} rows)"


def t_cgpa_delete_row():
    log_in_as("student")
    driver.get(BASE_URL + "/cgpa-planner")
    before = len(cgpa_rows())
    driver.find_element(By.CSS_SELECTOR, "#cgpaRows .row-btn--delete").click()
    after = len(cgpa_rows())
    expect(after == before - 1, f"Rows before: {before}, after clicking delete: {after}")
    return f"A row was deleted ({before} -> {after} rows)"


def t_cgpa_goal_gauge():
    log_in_as("student")
    driver.get(BASE_URL + "/cgpa-planner")
    driver.find_element(By.ID, "targetInput").send_keys("3.5")
    driver.find_element(By.ID, "updateTargetBtn").click()
    time.sleep(0.5)
    shown = driver.find_element(By.ID, "gaugeGoalLabel").text.strip()
    expect(shown == "3.50", f"The gauge goal label showed '{shown}' instead of '3.50'")
    return "Gauge goal label updated to 3.50"


def t_cgpa_goal_saved():
    log_in_as("student")
    driver.get(BASE_URL + "/cgpa-planner")
    box = driver.find_element(By.ID, "targetInput")
    box.clear()
    box.send_keys("3.75")
    driver.find_element(By.ID, "updateTargetBtn").click()
    time.sleep(0.8)
    if not has_text("CGPA goal saved"):
        click_text("save", required=False)          # in case saving is a separate button
    expect_text("CGPA goal saved", what="The message 'CGPA goal saved.' was not shown")
    go(["History"], "history")
    expect(has_text("3.75") or has_text("goal"), "No history entry about the CGPA goal was found on the History page")
    return "Goal 3.75 saved, message shown and a history entry exists"


def t_profile_update():
    scratch_student()
    go(["Settings"], "settings")
    new_name, new_email = f"Updated {unique('')}", f"{unique('upd')}@edutrack.test"
    values = {"settingsEmail": new_email, "settingsName": new_name,
              "settingsStudy": "Updated Institute", "settingsCourse": "Information Systems"}
    for element_id, value in values.items():
        box = driver.find_element(By.ID, element_id)
        box.clear()
        box.send_keys(value)
    saved = click_text("save", "update", required=False)
    expect(saved, "There is no Save/Update button on the Settings page (the Profile boxes are not inside a form). "
                  "Is saving handled by JavaScript somewhere else?")
    time.sleep(1)
    SCRATCH["email"] = new_email
    go(["Settings"], "settings")
    shown = {i: driver.find_element(By.ID, i).get_attribute("value") for i in values}
    expect(shown == values, f"After saving and reloading, the profile shows {shown} instead of {values}")
    return "Profile was updated and the new values are displayed"


def t_password_change():
    email, old_pw, _ = register("Student", auto_login=True)
    expect(current_path() != "/register", "Could not create a student to test the password change")
    go(["Settings"], "settings")
    new_pw = "NewPass123"
    if find_field("current_password", required=False):
        set_value("current_password", old_pw)
    pw_fields = [e for e in driver.find_elements(By.CSS_SELECTOR, "input[type='password']") if e.is_displayed()]
    expect(len(pw_fields) >= 1, "The Settings page has no change-password form (only a 'Change Password' label), so there is nothing to test yet")
    new_fields = [e for e in pw_fields if "current" not in (e.get_attribute("name") or "")
                  and "old" not in (e.get_attribute("name") or "")]
    for box in new_fields:
        box.clear()
        box.send_keys(new_pw)
    LAST["el"] = new_fields[0]
    submit_form("update password", "change password", "save")
    time.sleep(0.5)
    log_in(email, new_pw)
    expect(current_path() != "/login", "The new password NewPass123 did not work on the next login")
    return "Password changed and the new password logs in"


def t_notification_prefs():
    scratch_student()
    go(["Settings"], "settings")
    css = ".toggle-switch input[type='checkbox']"
    expect(driver.find_elements(By.CSS_SELECTOR, css), "No notification toggles found on the Settings page")

    def state():
        return [b.is_selected() for b in driver.find_elements(By.CSS_SELECTOR, css)]

    before = state()
    for b in driver.find_elements(By.CSS_SELECTOR, css):
        driver.execute_script("arguments[0].click();", b)
    click_text("save", "update", required=False)      # there may be no Save button if toggles save by themselves
    time.sleep(1.5)
    go(["Settings"], "settings")
    after = state()
    expect(after == [not x for x in before],
           f"After reloading, the toggles did not keep the new values (before {before}, after {after}). "
           "The toggles are not inside a form and no Save button was found.")
    return "Notification preferences were saved and kept after reloading"


def t_photo_upload():
    scratch_student()
    go(["Settings"], "settings")
    png = os.path.join(FIX_DIR, "photo.png")
    make_png(png)
    # the real file box is inside a hidden form, so show it first, then choose the file
    driver.execute_script("var f = document.getElementById('profilePhotoForm'); f.hidden = false; f.style.display = 'block';")
    driver.find_element(By.ID, "profilePhotoInput").send_keys(png)
    end = time.time() + 6
    while time.time() < end and not driver.find_element(By.ID, "photoCropModal").is_displayed():
        time.sleep(0.3)
    expect(driver.find_element(By.ID, "photoCropModal").is_displayed(), "The 'Adjust profile photo' window did not open")
    driver.find_element(By.ID, "savePhotoCrop").click()           # "Use Photo"
    time.sleep(2)
    go(["Settings"], "settings")
    expect(driver.find_elements(By.ID, "profilePicturePreview"), "No uploaded profile photo is displayed after saving")
    return "Photo uploaded and displayed"


# ============================================================ TESTS: TASKS
def open_tasks():
    if LAST.get("role") == "leader":
        open_path(f"/workgroups/{workgroup_id()}/tasks")
    else:
        go(["Tasks", "My Tasks"], "tasks")
    time.sleep(0.4)


def fill_task(title=None, status=None, assignee_index=None, due=None, hours=None, completion=None):
    if title is not None:
        set_value("title", title)
    if status is not None:
        choose("status", text=status)
    if assignee_index is not None:
        choose("assignee", index=assignee_index)
    if due is not None:
        set_value("due_date", due)
    if hours is not None:
        set_value("hours", hours)
    if completion is not None:
        set_value("completion", completion)


def leader_create_task(title=None, status="Pending", assignee_index=0, hours=None, completion=None):
    title = title or unique("Auto Task ")
    open_path(f"/workgroups/{workgroup_id()}/tasks/create")
    set_value("title", title)
    if find_field("status", required=False):
        choose("status", text=status)
    choose("assignee", index=assignee_index)
    set_value("due_date", future_date())
    submit_form("create task", "create", "save")
    if hours is not None:
        edit_task(title, hours=hours)
    return title


def open_task(title=None):
    open_tasks()
    if title:
        link = visible(driver.find_elements(By.XPATH, f"//a[{ci(title)}]"))
        expect(link, f"Task '{title}' not found in the list")
    else:
        link = visible(driver.find_elements(By.CSS_SELECTOR, "table tbody tr a, main li a, .card a"))
        link = [a for a in link if "task" in (a.get_attribute("href") or "").lower()] or link
        expect(link, "No task is listed to open")
    click_el(link[0])


def edit_task(old_title, **kwargs):
    kwargs.pop("completion", None)
    open_task(old_title)
    open_edit_page()
    fill_task(**kwargs)
    submit_form("update", "save")


def t_task_create():
    log_in_as("leader")
    title = leader_create_task()
    expect_text("Task created successfully.")
    open_tasks()
    expect(has_text(title), f"The new task '{title}' is not in the task list")
    return f"Task '{title}' created and listed"


def t_task_member_update():
    log_in_as("member2")
    open_task()
    open_edit_page()
    choose("status", text="In Progress")
    set_value("hours", 3)
    submit_form("update", "save")
    expect_text("Task updated successfully.")
    return "Member set In Progress with 3 h; success message shown"


def t_task_leader_edit():
    log_in_as("leader")
    title = leader_create_task()
    new_title = title + " EDITED"
    new_due = future_date(30)
    edit_task(title, title=new_title, due=new_due)
    expect_text("updated")
    open_tasks()
    expect(has_text(new_title), "The edited task title is not shown in the list")
    return "Task title and due date were edited"


def t_task_delete():
    log_in_as("leader")
    title = leader_create_task()
    open_tasks()
    click_delete_for(title)
    expect_text("Task deleted successfully.")
    expect(not has_text(title), "The deleted task is still in the list")
    return "Task deleted; success message shown"


def t_task_contribution_recalc():
    log_in_as("leader")
    a = leader_create_task(assignee_index=0, hours=2)
    b = leader_create_task(assignee_index=1, hours=6)
    go(["Contribution"], "contribution")
    before = " ".join(percents())
    edit_task(a, hours=4)
    go(["Contribution"], "contribution")
    expect_text("40%", what=f"Contribution did not become 40% (percentages shown: {' '.join(percents())}; before: {before})")
    expect(has_text("60%"), "Contribution did not show 60%")
    return "Contribution became 40% / 60% after the update (needs a workgroup with only these 2 tasks)"


# ============================================================ TESTS: WORKGROUP (LEADER)
def open_workgroup():
    try:
        go(["Workgroup", "My Workgroup", "Team", "Workgroups", "My Team"], "workgroup")
    except Exception:
        open_path(f"/workgroups/{workgroup_id()}")
    time.sleep(0.4)


def t_wg_rename():
    log_in_as("leader")
    open_workgroup()
    box = find_field("workgroup_name")
    original = box.get_attribute("value")
    try:
        set_value("workgroup_name", "Team Beta")
        submit_form("save", "update", "rename")
        open_workgroup()
        expect_text("Team Beta", what="The new workgroup name 'Team Beta' is not displayed")
    finally:
        try:
            open_workgroup()
            set_value("workgroup_name", original)
            submit_form("save", "update", "rename")
        except Exception:
            pass
    return "Workgroup renamed to 'Team Beta' (name restored afterwards)"


def open_progress_form():
    open_workgroup()
    if find_field("progress_value", required=False) is None:
        if not click_text("record progress", "progress", required=False):
            raise AssertionError("Progress form or button not found on workgroup page.")

def record_progress(value):
    set_value("progress_date", date.today().isoformat())
    set_value("progress_value", value)
    submit_form("record", "save progress", "save", "add")


def t_wg_record_progress():
    log_in_as("leader")
    open_progress_form()
    record_progress(55)
    time.sleep(0.5)
    expect(count_date() >= 1 and has_text("55"), "The saved progress (55%) for today's date is not shown")
    return "Progress 55% saved for today"


def t_wg_progress_update_same_date():
    log_in_as("leader")
    open_progress_form()
    record_progress(55)
    before = count_date()
    open_progress_form()
    record_progress(65)
    time.sleep(0.5)
    after = count_date()
    expect(after == before, f"A duplicate entry was created (date appears {before} times before, {after} after)")
    expect(has_text("65"), "The updated value 65 is not shown")
    return "Existing date entry was updated; no duplicate row"


def t_wg_details():
    log_in_as("leader")
    open_workgroup()
    no_error_on_page()
    missing = [w for w in ("subject", "lecturer", "member", "task") if not has_text(w)]
    expect(not missing, f"The workgroup page does not show: {', '.join(missing)}")
    return "Workgroup page shows name, subject, lecturer, members and tasks"


def t_wg_progress_view():
    log_in_as("leader")
    open_workgroup()
    expect(has_text("progress"), "No progress section found")
    expect(percents(), "No completion percentage is displayed")
    return "Progress section shows percentages (average completion / trend)"


def t_wg_task_list():
    log_in_as("leader")
    open_tasks()
    expect(len(table_rows()) > 0, "No tasks are listed")
    return f"{len(table_rows())} tasks listed (check the order visually in the screenshot: newest first)"


def t_wg_task_details():
    log_in_as("leader")
    title = leader_create_task()
    open_task(title)
    shown = field_value("title")
    missing = [k for k in ("status", "due_date", "hours") if find_field(k, required=False) is None]
    expect(shown == title and not missing,
           f"Task details are incomplete (title shown: '{shown}'; missing fields: {', '.join(missing) or 'none'})")
    return "Task details (title, status, due date, hours) displayed"


def t_wg_create_form():
    log_in_as("leader")
    open_tasks()
    click_text("create task", "new task", "add task")
    expect(find_field("title", required=False), "The create-task form did not open (no title box)")
    return "Create task form opened"


def t_wg_assign_member():
    log_in_as("leader")
    title = unique("Assign Task ")
    open_tasks()
    click_text("create task", "new task", "add task")
    set_value("title", title)
    member_name = choose("assignee", index=0)
    fill_task(status="Pending", due=future_date(), hours=1, completion=0)
    submit_form("create", "save")
    open_tasks()
    row = row_for(title)
    expect(member_name.split("(")[0].strip().lower() in row.text.lower(),
           f"The task row does not show the selected member '{member_name}'")
    return f"Task assigned to '{member_name}' and shown under that member"


def t_wg_due_date():
    log_in_as("leader")
    title = leader_create_task()
    due = future_date(45)
    edit_task(title, due=due)
    open_task(title)
    shown = field_value("due_date") if find_field("due_date", required=False) else ""
    d = date.today() + timedelta(days=45)
    expect(shown.startswith(due) or any(v in page_text() for v in date_variants(d)),
           f"The due date {due} is not displayed on the task (the box shows '{shown}')")
    return f"Due date {due} saved and displayed"


def t_wg_complete_task():
    log_in_as("leader")
    title = leader_create_task()
    edit_task(title, status="In Progress")
    open_task(title)
    expect(field_value("status").lower().replace(" ", "_") == "in_progress",
           f"Status is '{field_value('status')}' instead of In Progress")
    return "Task moved to In Progress (Completed needs proof approval)"


def t_wg_actual_hours():
    log_in_as("leader")
    title = leader_create_task()
    edit_task(title, hours=5)
    open_task(title)
    hours = field_value("hours")
    expect(hours and float(hours) == 5.0, f"The actual hours box shows '{hours}' instead of 5")
    go(["Contribution"], "contribution")
    expect(percents(), "Member contributions are not displayed after the update")
    return "Hours saved (5) and contributions displayed"


def t_wg_contribution():
    log_in_as("leader")
    go(["Contribution"], "contribution")
    no_error_on_page()
    expect(percents(), "No contribution percentages are displayed")
    return f"Contribution percentages displayed: {', '.join(percents()[:6])}"


# ============================================================ TESTS: LECTURER
def t_lec_record_cgpa():
    log_in_as("lecturer")
    open_path(ROUTES["lec_dashboard"])
    click_text("record cgpa", "add cgpa", "cgpa", required=False)
    choose("student", index=0)
    set_value("cgpa", "3.25")
    if find_field("cgpa_date", required=False):
        set_value("cgpa_date", date.today().isoformat())
    submit_form("save", "record", "submit")
    time.sleep(0.5)
    expect(has_text("3.25") or has_text("saved") or has_text("recorded"), "No sign that the CGPA record was saved")
    return "CGPA 3.25 recorded for a student in the lecturer's workgroup"


def t_lec_generate_report():
    log_in_as("lecturer")
    clear_downloads()
    open_path(ROUTES["reports_create"])
    if find_field("workgroup", required=False):
        choose("workgroup", index=0)
    click_text("generate")
    time.sleep(1)
    got = wait_download(timeout=15)
    ok = got or has_text("generated") or has_text("report created") or visible(
        driver.find_elements(By.XPATH, f"//a[{ci('download')}]"))
    expect(ok, "The report was not generated / no download is available")
    return f"Progress report generated ({got or 'download link shown'})"


def t_lec_plagiarism_pdf():
    log_in_as("lecturer")
    pdf = os.path.join(FIX_DIR, "sample_report.pdf")
    make_pdf(pdf, ["EduTrack sample report for the plagiarism check.",
                   "Software engineering is the systematic application of engineering to software.",
                   "Version control allows teams to track changes and collaborate on source code.",
                   "This paragraph is written only to give the checker some text to compare."])
    open_path(ROUTES["plagiarism"])
    if find_field("workgroup", required=False):
        choose("workgroup", index=0)
    upload(pdf)
    click_text("check", "run", "analy", "upload", "submit")
    expect_text("similarity", timeout=45, what="No similarity score appeared after uploading the PDF")
    expect(percents(), "No similarity percentage is displayed")
    return f"Plagiarism check finished: {', '.join(percents()[:3])}"


def t_lec_plagiarism_existing():
    log_in_as("lecturer")
    open_path(ROUTES["plagiarism"])
    if find_field("workgroup", required=False):
        choose("workgroup", index=0)
    el = find_field("existing_report", required=False)
    expect(el is not None, "No 'existing report' choice found on the plagiarism page (add its name to FIELDS)")
    if el.tag_name == "select":
        choose("existing_report", index=0)
    else:
        driver.execute_script("arguments[0].click();", el)
    click_text("check", "run", "analy", "submit")
    expect_text("similarity", timeout=45, what="No similarity score appeared for the existing report")
    return f"Plagiarism check on existing report finished: {', '.join(percents()[:3])}"


def drill_to_group():
    """Lecturer dashboard: click subject > class > group until the Group Monitoring page opens."""
    open_path(ROUTES["lec_dashboard"])
    expect(not has_text("Choose subject!"), "The lecturer dashboard shows 'Choose subject!' (no subjects/data to show)")
    for _ in range(4):
        if has_text("group monitoring"):
            return
        for css in ("a.row-link", "a.class-link", "a.tile", "a.subject-card__link"):
            found = visible(driver.find_elements(By.CSS_SELECTOR, css))
            if found:
                click_el(found[0])
                break
        else:
            break
    expect(has_text("group monitoring"), "Could not reach the Group Monitoring page by clicking subject > class > group")


def t_lec_monitoring():
    log_in_as("lecturer")
    drill_to_group()
    no_error_on_page()
    missing = [w for w in ("overall progress", "contribution status", "plagiarism risk", "alerts") if not has_text(w)]
    expect(not missing, f"The group monitoring page does not show: {', '.join(missing)}")
    return "Group monitoring shows progress, contribution status, plagiarism risk and alerts"


def t_lec_subject_trend():
    log_in_as("lecturer")
    open_path(ROUTES["lec_dashboard"])
    links = driver.find_elements(By.CSS_SELECTOR, "a.subject-card__link, a.tile, a.class-link")
    ids = [parse_qs(urlparse(a.get_attribute("href") or "").query).get("subject", [None])[0] for a in links]
    ids = [i for i in ids if i]
    expect(ids, "No subject found on the lecturer dashboard to open a trend for")
    page_loads(f"/lecturer/subjects/{ids[0]}/trend")
    expect(has_text("trend") or driver.find_elements(By.CSS_SELECTOR, "canvas, svg"),
           "No progress trend (text or chart) is displayed")
    return "Subject progress trend displayed"


# ============================================================ TESTS: ADMIN
def roster_names():
    """Names in the Members column of Manage Workgroups: normal members first, leaders last."""
    members, leaders = [], []
    for item in driver.find_elements(By.CSS_SELECTOR, ".admin-member-roster__item"):
        small = " ".join(x.text for x in item.find_elements(By.CSS_SELECTOR, "small"))
        label = item.find_elements(By.CSS_SELECTOR, "span")
        if not label or not label[0].text.strip():
            continue
        name = label[0].text.strip()
        target = leaders if "leader" in small.lower() else members
        if name not in members and name not in leaders:
            target.append(name)
    return members + leaders


def roster_items(row):
    return row.find_elements(By.CSS_SELECTOR, ".admin-member-roster__item")


def member_pool(need):
    """Real student names to type into the Members box."""
    admin_workgroups()
    pool = []
    for name in list(STUDENT_NAMES) + roster_names():
        if name and name not in pool:
            pool.append(name)
    expect(len(pool) >= need,
           f"Need {need} real student names but only found {len(pool)}. Put real names in STUDENT_NAMES at the top of the script.")
    return pool


def admin_subjects():
    open_path(ROUTES["adm_subjects"])


def admin_workgroups():
    open_path(ROUTES["adm_workgroups"])


def create_subject(code=None, name=None, assign_lecturer=True):
    code = code or unique("TS")
    name = name or f"Auto Subject {code}"
    admin_subjects()
    click_text("add subject")                      # opens the 'Add subject' form
    set_value("code", code)
    set_value("subject_name", name)
    if assign_lecturer:
        choose("lecturer", index=0)
    set_value("credits", 3)
    set_value("semester", "2026 Semester 1")
    submit_form("save subject")
    return code, name


def create_workgroup(name=None, member_names=None):
    name = name or unique("Auto WG ")
    admin_workgroups()
    click_text("create workgroup")                 # opens the 'Create workgroup' form
    set_value("name", name)
    choose("subject", index=0)
    if find_field("lecturer", required=False):
        choose("lecturer", index=0)
    choose("leader", index=0)
    if member_names:
        set_value("members", "\n".join(member_names))
    submit_form("save workgroup")
    return name


def t_adm_create_subject():
    log_in_as("admin")
    code, _ = create_subject()
    expect_text("Subject created.")
    admin_subjects()
    expect(has_text(code), f"New subject {code} is not in the list")
    return f"Subject {code} created"


def t_adm_update_subject():
    log_in_as("admin")
    code, _ = create_subject()
    admin_subjects()
    click_in_row(code, "edit")
    new_name = f"Renamed {code}"
    set_value("subject_name", new_name)
    set_value("credits", 4)
    submit_form("save changes")
    admin_subjects()
    row = row_for(code).text
    expect(new_name in row and " 4" in row, f"The subject row does not show the new name / credits: {row}")
    return "Subject name and credits updated"


def t_adm_delete_subject():
    log_in_as("admin")
    code, _ = create_subject()
    admin_subjects()
    click_in_row(code, "delete", "remove")
    time.sleep(0.5)
    admin_subjects()
    expect(not has_text(code), "The empty subject is still in the list")
    return "Subject without workgroups deleted"


def t_adm_subject_list():
    log_in_as("admin")
    admin_subjects()
    no_error_on_page()
    expect(not has_text("No subjects found"), "No subjects are listed")
    expect(len(table_rows()) > 0, "No subjects are listed")
    missing = [w for w in ("lecturer", "workgroups") if not has_text(w)]
    expect(not missing, f"The subject list does not show: {', '.join(missing)}")
    codes = [e.text.strip() for e in driver.find_elements(By.CSS_SELECTOR, "table.admin-table tbody td strong")]
    expect(codes == sorted(codes) or codes == sorted(codes, key=str.lower), f"Subjects are not listed by code: {codes}")
    return f"{len(codes)} subjects listed by code with lecturer and workgroup count"


def t_adm_assign_lecturer():
    log_in_as("admin")
    code, _ = create_subject(assign_lecturer=False)
    admin_subjects()
    click_in_row(code, "edit")
    picked = choose("lecturer", index=0)
    submit_form("save changes")
    admin_subjects()
    expect(picked.lower() in row_for(code).text.lower(), f"The lecturer '{picked}' is not shown on the subject row")
    return f"Lecturer '{picked}' saved for the subject"


def t_adm_create_workgroup():
    log_in_as("admin")
    pool = member_pool(2)
    name = create_workgroup(member_names=pool[:2])
    admin_workgroups()
    row = row_for(name).text
    missing = [n for n in pool[:2] if n not in row]
    expect(not missing, f"These members are not shown on the new workgroup: {', '.join(missing)}")
    return f"Workgroup '{name}' created with members {', '.join(pool[:2])}"


def t_adm_update_workgroup():
    log_in_as("admin")
    pool = member_pool(2)
    name = create_workgroup(member_names=[pool[0]])
    admin_workgroups()
    click_in_row(name, "edit")
    new_name = name + " X"
    current = find_field("members").get_attribute("value").strip()
    set_value("name", new_name)
    set_value("members", (current + "\n" + pool[1]).strip())
    submit_form("save changes")
    admin_workgroups()
    row = row_for(new_name).text
    expect(pool[1] in row, f"The new member '{pool[1]}' is not shown after saving")
    return "Workgroup name and members updated"


def t_adm_add_member():
    log_in_as("admin")
    pool = member_pool(2)
    name = create_workgroup(member_names=[pool[0]])
    admin_workgroups()
    click_in_row(name, "edit")
    current = find_field("members").get_attribute("value").strip()
    set_value("members", (current + "\n" + pool[1]).strip())
    submit_form("save changes")
    admin_workgroups()
    expect(pool[1] in row_for(name).text, f"Member '{pool[1]}' was not added to the workgroup")
    return f"Member '{pool[1]}' added through the Edit form"


def t_adm_remove_member():
    log_in_as("admin")
    pool = member_pool(2)
    name = create_workgroup(member_names=pool[:2])
    admin_workgroups()
    row = row_for(name)
    removable = [i for i in roster_items(row) if i.find_elements(By.CSS_SELECTOR, "button.admin-member-remove")]
    expect(removable, "No member with a Remove button found in the new workgroup")
    victim = removable[0].find_element(By.CSS_SELECTOR, "span").text.strip()
    click_text("remove", scope=removable[0])
    time.sleep(0.8)
    admin_workgroups()
    names_left = [i.find_element(By.CSS_SELECTOR, "span").text.strip() for i in roster_items(row_for(name))]
    expect(victim not in names_left, f"'{victim}' is still in the workgroup after clicking Remove")
    return f"Member '{victim}' removed"


def t_adm_workgroup_list():
    log_in_as("admin")
    admin_workgroups()
    no_error_on_page()
    expect(not has_text("No workgroups found"), "No workgroups are listed")
    missing = [w for w in ("subject", "leader", "members") if not has_text(w)]
    expect(not missing, f"The workgroup list does not show: {', '.join(missing)}")
    expect(driver.find_elements(By.CSS_SELECTOR, ".admin-cell-subtitle"), "No lecturer line is shown under the group names")
    return f"{len(table_rows())} workgroups listed with subject, leader, lecturer and members"


def t_adm_wg_member_names():
    log_in_as("admin")
    pool = member_pool(2)
    name = create_workgroup(member_names=pool[:2])
    admin_workgroups()
    row = row_for(name)
    shown = [i.find_element(By.CSS_SELECTOR, "span").text.strip() for i in roster_items(row)]
    missing = [n for n in pool[:2] if n not in shown]
    expect(not missing, f"These students were not added to the workgroup: {', '.join(missing)} (members shown: {shown})")
    expect(any("leader" in i.text.lower() for i in roster_items(row)), f"No leader is shown in the workgroup (members shown: {shown})")
    return "Students matched by name and added together with the leader"


def t_adm_wg_leader_only():
    log_in_as("admin")
    name = create_workgroup()
    admin_workgroups()
    items = roster_items(row_for(name))
    expect(len(items) == 1 and "leader" in items[0].text.lower(),
           f"Expected only the leader as member but found: {[i.text for i in items]}")
    return f"Workgroup '{name}' created with the leader as the only member"


def t_adm_delete_workgroup():
    log_in_as("admin")
    name = create_workgroup()
    admin_workgroups()
    click_in_row(name, "delete")
    expect_text("Workgroup deleted.")
    expect(not has_text(name), "The workgroup is still in the list")
    return "Workgroup deleted; message shown"


def t_adm_backup():
    log_in_as("admin")
    clear_downloads()
    open_path(ROUTES["adm_system"])
    if not click_text("backup records", "backup", required=False):
        open_path("/admin/system-data/backup")
    return f"Backup downloaded: {check_download('/admin/system-data/backup', '.json', 'Backup Records')}"


def t_adm_archive():
    log_in_as("admin")
    clear_downloads()
    open_path(ROUTES["adm_system"])
    if not click_text("archive reports", "archive", required=False):
        open_path("/admin/system-data/archive-reports")
    return f"ZIP downloaded: {check_download('/admin/system-data/archive-reports', '.zip', 'Archive Reports')}"


def changed_text(before, after, limit=200):
    return " | ".join(line for line in after.splitlines() if line not in before.splitlines())[:limit]


def t_adm_sessions():
    log_in_as("admin")
    open_path(ROUTES["adm_system"])
    before = page_text()
    del ALERTS[:]
    click_text("view sessions")
    collect_alerts(3)
    markers = ["127.0.0.1", "::1", "ip address", "ip_address", "last activity", "last_activity"]
    end = time.time() + 6
    while time.time() < end and not any(m in page_text().lower() for m in markers):
        time.sleep(0.3)
    shown = page_text().lower() + " ".join(ALERTS).lower()
    expect(any(m in shown for m in markers),
           f"After clicking View Sessions no sessions list appeared. Pop-ups: {ALERTS}. "
           f"What changed on the page: '{changed_text(before, page_text())}'. "
           f"The sessions address returns: {fetch_text('/admin/system-data/sessions')[:120]}")
    return "Sessions listed with user, IP address and last activity"


def t_adm_logs():
    log_in_as("admin")
    open_path(ROUTES["adm_system"])
    before = page_text()
    del ALERTS[:]
    click_text("view logs")
    collect_alerts(3)
    end = time.time() + 6
    while time.time() < end and page_text() == before:
        time.sleep(0.3)
    expect(page_text() != before or any(a.strip() for a in ALERTS),
           f"After clicking View Logs nothing appeared (no page change, pop-ups: {ALERTS}). "
           f"The logs address returns: {fetch_text('/admin/system-data/logs')[:120]}")
    return "Latest log lines displayed"


def t_adm_clear_logs():
    log_in_as("admin")
    open_path(ROUTES["adm_system"])
    before = page_text()
    del ALERTS[:]
    click_text("clear logs")
    confirm_dialog()
    collect_alerts(4)
    text = (page_text() + " " + " ".join(ALERTS)).lower()
    found = [w for w in ("cleared", "success", "done", "deleted") if w in text]
    expect(found or page_text() != before,
           f"No confirmation after clicking Clear Logs (pop-ups: {ALERTS}; page changes: '{changed_text(before, page_text())}')")
    return "Logs cleared; confirmation shown"


# ================================================================== TEST LIST
# (Test ID, Area, Test case, Expected result, function)
TESTS = [
    # ---- Authentication
    ("AUTH-01", "Authentication", "Student logs in with valid details", "Student is taken to the student dashboard", t_login_lands("student", "dashboard")),
    ("AUTH-02", "Authentication", "Team leader logs in with valid details", "Team leader is taken to the student dashboard", t_login_lands("leader", "dashboard")),
    ("AUTH-03", "Authentication", "Lecturer logs in with valid details", "Lecturer is taken to the lecturer dashboard", t_login_lands("lecturer", "/lecturer")),
    ("AUTH-04", "Authentication", "Admin logs in with valid details", "Admin is taken to the admin dashboard", t_login_lands("admin", "/admin")),
    ("AUTH-05", "Authentication", "Login with a wrong password", "Login is refused and the user stays on the login page", t_wrong_password),
    ("AUTH-06", "Authentication", "Login with an empty form", "Form is not accepted", t_empty_login),
    ("AUTH-07", "Authentication", "User clicks Log Out", "Session ends and protected pages need a login again", t_logout),
    ("AUTH-08", "Authentication", "Visitor (not logged in) opens protected pages", "Visitor is sent to the login page", t_guest_redirect),
    # ---- Sign up
    ("REG-01", "Sign up", "Open the sign-up page", "Sign-up page opens", t_register_page),
    ("REG-02", "Sign up", "Submit the sign-up form empty", "Form is not accepted", t_register_empty),
    ("REG-03", "Sign up", "Register a new student", "Account created, redirected to to login, then the student can log in", t_register("Student", None, "dashboard")),
    ("REG-05", "Sign up", "Register with an email that is already used", "Sign-up is refused", t_register_duplicate),
    # ---- Access control
    ("ACC-01", "Access control", "Student tries to open the lecturer dashboard", "Access is blocked", t_blocked("student", "/lecturer")),
    ("ACC-02", "Access control", "Student tries to open the admin dashboard", "Access is blocked", t_blocked("student", "/admin")),
    ("ACC-03", "Access control", "Lecturer tries to open the student dashboard", "Access is blocked", t_blocked("lecturer", "/student-dashboard")),
    ("ACC-04", "Access control", "Lecturer tries to open the admin dashboard", "Access is blocked", t_blocked("lecturer", "/admin")),
    ("ACC-05", "Access control", "Team leader tries to open the admin dashboard", "Access is blocked", t_blocked("leader", "/admin")),
    ("ACC-06", "Access control", "Admin tries to open the lecturer dashboard", "Access is blocked", t_blocked("admin", "/lecturer")),
    # ---- Student pages
    ("STU-01", "Student pages", "Open the student dashboard", "Page opens without errors", t_page("student", "/student-dashboard", "EduTrack")),
    ("STU-02", "Student pages", "Open Project Contribution", "Page opens without errors", t_page("student", "/contribution", "EduTrack")),
    ("STU-03", "Student pages", "Open CGPA Planner", "Page opens without errors", t_page("student", "/cgpa-planner", "EduTrack")),
    ("STU-04", "Student pages", "Open History", "Page opens without errors", t_page("student", "/history", "EduTrack")),
    ("STU-05", "Student pages", "Open Settings", "Page opens without errors", t_page("student", "/settings", "EduTrack")),
    ("STU-06", "Student pages", "Use the sidebar links", "Each link opens the correct page", t_student_sidebar),
    ("STU-07", "Student", "View the student dashboard content", "Assigned tasks, workgroup, progress and participation are displayed", t_content("student", ["Dashboard"], "dashboard", ("task", "progress", "participation"))),
    ("STU-08", "Student", "View my tasks", "Only the student's assigned tasks are listed (newest first)", t_content("student", ["Tasks", "My Tasks"], "tasks", need_rows=True)),
    ("STU-09", "Student", "Open task details", "Task details are displayed", lambda: (log_in_as("student"), open_task(), no_error_on_page(), "Task details opened")[-1]),
    ("STU-10", "Student", "View contribution", "Contribution percentage per member is displayed", t_content("student", ["Contribution"], "contribution", need_percent=True)),
    ("STU-11", "Student", "View notification history", "Latest notifications are listed (newest first)", t_content("student", ["History"], "history", need_rows=True)),
    ("STU-12", "Student", "Update profile (name, email, institution, course)", "Profile updated and new values displayed", t_profile_update),
    ("STU-13", "Student", "Change password to NewPass123", "Password changed, user can log in with it", t_password_change),
    ("STU-14", "Student", "Update notification preferences", "Preferences saved and kept after reload", t_notification_prefs),
    ("STU-15", "Student", "Upload a profile photo (under 5 MB)", "Photo saved and shown on the profile", t_photo_upload),
    # ---- CGPA planner
    ("CGPA-01", "CGPA Planner", "Click Add New Subject", "A new subject row is added", t_cgpa_add_row),
    ("CGPA-02", "CGPA Planner", "Click the delete button on a row", "That row is removed", t_cgpa_delete_row),
    ("CGPA-03", "CGPA Planner", "Enter a CGPA goal of 3.5 and click Update", "The gauge shows the goal 3.50", t_cgpa_goal_gauge),
    ("CGPA-04", "CGPA Planner", "Set CGPA goal 3.75 and save", "'CGPA goal saved.' shown and a history entry is added", t_cgpa_goal_saved),
    # ---- Tasks
    ("TASK-01", "Task management", "Team leader creates a task", "Task saved, 'Task created successfully.' shown", t_task_create),
    ("TASK-02", "Task management", "Team member updates own task and can act on it", "'Task updated successfully.' shown", t_task_member_update),
    ("TASK-03", "Task management", "Team leader edits a workgroup task (title, due date)", "Task updated successfully", t_task_leader_edit),
    ("TASK-04", "Task management", "Team leader deletes a task", "'Task deleted successfully.' shown, task removed", t_task_delete),
    ("TASK-05", "Task management", "Contribution recalculated after an hours update (2 h/6 h -> 4 h/6 h)", "Contribution becomes 40% and 60%", t_task_contribution_recalc),
    # ---- Workgroup (leader)
    ("WG-01", "Workgroup (leader)", "Team leader renames the workgroup to Team Beta", "Workgroup name updated", t_wg_rename),
    ("WG-02", "Workgroup (leader)", "Team leader records progress 55% for today", "Progress saved for that date", t_wg_record_progress),
    ("WG-03", "Workgroup (leader)", "Open workgroup details", "Name, subject, lecturer, members and tasks are displayed", t_wg_details),
    ("WG-04", "Workgroup (leader)", "View workgroup progress", "Average completion and progress trend are displayed", t_wg_progress_view),
    ("WG-05", "Workgroup (leader)", "Update progress for an existing date", "Existing entry updated, no duplicate", t_wg_progress_update_same_date),
    ("WG-06", "Workgroup (leader)", "View workgroup task list", "All workgroup tasks are listed (newest first)", t_wg_task_list),
    ("WG-07", "Workgroup (leader)", "Open task details", "Title, status, due date and hours are displayed", t_wg_task_details),
    ("WG-08", "Workgroup (leader)", "Open the create task form", "Create task form is displayed", t_wg_create_form),
    ("WG-09", "Workgroup (leader)", "Assign a task to a team member", "Task saved and shown under that member", t_wg_assign_member),
    ("WG-10", "Workgroup (leader)", "Set a future task due date", "Due date saved and displayed", t_wg_due_date),
    ("WG-11", "Workgroup (leader)", "Mark a task as Completed (100%)", "Task shows Completed 100% and workgroup progress updates", t_wg_complete_task),
    ("WG-12", "Workgroup (leader)", "Update task actual hours to 5", "Hours saved and contributions recalculated", t_wg_actual_hours),
    ("WG-13", "Workgroup (leader)", "View member contributions", "Each member's contribution percentage is displayed", t_wg_contribution),
    ("WG-14", "Workgroup (leader)", "View leader dashboard", "Tasks, workgroup, progress and participation are displayed", t_content("leader", ["Dashboard"], "dashboard", ("task", "progress", "participation"))),
    ("WG-15", "Workgroup (leader)", "View notification history", "Latest notifications are listed (newest first)", t_content("leader", ["History"], "history", need_rows=True)),
    # ---- Lecturer
    ("LEC-01", "Lecturer pages", "Open the lecturer dashboard", "Page opens without errors", t_page("lecturer", "/lecturer", "EduTrack")),
    ("LEC-02", "Lecturer pages", "Open the plagiarism checker", "Page opens without errors", t_page("lecturer", "/lecturer/plagiarism/checker")),
    ("LEC-03", "Lecturer pages", "Open lecturer settings", "Page opens without errors", t_page("lecturer", "/lecturer/settings")),
    ("LEC-04", "Lecturer", "Record student CGPA 3.25 for today", "CGPA record saved", t_lec_record_cgpa),
    ("LEC-05", "Lecturer", "Generate a progress report for own workgroup", "Report created and downloadable", t_lec_generate_report),
    ("LEC-06", "Lecturer", "Run plagiarism check on a PDF upload", "Check completes with a similarity score", t_lec_plagiarism_pdf),
    ("LEC-07", "Lecturer", "Run plagiarism check on an existing report", "Check completes with a similarity score", t_lec_plagiarism_existing),
    ("LEC-08", "Lecturer", "View group monitoring dashboard", "Workgroups shown with progress, contribution and alerts", t_lec_monitoring),
    ("LEC-09", "Lecturer", "View subject progress trend", "Progress trend per workgroup is displayed", t_lec_subject_trend),
    # ---- Admin
    ("ADM-01", "Admin pages", "Open the admin dashboard", "Page opens without errors", t_page("admin", "/admin")),
    ("ADM-02", "Admin pages", "Open Manage Subjects", "Page opens without errors", t_page("admin", "/admin/subjects")),
    ("ADM-03", "Admin pages", "Open Manage Workgroups", "Page opens without errors", t_page("admin", "/admin/workgroups")),
    ("ADM-04", "Admin pages", "Open Manage System Data", "Page opens without errors", t_page("admin", "/admin/system-data")),
    ("ADM-05", "Admin subjects", "Create a subject", "Subject created, 'Subject created.' shown", t_adm_create_subject),
    ("ADM-06", "Admin subjects", "Update a subject (name, credits)", "Subject updated", t_adm_update_subject),
    ("ADM-07", "Admin subjects", "Delete a subject without workgroups", "Subject deleted", t_adm_delete_subject),
    ("ADM-08", "Admin subjects", "View subject list", "Subjects listed with lecturer and workgroup count", t_adm_subject_list),
    ("ADM-09", "Admin subjects", "Assign a lecturer to a subject", "Lecturer saved for the subject", t_adm_assign_lecturer),
    ("ADM-10", "Admin workgroups", "Create a workgroup with members", "Workgroup created with members", t_adm_create_workgroup),
    ("ADM-11", "Admin workgroups", "Update a workgroup (name, members)", "Workgroup updated", t_adm_update_workgroup),
    ("ADM-12", "Admin workgroups", "Add a member to a workgroup (Edit form, add a name)", "Member added", t_adm_add_member),
    ("ADM-13", "Admin workgroups", "Remove a member with the Remove button", "Member removed", t_adm_remove_member),
    ("ADM-14", "Admin workgroups", "View workgroup list", "Workgroups listed with subject, leader, lecturer and members", t_adm_workgroup_list),
    ("ADM-15", "Admin workgroups", "Create a workgroup using member names", "Students matched by name and added with the leader", t_adm_wg_member_names),
    ("ADM-16", "Admin workgroups", "Create a workgroup with leader only", "Workgroup created with the leader as only member", t_adm_wg_leader_only),
    ("ADM-17", "Admin workgroups", "Delete a workgroup", "Workgroup removed, 'Workgroup deleted.' shown", t_adm_delete_workgroup),
    ("ADM-18", "Admin system data", "Download system backup", "JSON backup file downloaded", t_adm_backup),
    ("ADM-19", "Admin system data", "Archive reports", "ZIP file with the reports downloaded", t_adm_archive),
    ("ADM-20", "Admin system data", "View active sessions", "Sessions listed with user, IP address and last activity", t_adm_sessions),
    ("ADM-21", "Admin system data", "View system logs", "Latest log lines are displayed", t_adm_logs),
    ("ADM-22", "Admin system data", "Clear system logs", "Logs cleared and confirmation shown", t_adm_clear_logs),
]


# ------------------------------------------------------------------- RUNNER
def take_screenshot(test_id, status):
    name = f"{test_id}_{status}.png"
    try:
        driver.save_screenshot(os.path.join(SHOTS_DIR, name))
        return name
    except Exception:
        return ""


def reset_browser_state():
    """Make sure a pop-up from a failed test does not break the next one."""
    try:
        driver.switch_to.alert.dismiss()
    except Exception:
        pass
    LAST["el"] = None


def run_one(test_id, area, description, expected, fn):
    try:
        actual = fn()
        status = "PASS"
    except AssertionError as error:
        actual = str(error) or "A check failed"
        status = "FAIL"
    except Exception as error:
        first_line = (str(error).splitlines() or [""])[0][:150]
        actual = f"The test could not finish: {type(error).__name__} {first_line}"
        status = "FAIL"

    shot = take_screenshot(test_id, status)
    results.append({"id": test_id, "area": area, "description": description,
                    "expected": expected, "actual": actual, "status": status, "shot": shot})
    print(f"[{status}] {test_id}  {description}")
    if status == "FAIL":
        print(f"         -> {actual}")
    reset_browser_state()


def write_reports(environment):
    passed = sum(1 for r in results if r["status"] == "PASS")
    failed = len(results) - passed

    csv_path = os.path.join(RESULTS_DIR, "test_results.csv")
    with open(csv_path, "w", newline="", encoding="utf-8-sig") as f:
        writer = csv.writer(f)
        writer.writerow(["Test ID", "Area", "Test case", "Expected result", "Actual result", "Status", "Screenshot"])
        for r in results:
            writer.writerow([r["id"], r["area"], r["description"], r["expected"], r["actual"], r["status"], r["shot"]])

    rows = ""
    for r in results:
        shot_link = f'<a href="screenshots/{html.escape(r["shot"])}">{html.escape(r["shot"])}</a>' if r["shot"] else ""
        rows += (f'<tr class="{r["status"].lower()}"><td>{html.escape(r["id"])}</td><td>{html.escape(r["area"])}</td>'
                 f'<td>{html.escape(r["description"])}</td><td>{html.escape(r["expected"])}</td>'
                 f'<td>{html.escape(r["actual"])}</td><td><b>{r["status"]}</b></td><td>{shot_link}</td></tr>\n')

    page = f"""<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>EduTrack Selenium Test Report</title>
<style>
body {{ font-family: Arial, sans-serif; margin: 24px; }}
table {{ border-collapse: collapse; width: 100%; font-size: 13px; }}
th, td {{ border: 1px solid #999; padding: 6px 8px; text-align: left; vertical-align: top; }}
th {{ background: #5938d9; color: #fff; }}
tr.pass td:nth-child(6) {{ color: #2e7d32; }}
tr.fail td {{ background: #fdecea; }}
tr.fail td:nth-child(6) {{ color: #c62828; }}
</style></head><body>
<h1>EduTrack - Automated Test Report (Selenium)</h1>
<p><b>Date:</b> {environment["date"]}<br>
<b>Website tested:</b> {environment["url"]}<br>
<b>Browser:</b> {environment["browser"]}<br>
<b>Selenium:</b> {environment["selenium"]} &nbsp; <b>Python:</b> {environment["python"]}<br>
<b>Operating system:</b> {environment["os"]}</p>
<p><b>Total:</b> {len(results)} &nbsp; <b>Passed:</b> {passed} &nbsp; <b>Failed:</b> {failed}</p>
<table>
<tr><th>Test ID</th><th>Area</th><th>Test case</th><th>Expected result</th><th>Actual result</th><th>Status</th><th>Screenshot</th></tr>
{rows}</table></body></html>"""
    with open(os.path.join(RESULTS_DIR, "report.html"), "w", encoding="utf-8") as f:
        f.write(page)

    print()
    print(f"Done: {passed} passed, {failed} failed, {len(results)} total.")
    print(f"Open this file to see the report: {os.path.join(RESULTS_DIR, 'report.html')}")


def main():
    global driver
    prefixes = [a.upper() for a in sys.argv[1:]]
    selected = [t for t in TESTS if not prefixes or any(t[0].startswith(p) for p in prefixes)]
    if not selected:
        print("No test matches:", " ".join(prefixes))
        return

    options = webdriver.ChromeOptions()
    options.add_argument("--start-maximized")
    options.add_argument("--disable-features=PasswordLeakDetection,PasswordManagerOnboarding")
    options.add_argument("--disable-save-password-bubble")
    options.add_experimental_option("excludeSwitches", ["enable-automation"])
    options.add_experimental_option("prefs", {
        "download.default_directory": DL_DIR,
        "download.prompt_for_download": False,
        "download.directory_upgrade": True,
        "safebrowsing.enabled": True,
        "credentials_enable_service": False,
        "profile.password_manager_enabled": False,
        "profile.password_manager_leak_detection": False,
    })

    driver = webdriver.Chrome(options=options)      # <-- this line must exist
    environment = {}
    try:
        for test_id, area, description, expected, fn in selected:
            run_one(test_id, area, description, expected, fn)
        caps = driver.capabilities
        environment = {
            "date": datetime.now().strftime("%d/%m/%Y %H:%M"),
            "url": BASE_URL,
            "browser": f"{caps.get('browserName', 'chrome')} {caps.get('browserVersion', '')}".strip(),
            "selenium": selenium.__version__,
            "python": platform.python_version(),
            "os": platform.platform(),
        }
    finally:
        driver.quit()
    write_reports(environment)


if __name__ == "__main__":
    main()