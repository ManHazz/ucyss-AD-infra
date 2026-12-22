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
| flag submit | `submit-flag FLAG` in any box (http PUT to `10.60.0.10:5000/flags/`) |
| scoreboard | `https://DOMAIN/` |
| admin | `https://DOMAIN/admin` (ADMIN_IP only) |

## repo

```
compose.yml              6 team boxes + caddy, networks
box/Dockerfile           webtop xfce + tools
box/services/            the service: php + sqlite shop (auth, cart, orders)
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

ForcAD runs as its own compose project in `../ForcAD`. the scripts patch it to fit this lab
(its nginx would otherwise grab port 80 from caddy, and its databases publish host ports).

```
./scripts/forcad-prepare.sh                 # clone, copy config + checkers, patch compose, control.py setup
cd ../ForcAD && .venv/bin/python control.py start --fast
cd - && ./scripts/connect-forcad.sh         # workers + receiver onto the game net, scoreboard onto ingress
./scripts/push-tokens.sh                    # puts each team's token in its box as ~/team-token
```

- edit `game.start_time` in `forcad/config.yml` first (a few minutes from now when testing), then rerun `forcad-prepare.sh`
- scoreboard: `https://DOMAIN/`, admin: `https://DOMAIN/admin/` (login is in `../ForcAD/config.yml` after setup)
- teams submit with `submit-flag FLAG` from their desktop terminal
- rerun `connect-forcad.sh` and `push-tokens.sh` after any forcad restart or `control.py reset`
- `control.py reset` before the real game wipes test scores (and makes new tokens)

if you changed `compose.yml` networks (ip_range was added), recreate them once: `docker compose down && docker compose up -d`.

### end-to-end test

1. `docker exec adlab-team1-1 restart-service` says the service is up
2. scoreboard shows every team green after a round or two (checker put/get must be implemented)
3. from team2's desktop: exploit team1, then `submit-flag <flag>` returns accepted
4. a second submit of the same flag is rejected as already submitted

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

- planted bugs in the shop are listed in `docs/vulns.md` (organizer only). existing service volumes keep the old code: recreate them with `./scripts/reset-team.sh teamN`
- checker `put`/`get` are TODO, ForcAD will mark the service as checker error until they're done
- forcad paths/names were checked against forcad master (last commit 2023-12); recheck if you pin another version
- players have the `abc` user in their box; check whether it has passwordless sudo in your webtop version and decide if you want that
- `NET_ADMIN` on the boxes is only for the desktop firewall, but root in a box could also misuse it (ip spoofing on the game net). drop it in compose.yml if that worries you
