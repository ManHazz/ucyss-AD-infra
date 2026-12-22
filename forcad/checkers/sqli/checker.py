#!/usr/bin/env python3
"""
Checker for the "5ql1_l0g1n_byp455" task (hackerdom protocol).

forcad calls:
  checker.py check <host>
  checker.py put   <host> <flag_id> <flag> <vuln>
  checker.py get   <host> <flag_id> <flag> <vuln>

<flag> is forcad's rotating flag: cyberhax{5ql1_l0g1n_byp455_<digits>}. it is NOT in the source -
put() plants it at runtime through a NORMAL feature; the bug is how an attacker reads
it back. flag_id is private_flag_data (a random hex from forcad) you may reuse.

exit codes: 101 OK, 102 CORRUPT, 103 MUMBLE, 104 DOWN, 110 CHECKER_ERROR
"""
import socket, sys

PORT = 59972
TIMEOUT = 8
OK, CORRUPT, MUMBLE, DOWN, CHECKER_ERROR = 101, 102, 103, 104, 110


def finish(code, public="", private=""):
    if public: print(public)
    if private: print(private, file=sys.stderr)
    sys.exit(code)


def port_open(host):
    try:
        with socket.create_connection((host, PORT), timeout=TIMEOUT):
            return True
    except OSError:
        return False


def check(host):
    if not port_open(host):
        finish(DOWN, "cant connect")
    # TODO: use the normal features a real user would, MUMBLE if they misbehave.
    finish(OK)


def put(host, flag_id, flag, vuln):
    if not port_open(host):
        finish(DOWN, "cant connect")
    # PLANT POINT: register/login as a fresh user and store the flag in a field the login SQLi can read (e.g. a secrets/profile row). login-bypass ALONE steals nothing - the bug must expose a per-round secret, so the service needs a place to put one.
    finish(CHECKER_ERROR, private="put not implemented yet")


def get(host, flag_id, flag, vuln):
    if not port_open(host):
        finish(DOWN, "cant connect")
    # READ BACK (as the legit owner): log in normally and read your own stored secret back; CORRUPT if missing/changed.
    finish(CHECKER_ERROR, private="get not implemented yet")


def main():
    if len(sys.argv) < 3:
        finish(CHECKER_ERROR, private="usage: checker.py check|put|get host ...")
    action, host = sys.argv[1], sys.argv[2]
    try:
        {"check": lambda: check(host),
         "put":   lambda: put(host, *sys.argv[3:6]),
         "get":   lambda: get(host, *sys.argv[3:6])}[action]()
    except SystemExit:
        raise
    except KeyError:
        finish(CHECKER_ERROR, private="unknown action " + action)
    except Exception as e:
        finish(CHECKER_ERROR, private=repr(e))


if __name__ == "__main__":
    main()
