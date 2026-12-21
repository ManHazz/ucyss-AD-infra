# adlab

attack & defense lab for the ctf sharing session. 5 player teams + 1 house team (mine, for demos).
players only need a browser: each team gets a linux desktop at a url, and their vulnerable service runs inside that same box.

```
                 internet
                    |
             caddy :443  (https://DOMAIN)
        /           |              \
  /team1../team5   /house       / (scoreboard)
        |           |              |
   [ingress net, internal]    forcad on host :8080
        |           |
  team1 10.60.1.2 ... house 10.60.6.2     forcad receiver 10.60.0.10
   desktop + service :8000                checkers (celery)
        \____________ game net (internal, no internet) ____/
```

| thing | where |
|---|---|
| team N desktop | `https://DOMAIN/teamN/` (user `teamN`, password in `.env`) |
| team N service | `10.60.N.2:8000` (house is `10.60.6.2`) |
| flag submit | `10.60.0.10` (tcp receiver, port per forcad docs) |
| scoreboard | `https://DOMAIN/` |
| admin | `https://DOMAIN/admin` (ADMIN_IP only) |

## repo

```
compose.yml              6 team boxes + caddy, networks
box/Dockerfile           webtop xfce + tools
box/services/            the vulnerable service (PLACEHOLDER, add yours)
box/root/                init scripts, service runner, restart-service, desktop icons
caddy/Caddyfile          paths -> desktops / scoreboard, admin locked to your ip
forcad/config.yml        teams + task for ForcAD
forcad/checkers/example  checker skeleton (check works, put/get TODO)
scripts/                 gen-env, setup-vm, connect-forcad, duckdns, reset-team
docs/rules-card.md       one page to send each team
```

## 1. add the service

put the app in `box/services/` and edit `box/services/start.sh` so it starts it in the foreground with `exec`, listening on `0.0.0.0:8000`.
any extra packages it needs go in `box/Dockerfile` (the game network has no internet).
then fill in `put`/`get` in the checker so ForcAD can plant and read flags.

## 2. test on the laptop

windows: docker desktop with wsl2. cap wsl's ram in `%UserProfile%\.wslconfig` so windows doesnt starve:

```
[wsl2]
memory=10GB
```

```
./scripts/gen-env.sh            # DOMAIN=localhost is fine for local
docker compose up -d --build
```

open `https://localhost/team1/` (accept caddy's local cert), log in with `team1` and the password from `.env`.
check: desktop loads, the 3 icons are there, `restart-service` says the service is up, and from team1's terminal `curl 10.60.2.2:8000` reaches team2.

`docker stats` shows ram per box. 6 desktops idle should be around 5 to 6 GB, more with firefox open.

## 3. gameserver (ForcAD)

ForcAD is its own project with its own compose. on the same machine:

```
git clone https://github.com/pomo-mondreganto/ForcAD.git
cd ForcAD
cp ../adlab/forcad/config.yml config.yml        # edit start_time + admin password
cp -r ../adlab/forcad/checkers/* checkers/
# follow ForcAD's README to install its control.py deps, then:
./control.py setup
./control.py start
cd ../adlab && ./scripts/connect-forcad.sh
```

`connect-forcad.sh` puts ForcAD's workers and flag receivers on the game network (receiver at `10.60.0.10`). rerun it whenever ForcAD restarts.
container names and the scoreboard port depend on ForcAD's version, check `docker ps` and adjust the script/Caddyfile if needed.

## 4. azure vm

- Ubuntu 24.04, Southeast Asia, 4 vCPU / 16 GB if your student quota allows, else 2 vCPU / 8 GB. 64 GB disk.
- network security group: allow 80 + 443 from anywhere, 22 from your ip only (ssh key). nothing else. the service ports and ForcAD's 8080 must stay closed.
- `sudo ./scripts/setup-vm.sh`, relogin, `./scripts/gen-env.sh`, set `DOMAIN=yourname.duckdns.org`, `ADMIN_IP`, `DUCKDNS_TOKEN`, then `./scripts/duckdns.sh` and `docker compose up -d --build`.
- **stop (deallocate) the vm when not testing.** set a budget alert in cost management.

## during the event

- reset a broken team: `./scripts/reset-team.sh team3` (wipes their patches)
- watch load: `docker stats`
- logs: `docker compose logs -f team2`

## known gaps / check before the event

- the service in `box/services/` is a placeholder until you add one
- checker `put`/`get` are TODO, ForcAD will mark the service as checker error until they're done
- forcad field names, container names, admin path and port are from memory of its docs, verify against the version you clone
- players have the `abc` user in their box; check whether it has passwordless sudo in your webtop version and decide if you want that
- `NET_ADMIN` on the boxes is only for the desktop firewall, but root in a box could also misuse it (ip spoofing on the game net). drop it in compose.yml if that worries you
