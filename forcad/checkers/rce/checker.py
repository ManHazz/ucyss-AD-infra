#!/usr/bin/env python3
"""Checker for rc3_d3v_n0t3 (hackerdom). Flag planted as a saved file's NAME.
put: register, upload a file named <flag>.txt (innocuous content), print {u,p}.
get: log in, GET /account, confirm the flag (filename) is listed.
check: register, upload a file, confirm it is listed.
bug: upload a .txt webshell, open it (include), read the flag out of the uploads dir / db."""
import json,re,secrets,string,sys,requests
PORT=59972; TIMEOUT=10
OK,CORRUPT,MUMBLE,DOWN,CHECKER_ERROR=101,102,103,104,110
CSRF=re.compile(r'name="csrf" value="([^"]+)"')
def fin(c,pub="",pri=""):
    if pub: sys.stdout.write(pub)
    if pri: sys.stderr.write(pri)
    sys.exit(c)
def base(h): return "http://%s:%d"%(h,PORT)
def ru(): return 'c'+''.join(secrets.choice(string.ascii_lowercase+string.digits) for _ in range(14))
def rp(): return ''.join(secrets.choice(string.ascii_letters+string.digits) for _ in range(20))
def S():
    s=requests.Session(); s.headers['User-Agent']='adlab-checker'; return s
def li(t): return '/logout' in t
def csrf(s,h,p):
    r=s.get(base(h)+p,timeout=TIMEOUT); m=CSRF.search(r.text)
    if not m: fin(MUMBLE,pri="no csrf on %s (%s)"%(p,r.status_code))
    return m.group(1)
def reg(s,h,u,p):
    r=s.post(base(h)+"/register",data={"username":u,"password":p,"csrf":csrf(s,h,"/register")},timeout=TIMEOUT,allow_redirects=True)
    if not li(r.text): fin(MUMBLE,pri="register didnt log in (%s)"%r.status_code)
def login(s,h,u,p):
    r=s.post(base(h)+"/login",data={"username":u,"password":p,"csrf":csrf(s,h,"/login")},timeout=TIMEOUT,allow_redirects=True)
    if not li(r.text): fin(MUMBLE,pri="login failed (%s)"%r.status_code)
def upload(s,h,fname,content):
    s.post(base(h)+"/account/upload",data={"csrf":csrf(s,h,"/account")},files={"file":(fname,content,"text/plain")},timeout=TIMEOUT,allow_redirects=True)
def check(h):
    try:
        s=S(); u,p=ru(),rp(); reg(s,h,u,p)
        fn="file_"+rp()+".txt"
        upload(s,h,fn,b"saved data")
        if fn not in s.get(base(h)+"/account",timeout=TIMEOUT).text:
            fin(MUMBLE,pri="uploaded file not listed")
        fin(OK)
    except requests.RequestException as e: fin(DOWN,pri=repr(e))
def put(h,fid_,flag,vuln):
    try:
        s=S(); u,p=ru(),rp(); reg(s,h,u,p)
        upload(s,h,flag+".txt",b"backup, do not delete")
        fin(OK,pub=json.dumps({"u":u,"p":p}))
    except requests.RequestException as e: fin(DOWN,pri=repr(e))
def get(h,blob,flag,vuln):
    try:
        st=json.loads(blob); u,p=st["u"],st["p"]
    except Exception as e: fin(CHECKER_ERROR,pri="bad blob %r"%e)
    try:
        s=S(); login(s,h,u,p)
        if flag not in s.get(base(h)+"/account",timeout=TIMEOUT).text:
            fin(CORRUPT,pri="flag filename missing from own file list")
        fin(OK)
    except requests.RequestException as e: fin(DOWN,pri=repr(e))
def main():
    a=sys.argv[1]; h=sys.argv[2]
    try:
        {"check":lambda:check(h),"put":lambda:put(h,*sys.argv[3:6]),"get":lambda:get(h,*sys.argv[3:6])}[a]()
    except SystemExit: raise
    except KeyError: fin(CHECKER_ERROR,pri="bad action")
    except Exception as e: fin(CHECKER_ERROR,pri=repr(e))
main()
