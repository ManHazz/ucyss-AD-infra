# team rules card: TEAM_NAME

**your desktop:** https://DOMAIN/TEAM_PATH/
**login:** TEAM_USER / TEAM_PASSWORD
**your service:** TEAM_IP port 8000 (it runs inside your desktop box)
**your team token:** TEAM_TOKEN (from the scoreboard / organizer)

## targets

| team | ip |
|---|---|
| team1 | 10.60.1.2 |
| team2 | 10.60.2.2 |
| team3 | 10.60.3.2 |
| team4 | 10.60.4.2 |
| team5 | 10.60.5.2 |
| house | 10.60.6.2 |

every team runs the same service on port 8000.

## submitting flags

send flags to the gameserver at **10.60.0.10** with your team token (organizer shows the exact command at the start).
flags expire after a few rounds, so submit fast.

## scoring

- **attack:** steal flags from other teams' services
- **defense:** points lost when your flags get stolen
- **sla:** points only while your service is up and working, so patch the bug, dont delete the feature

## defending

1. open **Service Code** on the desktop, find and fix the bug
2. double-click **Restart Service**
3. broken? open **Service Log**

## rules

- attack only the 6 ips above, port 8000
- no attacking the gameserver, the scoreboard, or anyone's desktop login
- no flooding / dos
- dont share flags between teams
