#!/usr/bin/env python3
"""
Checker for the 1d0r_0rd3r5 task (hackerdom protocol).

The flag is planted at runtime, never in the source:
  put  -> register a fresh user, place an order with the flag as the delivery
          address, print {u,p,oid} to STDOUT. forcad keeps a hackerdom checker's
          stdout as PRIVATE flag_id (not shown to attackers), so get() can log
          back in and read its own order.
  get  -> log in as that user, GET /order?id=oid, confirm the flag is there.
  check-> register + browse + order to confirm the normal flow works.

The bug (missing ownership check on GET /order) is what lets an ATTACKER read
another team's order by guessing ids. The checker never uses the bug - it only
ever reads its OWN order, so patching the bug does not make the checker fail.

exit codes: 101 OK, 102 CORRUPT, 103 MUMBLE, 104 DOWN, 110 CHECKER_ERROR
"""
import json, re, secrets, string, sys
import requests

PORT = 59972
TIMEOUT = 10
OK, CORRUPT, MUMBLE, DOWN, CHECKER_ERROR = 101, 102, 103, 104, 110

CSRF_RE = re.compile(r'name="csrf" value="([^"]+)"')
OID_URL_RE = re.compile(r'/order\?id=(\d+)')
OID_H_RE = re.compile(r'Order #(\d+)')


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
        finish(MUMBLE, private="no csrf token on %s (status %s)" % (path, r.status_code))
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


def place_order(s, host, address):
    tok = csrf(s, host, "/")
    s.post(base(host) + "/cart/add", data={"product_id": 1, "qty": 1, "csrf": tok}, timeout=TIMEOUT)
    tok = csrf(s, host, "/cart")
    r = s.post(base(host) + "/checkout", data={"address": address, "csrf": tok},
               timeout=TIMEOUT, allow_redirects=True)
    m = OID_URL_RE.search(r.url) or OID_H_RE.search(r.text)
    if not m:
        finish(MUMBLE, private="checkout returned no order id (status %s)" % r.status_code)
    return m.group(1)


def pin_9873(s, host, address):
    tok = csrf(s, host, "/")
    s.post(base(host) + "/order/pin", data={"address": address, "csrf": tok}, timeout=TIMEOUT)


def check(host):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        r = s.get(base(host) + "/", timeout=TIMEOUT)
        if "Products" not in r.text:
            finish(MUMBLE, private="home page missing catalogue")
        oid = place_order(s, host, "123 Test Street, Seri Iskandar")
        r = s.get(base(host) + "/order?id=%s" % oid, timeout=TIMEOUT)
        if "123 Test Street" not in r.text:
            finish(MUMBLE, private="own order not readable")
        marker = "pin-" + rnd_pass()
        pin_9873(s, host, marker)
        if marker not in s.get(base(host) + "/order?id=9873", timeout=TIMEOUT).text:
            finish(MUMBLE, private="order 9873 pin not readable")
        finish(OK)
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def put(host, flag_id, flag, vuln):
    try:
        s = sess()
        u, p = rnd_user(), rnd_pass()
        register(s, host, u, p)
        oid = place_order(s, host, flag)   # per-round order -> get reads this (lifetime-safe)
        pin_9873(s, host, flag)            # mirror current flag to /order?id=9873 for attackers
        finish(OK, public=json.dumps({"u": u, "p": p, "oid": oid}))
    except requests.RequestException as e:
        finish(DOWN, private=repr(e))


def get(host, flag_id, flag, vuln):
    try:
        st = json.loads(flag_id)
        u, p, oid = st["u"], st["p"], st["oid"]
    except Exception as e:
        finish(CHECKER_ERROR, private="bad flag_id blob: %r" % e)
    try:
        s = sess()
        login(s, host, u, p)
        r = s.get(base(host) + "/order?id=%s" % oid, timeout=TIMEOUT)
        if r.status_code != 200:
            finish(CORRUPT, private="order %s gone (status %s)" % (oid, r.status_code))
        if flag not in r.text:
            finish(CORRUPT, private="flag missing from own order")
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
