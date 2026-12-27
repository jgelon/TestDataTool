# Administration

Everything here is under the **Administration** menu and needs the permission named with each item.

## Roles and permissions

Access is decided by permissions, which are given to roles. A user can hold one or more roles and gets the combined
permissions. Roles and their permissions are managed under **Administration → Roles** (`role.*`) and assigned
under **Administration → Users** (`user.*`).

The roles that the installation creates (you can change them or add your own):

| Role | Gets |
| --- | --- |
| Super-Admin, Admin | Every permission |
| User | Read data types and objects, use generators |
| ReadOnly | Read objects, use generators |

Searching, claiming single objects, *My data* and API tokens are open to every signed-in person.

| Permission | Allows |
| --- | --- |
| `datatype.read` / `create` / `update` / `delete` | Viewing, creating, changing and deleting data types |
| `dataobject.read` | Seeing the lists and details of data objects (also in the API) |
| `dataobject.create` | Adding objects, CSV import and API import |
| `dataobject.update` | Editing objects |
| `dataobject.search` | Searching data and seeing (masked) search results (also in the API) |
| `dataobject.view_values` | Seeing unmasked values in the object lists, detail pages and API, and editing objects. Without it, values are only shown for objects you claimed |
| `dataobject.claim` | Claiming an object, which shows its values to the person who claimed it |
| `dataobject.bulk_claim` | Claiming several ticked objects at once |
| `dataobject.bulk_delete` | Deleting several ticked objects at once, and undoing an import |
| `generators.read` / `create` / `delete` | Seeing, using and clearing the history of generators. Without `read`, generators are hidden completely |
| `user.read` / `create` / `update` / `delete` | Viewing, creating, editing and deleting users |
| `role.read` / `create` / `update` / `delete` | The same for roles and their permissions |
| `admin.claim.read` / `admin.claim.delete` | Seeing all claims / removing claims of others, also in bulk |
| `admin.import.read` / `admin.import.manage` | Seeing all imports / resuming and removing them |
| `audit.read` | Viewing the audit log |

Safeguards: only a Super-Admin can grant the Super-Admin role or change another Super-Admin. Everyone else can only
grant roles, and edit or delete accounts, that allow nothing they may not do themselves. Nobody can delete their own
account or change their own roles; deleting a user keeps the data types and objects they created.

`role.create` and `role.update` let someone put any permission in a role, so only give them to people you would make
an Admin.

## Users

**Administration → Users** lists the accounts with their source (local or single sign-on), when they last signed in and the
permissions their roles give. With local accounts you can create and edit users here. With
[single sign-on](authentication.md) the provider owns the accounts: you can look at them and delete old ones, but not edit them.

A new password signs out every other browser session of that account, whoever set it. API tokens keep working.

## Claims

**Administration → Claims** lists the claims of everybody (objects stay masked for you unless you hold the claim). With
`admin.claim.delete` you can *Unclaim* a single claim, or use **Remove claims…** to remove all claims or only those made
**before a moment you choose**, for instance after a reset of a test environment. The moment is entered in the time
zone of the application (UTC).

## Imports

**Administration → Imports** lists the CSV imports of everybody. The filter **Needs attention** shows imports that
stopped with an error (the message is shown) or that were started but made no progress for 5 minutes, for instance because
the browser was closed or no background worker is running. The details page shows the progress, the error and the rows that were skipped.

With `admin.import.manage` you can:

- **Resume** an import where it stopped. Nothing is imported twice. With background imports switched on it goes back to the
  queue; otherwise you are taken to the import page, which carries on while you keep it open. The objects are still created
  in the name of the person who uploaded the file.
- **Remove** an import that is not running, together with its files. The objects that were created stay, but can no longer
  be undone as a whole.
- Download the skipped rows of any import.

An import whose uploaded file is gone cannot be resumed: remove it and ask for the file again.

## Audit log

**Administration → Audit log** shows who did what and when. It can be filtered by type, user and period, and the lines about
one person also show as *Recent activity* on their user page. Lines can only be added, never edited or removed from the
application, and they keep the names of the actor and of what was touched as text, so they stay readable after something is deleted.

Recorded: sign-ins (also failed ones, with the email address tried), user and role changes, data type and object
changes (with what a value was and became, for example `city: Utrecht → Leiden`), claims, unclaims and unclaim requests,
imports (one line each), resumed and removed imports, mass removals, and API tokens being created or revoked.

Good to know:

- Passwords and token values are never written to the log. **Values of data objects are**, also masked ones, when they change, and every line
  has an IP address. Only give `audit.read` to people who may see that, and keep privacy rules in mind.
- Lines are not removed automatically.

### Sending the audit log to Graylog, Datadog and the like

The lines can also be copied to a log channel as JSON, one object per line, which log platforms collect with an agent.

| Setting | Meaning |
| --- | --- |
| `AUDIT_LOG_CHANNEL` | Empty (default) = off. Ready to use: `audit_stdout` (container output) and `audit_file` (`storage/logs/audit-<date>.log`, `AUDIT_LOG_DAYS` days kept, default 30). |
| `AUDIT_LOG_VALUES` | `true` (default) also sends old and new values. `false` sends only which fields changed, so data values stay in the application. |

Example line:

```json
{"message":"audit","context":{"audit_id":42,"event":"dataobject.updated","time":"2026-12-13T21:14:40+00:00","actor":{"id":1,"label":"Ada (ada@example.test)"},"subject":{"type":"App\\Models\\DataObject","id":7,"label":"Avery"},"ip":"10.0.0.5","properties":{"changes":{"city":"Utrecht → Leiden"}}},"level":200,"level_name":"INFO","channel":"production","datetime":"2026-12-13T21:14:40+00:00"}
```

- **Datadog:** in a container use `AUDIT_LOG_CHANNEL=audit_stdout` (the agent collects container output and parses the JSON), or tail
  `audit_file` with a `logs:` entry of `type: file`, `service: testdatatool`, `source: laravel`.
- **Graylog:** let Filebeat or the Graylog Sidecar tail `audit_file` and send it to a Beats input, or collect the container
  output. Index `context.event`, `context.actor.label` and `context.subject.label`.
- A failing log channel never blocks the action that is recorded. Only lines made after you switch it on are sent, and the log
  platform decides how long they are kept.
