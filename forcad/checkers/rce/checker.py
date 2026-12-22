#!/usr/bin/env python3
"""
Checker for the rc3_d3v_n0t3 task (hackerdom protocol).

Flag is planted at runtime, never in source:
  put  -> register a fresh user, open a support ticket whose message is the flag,
          print {u,p,tid} to STDOUT (kept PRIVATE by forcad).
  get  -> log in as that user, open its own ticket, confirm the flag is there.
  check-> register, open+read a ticket through the normal flow.

The bug (same intended solution as before): the support ticket attachment has no
type check, and .txt attachments are include()'d when the ticket is viewed, so an
attacker uploads a .txt webshell, opens the ticket, and runs commands - then reads
the planted flag out of the service (e.g. the sqlite db at data/shop.db). The
checker never uses the bug; it reads its own ticket the normal way, so patching the
upload/include does not break it.

exit codes: 101 OK, 102 CORRUPT, 103 MUMBLE, 104 DOWN, 110 CHECKER_ERROR
"""
import json, re, secrets, string, sys
import requests

PORT = 59972
TIMEOUT = 10
OK, CORRUPT, MUMBLE, DOWN, CHECKER_ERROR = 101, 102, 103, 104, 110
CSRF_RE = re.compile(r'name="csrf" value="([^"]+)"')
TID_URL_RE = re.compile(r'/support/view\?id=(\d+)')
TID_H_RE = re.compile(r'Ticket #(\d+)')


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


def open_ticket(s, host, message):
    tok = csrf(s, host, "/support")
    r = s.post(base(host) + "/support", data={"message": message, "csrf": tok},
               timeout=TIMEOUT, allow_redirects=True)
    m = TID_URL_RE.search(r.url) or TID_H_RE.search(r.text)
    if not m:
        finish(MUMBLE, private="no ticket id after submit (status %s)" % r.status_code)
    return m.group(1)


def read_ticket(s, host, tid):
    return s.get(base(host) + "/support/view?id=%s" % tid, timeout=TIMEOUT)


def check(host):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        marker = "ticket about order " + rnd_pass()
        tid = open_ticket(s, host, marker)
        if marker not in read_ticket(s, host, tid).text:
            finish(MUMBLE, private="own ticket not readable")
        finish(OK)
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def put(host, flag_id, flag, vuln):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        tid = open_ticket(s, host, flag)
        finish(OK, public=json.dumps({"u": u, "p": p, "tid": tid}))
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def get(host, flag_id, flag, vuln):
    try:
        st = json.loads(flag_id)
        u, p, tid = st["u"], st["p"], st["tid"]
    except Exception as e:
        finish(CHECKER_ERROR, private="bad flag_id blob: %r" % e)
    try:
        s = sess()
        login(s, host, u, p)
        r = read_ticket(s, host, tid)
        if r.status_code != 200:
            finish(CORRUPT, private="ticket %s gone (status %s)" % (tid, r.status_code))
        if flag not in r.text:
            finish(CORRUPT, private="flag missing from own ticket")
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
