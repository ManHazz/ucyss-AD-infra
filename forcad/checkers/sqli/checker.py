#!/usr/bin/env python3
"""
Checker for the 5ql1_l0g1n_byp455 task (hackerdom protocol).

Flag is planted at runtime, never in source:
  put  -> register a fresh user, save the flag as that user's private note
          (POST /account/secret), print {u,p} to STDOUT (kept as PRIVATE
          flag_id by forcad, not shown to attackers).
  get  -> log in as that user, GET /account, confirm the note is the flag.
  check-> register, save/read a marker note, and confirm a normal user is NOT
          allowed into /admin.

The bug: the login query concatenates username+password into SQL, so an
attacker logs in as admin with  username: admin  password: ' OR '1'='1' --;
then reads every user's note at /admin. The checker never uses the bug or the
admin page; it only reads its OWN note, so patching the sqli does not break it.

exit codes: 101 OK, 102 CORRUPT, 103 MUMBLE, 104 DOWN, 110 CHECKER_ERROR
"""
import json, re, secrets, string, sys
import requests

PORT = 59972
TIMEOUT = 10
OK, CORRUPT, MUMBLE, DOWN, CHECKER_ERROR = 101, 102, 103, 104, 110
CSRF_RE = re.compile(r'name="csrf" value="([^"]+)"')


def finish(code, public="", private=""):
    if public:
        sys.stdout.write(public)
    if private:
        sys.stderr.write(private)
    sys.exit(code)


def base(host):
    return "http://%s:%d" % (host, PORT)


def rnd_user():
    return 'c' + ''.join(secrets.choice(string.ascii_lowercase + string.digits) for _ in range(14))


def rnd_pass():
    return ''.join(secrets.choice(string.ascii_letters + string.digits) for _ in range(20))


def sess():
    s = requests.Session()
    s.headers['User-Agent'] = 'adlab-checker'
    return s


def logged_in(text):
    return '/logout' in text


def csrf(s, host, path):
    r = s.get(base(host) + path, timeout=TIMEOUT)
    m = CSRF_RE.search(r.text)
    if not m:
        finish(MUMBLE, private="no csrf on %s (status %s)" % (path, r.status_code))
    return m.group(1)


def register(s, host, u, p):
    tok = csrf(s, host, "/register")
    r = s.post(base(host) + "/register", data={"username": u, "password": p, "csrf": tok},
               timeout=TIMEOUT, allow_redirects=True)
    if not logged_in(r.text):
        finish(MUMBLE, private="register did not log in (status %s)" % r.status_code)


def login(s, host, u, p):
    tok = csrf(s, host, "/login")
    r = s.post(base(host) + "/login", data={"username": u, "password": p, "csrf": tok},
               timeout=TIMEOUT, allow_redirects=True)
    if not logged_in(r.text):
        finish(MUMBLE, private="login failed for own user (status %s)" % r.status_code)


def set_note(s, host, value):
    tok = csrf(s, host, "/account")
    s.post(base(host) + "/account/secret", data={"secret": value, "csrf": tok}, timeout=TIMEOUT)


def read_note(s, host):
    return s.get(base(host) + "/account", timeout=TIMEOUT).text


def check(host):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        marker = "note-" + rnd_pass()
        set_note(s, host, marker)
        if marker not in read_note(s, host):
            finish(MUMBLE, private="own note not shown back")
        r = s.get(base(host) + "/admin", timeout=TIMEOUT)
        if r.status_code != 403:
            finish(MUMBLE, private="/admin not protected from normal user (status %s)" % r.status_code)
        finish(OK)
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def put(host, flag_id, flag, vuln):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        set_note(s, host, flag)
        finish(OK, public=json.dumps({"u": u, "p": p}))
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def get(host, flag_id, flag, vuln):
    try:
        st = json.loads(flag_id)
        u, p = st["u"], st["p"]
    except Exception as e:
        finish(CHECKER_ERROR, private="bad flag_id blob: %r" % e)
    try:
        s = sess()
        login(s, host, u, p)
        if flag not in read_note(s, host):
            finish(CORRUPT, private="flag missing from own note")
        finish(OK)
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def main():
    if len(sys.argv) < 3:
        finish(CHECKER_ERROR, private="usage: checker.py check|put|get host ...")
    action, host = sys.argv[1], sys.argv[2]
    try:
        if action == "check":
            check(host)
        elif action == "put":
            put(host, *sys.argv[3:6])
        elif action == "get":
            get(host, *sys.argv[3:6])
        else:
            finish(CHECKER_ERROR, private="unknown action " + action)
    except SystemExit:
        raise
    except Exception as e:
        finish(CHECKER_ERROR, private=repr(e))


if __name__ == "__main__":
    main()
