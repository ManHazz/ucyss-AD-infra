#!/usr/bin/env python3
"""Checker for 5ql1_l0g1n_byp455 (hackerdom). Flag planted as a saved file's CONTENT.
put: register, upload a .txt whose content is the flag, print {u,p,fid}.
get: log in, open /account/file?id=fid, confirm the flag content is there.
check: register, save+read a marker file, and confirm a normal user is NOT allowed in /admin.
bug: login sqli -> become admin -> /admin dumps every user's file contents."""
import json,re,secrets,string,sys,requests
PORT=59972; TIMEOUT=10
OK,CORRUPT,MUMBLE,DOWN,CHECKER_ERROR=101,102,103,104,110
CSRF=re.compile(r'name="csrf" value="([^"]+)"'); FID=re.compile(r'/account/file\?id=(\d+)')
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
    tok=csrf(s,h,"/account")
    s.post(base(h)+"/account/upload",data={"csrf":tok},files={"file":(fname,content,"text/plain")},timeout=TIMEOUT,allow_redirects=True)
    m=FID.search(s.get(base(h)+"/account",timeout=TIMEOUT).text)
    if not m: fin(MUMBLE,pri="uploaded file not listed")
    return m.group(1)
def check(h):
    try:
        s=S(); u,p=ru(),rp(); reg(s,h,u,p)
        mark="marker-"+rp()
        fid=upload(s,h,"note.txt",mark.encode())
        if mark not in s.get(base(h)+"/account/file?id=%s"%fid,timeout=TIMEOUT).text:
            fin(MUMBLE,pri="own file content not shown")
        if s.get(base(h)+"/admin",timeout=TIMEOUT).status_code!=403:
            fin(MUMBLE,pri="/admin not protected from normal user")
        fin(OK)
    except requests.RequestException as e: fin(DOWN,pri=repr(e))
def put(h,fid_,flag,vuln):
    try:
        s=S(); u,p=ru(),rp(); reg(s,h,u,p)
        fid=upload(s,h,"profile.txt",flag.encode())
        fin(OK,pub=json.dumps({"u":u,"p":p,"fid":fid}))
    except requests.RequestException as e: fin(DOWN,pri=repr(e))
def get(h,blob,flag,vuln):
    try:
        st=json.loads(blob); u,p,fid=st["u"],st["p"],st["fid"]
    except Exception as e: fin(CHECKER_ERROR,pri="bad blob %r"%e)
    try:
        s=S(); login(s,h,u,p)
        if flag not in s.get(base(h)+"/account/file?id=%s"%fid,timeout=TIMEOUT).text:
            fin(CORRUPT,pri="flag missing from own file")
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
