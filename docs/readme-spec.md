# README Spec v2

The README of a BEAR.Sunday application is its front door. It answers
four questions and links to everything else:

1. What is this?
2. How do I set it up?
3. How do I run it?
4. Where do I read next?

The content lives elsewhere: what the app can do in the stories, the
vocabulary and transitions in the ALPS profile, the API in the generated
API docs, and each command in `composer.json`. The README points to them.

Example: [`examples/apps/todo/README.md`](../examples/apps/todo/README.md).

## Sections

Start with `# <Project>`, then these five sections in this order, and no
others. Write the README in English; a translation such as
`README.ja.md` translates the body and keeps the English headings.

| Section | Holds |
|---|---|
| `Description` | What the app does, in one or two sentences. One more sentence for what it deliberately does not do, if that matters to the reader. |
| `Setup` | Requirements (the PHP version from `require.php`, external services) and the commands from `composer install` to a ready database. |
| `Usage` | The commands to use the app: a resource request, the server and the URL to open, `composer tests`, then `composer run-script --list` for the rest. |
| `Documentation` | Links to the stories, the ALPS profile, the generated API docs, and guides. |
| `Links` | BEAR.Sunday and related packages or repositories. |

## Never write

- How or why the project was built. That belongs in a tutorial or the
  commit log.
- Numbers that change with the code: stories, tests, seeded rows.
- Command output.
- What the app lacks. Fix the app instead.
- Copies of the content: story lists, endpoint tables, directory trees.

## Section rules

### Description

- Use the words of the people who asked for the app, not the names of
  frameworks, formats or databases.

### Setup

- Every block runs as pasted in a fresh clone.
- If a fake or in-memory path exists, it comes first. Other paths
  (a real database, Docker) go under `###` headings.

### Usage

- If the app has `page` or `app` scripts, the first command is a
  resource request such as `composer page get /`. The CLI returns the
  same resource as HTTP.
- Show the checks as `composer tests`, the script that runs every check
  the app has (coding standard, static analysis, tests). An app without
  it adds it.
- Write each command by its composer script name. A step that is not a
  script becomes one first.
- Describe each script in `scripts-descriptions` in `composer.json`.
  `composer run-script --list` shows them, so the README does not.
- If the app runs in more than one context, name them here.

### Documentation

- One line per link: the link, then what the reader finds there.
- Open with the four files at the app root, in the order they are
  read: `stories.md`, `tags.html`, `alps.json`, `kata.md`.
- Link a set of documents by its entry page. For the API docs that is
  the ApiDoc index, which links OpenAPI, `llms.txt`, the ALPS diagram
  and the schemas. Link a document separately only when no entry page
  reaches it.
- Mark generated documents as generated. Link to their published URL,
  or name the command that generates them.
- Mark journals and decision logs as background.

### Links

- Durable upstream URLs only. No blog posts or release announcements.

## Checks

- `grep '^## ' README.md` prints exactly `Description`, `Setup`,
  `Usage`, `Documentation`, `Links`, in this order.
- Every script the README runs (`composer <script>`, not Composer's own
  commands such as `install`) is a key of `scripts` in `composer.json`,
  with an entry in `scripts-descriptions`.
- Every block in `Setup` and `Usage` was run in a fresh clone.
- Every link opens.
