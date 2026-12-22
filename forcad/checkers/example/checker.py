#!/usr/bin/env python3
"""
Checker skeleton for the example service (hackerdom protocol).

ForcAD calls:
  checker.py check <host>
  checker.py put   <host> <flag_id> <flag> <vuln>
  checker.py get   <host> <flag_id> <flag> <vuln>

Exit codes tell ForcAD the service status:
  101 OK, 102 CORRUPT (flag missing), 103 MUMBLE (wrong behaviour),
  104 DOWN (cant connect), 110 CHECKER_ERROR (bug in this script)

`check` works now (is the port open?). Fill in put/get for your service:
  put: store the flag the way a normal user would (register, create a note, ...)
       print the credentials/id you need later to stdout, ForcAD passes it back
       to get as flag_id (use public:/private: prefixes per ForcAD docs if needed)
  get: log in as that user and confirm the flag is still there
"""
import socket
import sys

PORT = 59972
TIMEOUT = 5

OK, CORRUPT, MUMBLE, DOWN, CHECKER_ERROR = 101, 102, 103, 104, 110


def finish(code, public="", private=""):
    if public:
        print(public)
    if private:
        print(private, file=sys.stderr)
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
    # TODO: exercise the normal features (register, login, view) and MUMBLE if they break.
    # this is what stops teams "patching" by deleting functionality.
    finish(OK)


def put(host, flag_id, flag, vuln):
    if not port_open(host):
        finish(DOWN, "cant connect")
    # TODO: store `flag` in the service as a legit user, print what get() needs
    finish(CHECKER_ERROR, private="put not implemented yet")


def get(host, flag_id, flag, vuln):
    if not port_open(host):
        finish(DOWN, "cant connect")
    # TODO: use flag_id to fetch the flag back; CORRUPT if missing/different
    finish(CHECKER_ERROR, private="get not implemented yet")


def main():
    if len(sys.argv) < 3:
        finish(CHECKER_ERROR, private=f"usage: {sys.argv[0]} check|put|get host ...")
    action, host = sys.argv[1], sys.argv[2]
    try:
        if action == "check":
            check(host)
        elif action == "put":
            put(host, *sys.argv[3:6])
        elif action == "get":
            get(host, *sys.argv[3:6])
        else:
            finish(CHECKER_ERROR, private=f"unknown action {action}")
    except SystemExit:
        raise
    except Exception as e:  # any crash here is the checker's fault, not the team's
        finish(CHECKER_ERROR, private=repr(e))


if __name__ == "__main__":
    main()
