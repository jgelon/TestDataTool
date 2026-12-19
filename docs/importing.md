# Importing data

Anyone with the permission `dataobject.create` can create many objects at once, from a CSV file in the
browser or from a JSON list through the [API](api.md).

## From a CSV file

1. Click **Import from CSV** next to *Add data object*, or **Import** on a data type (the type is then preselected).
2. **Step 1.** Choose the data type, upload the file (`.csv`, `.txt` or `.tsv`) and tick *The first row contains
   column names* if it does. Your five most recent imports are listed below the form.
3. **Step 2.** Link every column to *Name of the object*, to a property of the type, or to *Do not import this column*.
   Columns are suggested from the header names, and the first rows of the file are shown as examples.
   - The name must be linked exactly once.
   - Every required property must be linked.
   - A property can be linked only once.
4. **Step 3.** The import runs with a progress bar. When it is finished you see how many objects were created and which
   rows were skipped.

About the file:

- The delimiter (`,` `;` tab or `|`) is detected. UTF-8 and Windows-1252 files (for instance from Excel) both work.
- Quoted values may contain separators and line breaks. Empty rows are ignored.
- An empty cell is stored as empty. For yes/no properties `true`, `yes`, `y`, `ja`, `j`, `waar` and `false`, `no`, `n`, `nee`,
  `onwaar` are understood. Other properties keep their text as it is.
- Each row is checked like the form does: required values, numbers, dates, dropdown options and
  [unique values](user-guide.md#data-types).
- At most 5120 KB and 10,000 rows with data per file (adjustable, see [Configuration](configuration.md#imports)).

### The progress page

The import is done in steps while the page is open. If you close the page it only pauses: open it again from
**Your recent imports** on the first step and it carries on where it stopped. When the administrator has switched on
background imports, the import keeps running without your browser (see [Deployment](deployment.md#background-imports)). Only you
(and administrators) can see your imports.

### Rows that were skipped

Rows that are not valid are skipped; all other rows are created. The result page lists the skipped rows with their row
number (the header counts as row 1) and the reason, and **Download the skipped rows** gives you a CSV with the original
columns plus an *Import error* column. Fix the rows (or the data type, for instance a missing dropdown option) and import
that file again; just link the *Import error* column to *Do not import this column*.

### Importing the wrong file

On the result page, people with the permission `dataobject.bulk_delete` can choose **Delete the imported objects**. Objects that
somebody claimed in the meantime stay.

### If an import gets stuck

If nothing happens for a while, ask an administrator: they can resume or remove it under **Administration → Imports**
([Administration](administration.md#imports)).

## Through the API

`POST /api/v1/dataobjects/import` with a token that may write, for a user with the permission `dataobject.create`. Send
the data type and a JSON list of objects:

```json
{
  "data_type_id": 1,
  "objects": [
    {"display_name": "Avery", "data": {"full_name": "Avery Jansen", "active": true}},
    {"display_name": "Bo", "data": {"full_name": "Bo Peters"}}
  ]
}
```

Valid objects are created and invalid ones are reported by their position:

```json
{"data": {"total": 2, "created": 1, "failed": 1, "results": [
  {"index": 0, "status": "created", "id": 12},
  {"index": 1, "status": "failed", "errors": ["The data.country field is invalid."]}
]}}
```

At most 1000 objects per request and 6 requests a minute per user (adjustable). Split bigger sets over several requests.

## What the audit log shows

An import adds **one** line to the [audit log](administration.md#audit-log) (file name, how many were created and skipped),
not one line per object.
