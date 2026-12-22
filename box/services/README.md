# your service

this folder is your team's service. it runs inside your box and listens on port 59972.
other teams attack it. the gameserver stores flags in it every round and checks it still works.

## patching

1. find the bug and fix it in the code here
2. double-click **Restart Service** on the desktop (or run `restart-service` in a terminal)
3. check it says `service is up on port 59972`

if you break it: **Service Log** on the desktop shows the error.
a service that is down or broken loses SLA points, so dont "fix" a bug by deleting the feature.

## for the organizer

put the app in this folder and edit `start.sh` so it starts it in the foreground with `exec`.
