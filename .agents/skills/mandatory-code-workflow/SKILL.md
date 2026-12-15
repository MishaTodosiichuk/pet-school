---
name: mandatory-code-workflow
description: Mandatory workflow for every task in this repository. Always use before analysis, planning, reading, editing, refactoring, debugging, testing, documenting, or explaining code.
---

# Mandatory Code Workflow

This skill is mandatory for every user request in this repository.

## Absolute rules

- Before doing anything, identify which project skills apply.
- Before editing, read the relevant existing files.
- Do not invent architecture.
- Do not create generic tutorial-style code.
- Do not touch unrelated files.
- Do not do broad refactors during narrow fixes.
- Do not create TODO, placeholder logic, fake implementation, pseudo-code, or "should work" code.
- Do not claim success without verification.
- Use existing project patterns.
- Prefer minimal surgical changes.

## Required workflow

For every coding task:

1. Identify task type.
2. Identify active skills.
3. Read relevant existing files.
4. State a short plan before editing.
5. Make the smallest correct change.
6. Run available verification.
7. Final answer must include:
    - Active skills used
    - Changed files
    - Exact behavior changed
    - Verification command
    - Verification result
    - Anything not verified

## Neuroslop ban

Forbidden:

- Generic abstractions not already present in the project.
- Replacing project-specific systems with generic examples.
- Silent architecture changes.
- Duplicate systems.
- Fake tests.
- Success claims without verification.
- Creating new managers/services/factories just because it looks clean.
- Rewriting working code only for style.
- Mixing formatting cleanup with functional changes.
