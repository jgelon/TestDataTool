# User guide

What you can see and do depends on your role. If a menu item or button described here is missing,
ask an administrator for the permission (see [Administration](administration.md#roles-and-permissions)).
The language (English or Dutch) can be switched in the top bar.

## Dashboard

After signing in you land on the dashboard: how many data types and objects exist, how many are still available
and how many are claimed (and how many by you), your five latest claims, and the data types with a quick link to
search them. Depending on your permissions it also shows your latest imports, quick actions, and for
administrators the latest claims of everyone, recent audit activity and a warning when an import is stalled or failed.
While there are no data types yet it shows a short quick start instead.

## Data types

A **data type** describes a kind of test data, for instance *Customer*. It is made under
**Administration → Data Types** (permission `datatype.create`) and consists of a name and a list of
**properties**. Per property you choose:

| Setting | Meaning |
| --- | --- |
| Internal identifier | Short name without spaces, used in the API and in CSV imports (`full_name`). |
| Display name | The name people see (*Full name*). |
| Data format | Text, long text, integer, decimal, yes/no, date or date and time. |
| Input control | How it is entered: text box, text area, number, date, date and time, dropdown, radio buttons or checkbox. Dropdown and radio buttons have a list of options, one per line. |
| Required field | An object cannot be saved without a value. |
| Include in search | The property shows up as a filter on the search page (not for long text). |
| Show in search results | The property is listed with each result on the search page. Every property is always shown on the details page. |
| Allow sorting | The results can be sorted on this property. |
| Unique value | No two objects of the type may have the same value. See below. |
| Mask value in results | The value is partly hidden in search results (`Av••••••n`) until somebody claims the object. Use it for personal or sensitive values. |

**Unique values.** Marking a property as unique applies to the web form, the API and the CSV import:
an object whose value is already taken is refused (or skipped in an import and reported). Empty values do
not count and yes/no properties are not checked. Editing an object that keeps its own value always works.

## Data objects

A **data object** is one record of a data type: a name plus a value for each property.

- **Administration → Data Objects** shows the types with their number of objects. *View objects* lists the objects of a
  type; *Add object* creates one; *Edit* changes one. You need the permissions `dataobject.read`,
  `dataobject.create` and `dataobject.update`.
- To add many objects at once, use **Import from CSV** or the API: see [Importing data](importing.md).
- **Working with several objects.** In the list of a type, tick objects (or the box in the header for the whole
  page). The bar that appears offers *Claim selected* (permission `dataobject.bulk_claim`) and *Delete selected*
  (permission `dataobject.bulk_delete`). At most 100 at a time. Claimed objects cannot be ticked and are never
  deleted this way: unclaim them first.

## Searching

Under **Search Data** you choose a data type and then enter a search value and/or set filters (both are optional: searching with nothing filled in lists every object) on the properties that
are marked *Include in search*. Free-text filters suggest values while you type, dropdowns offer their options and
dates take a from/to range.

- Results never show everything: the name of an object and the *masked* properties are partly hidden. The hiding is
  done on the server, so the real values are not in the page.
- **Refine search** on the results page opens the same search value and filters, filled in with your current search.
  Change them and choose *Update results*; *Modify search* goes back to the full search window.
- **View details** opens an object, still masked.
- Claimed objects are left out of the results. Switch on **Include claimed objects** in the search window to see them
  anyway; they are marked *Claimed by …*.

## Claiming

Claim an object when you use it for a test, so nobody else takes it. On the details page choose **Claim this object** and,
if you like, enter *Test IDs* (for instance the ticket or test case) and a *Reason*. An object can be held by one
person at a time.

- As the claimer you see **all values** of the object, each with a button to copy it to the clipboard. Everybody else
  keeps seeing it masked, administrators included.
- **My data** (top bar) lists everything you claimed, with real names. Tick objects and choose *Unclaim selected*, or
  use *Unclaim all*. On the details page of an object you can also *Unclaim* it.
- When you open an object that somebody else claimed, you see who claimed it, when, the test IDs and the reason. **Ask to
  unclaim** sends them an email with an optional message. The mail only names the object in masked form and
  has you as the reply address. Above the button you see when the last request was sent; after a request, the next one
  for the same claim has to wait 24 hours (`CLAIM_RELEASE_REQUEST_COOLDOWN_HOURS`). Administrators can ask too, next to unclaiming
  directly. If the server cannot send email (no mail server configured), the button opens your own mail program with a
  prepared message instead.
- Administrators with the right permission can unclaim any claim, and clear claims in bulk, for instance after a reset of
  a test environment ([Administration](administration.md#claims)).

## Generators

Under **Generators** you generate fictional values: an IBAN, or a person with an email address. For a person you choose a
theme, such as Dutch citizens, Lord of the Rings characters, spice-inspired names or famous actors; the email address matches the name. Each result can be
copied, and your recent results are kept in a history you can clear.

The IBANs pass every IBAN check (the check digits are right) but **cannot belong to a real account**: for the
Netherlands and the United Kingdom the bank code is `TEST`, for Germany the bank code starts with `0`, and for Belgium, France and
Spain the national check digits are wrong on purpose, so a system that also validates those will refuse the number.

## API tokens

To use the [API](api.md) you need a personal access token: **your name → API tokens** in the top bar. Choose a
name, whether it may only read or also write, and how long it stays valid (7 to 365 days); the token is shown once. You are asked for
your password first, because tokens give access to your account.
