## graphify

This project has a graphify knowledge graph at graphify-out/.

Rules:
- Before answering architecture or codebase questions, read graphify-out/GRAPH_REPORT.md for god nodes and community structure
- If graphify-out/wiki/index.md exists, navigate it instead of reading raw files
- For cross-module "how does X relate to Y" questions, prefer `graphify query "<question>"`, `graphify path "<A>" "<B>"`, or `graphify explain "<concept>"` over grep — these traverse the graph's EXTRACTED + INFERRED edges instead of scanning files
- After modifying code files in this session, run `graphify update .` to keep the graph current (AST-only, no API cost)

## Project rules

Rule files live in `.claude/rules/` and are shared by Claude Code and Codex.

Before editing or reviewing files that match a rule file's `paths` frontmatter,
read and follow that rule file:

- `.claude/rules/backend-api.md` for `app/**/*.php`, `routes/**`, `database/**`, `bootstrap/**/*.php`, and `config/**/*.php`
- `.claude/rules/testing.md` for `tests/**`

If a task spans backend code and tests, apply both rule files.
