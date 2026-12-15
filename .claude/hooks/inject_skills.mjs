#!/usr/bin/env node

import fs from "node:fs";
import path from "node:path";

const MAX_SKILL_CHARS = 12000;

function readStdinJson() {
    try {
        const raw = fs.readFileSync(0, "utf8");
        if (!raw.trim()) {
            return {};
        }

        return JSON.parse(raw);
    } catch {
        return {};
    }
}

function readText(filePath, limit = null) {
    try {
        let text = fs.readFileSync(filePath, "utf8");

        if (limit !== null && text.length > limit) {
            text = text.slice(0, limit) + "\n\n[TRUNCATED BY inject_skills.mjs]\n";
        }

        return text;
    } catch {
        return "";
    }
}

function frontmatterValue(text, key, fallback = "") {
    const regex = new RegExp(`^${key}:\\s*(.+)$`, "m");
    const match = text.match(regex);

    return match ? match[1].trim() : fallback;
}

function listSkillFiles(skillsRoot) {
    try {
        return fs
            .readdirSync(skillsRoot, { withFileTypes: true })
            .filter((entry) => entry.isDirectory())
            .map((entry) => path.join(skillsRoot, entry.name, "SKILL.md"))
            .filter((skillPath) => fs.existsSync(skillPath))
            .sort();
    } catch {
        return [];
    }
}

const payload = readStdinJson();
const root = path.resolve(payload.cwd || process.cwd());

const skillsRoot = path.join(root, ".claude", "skills");
const skillFiles = listSkillFiles(skillsRoot);

const availableSkills = [];
const loadedSkills = [];

for (const skillFile of skillFiles) {
    const skillDirName = path.basename(path.dirname(skillFile));
    const text = readText(skillFile, MAX_SKILL_CHARS);

    if (!text.trim()) {
        continue;
    }

    const name = frontmatterValue(text, "name", skillDirName);
    const description = frontmatterValue(text, "description", "");

    availableSkills.push(`- ${name}: ${description}`);
    loadedSkills.push(`## ACTIVE PROJECT SKILL: ${name}\n\n${text}`);
}

const context = `
MANDATORY PROJECT SKILL GATE

These project skills are forcibly loaded by UserPromptSubmit hook.
They are active for this entire turn.

Available project skills:
${availableSkills.length > 0 ? availableSkills.join("\n") : "- No project skills found."}

Hard rules:
1. Treat all loaded SKILL.md files below as active operating instructions.
2. Before analysis, identify which skill domains apply.
3. Always apply mandatory-code-workflow if it exists.
4. Do not edit before reading relevant existing files.
5. Do not invent architecture.
6. Do not produce generic tutorial code.
7. Do not touch unrelated files.
8. Do not do broad refactors during narrow fixes.
9. Do not create TODO, placeholder logic, pseudo-code, fake implementations, or "should work" code.
10. Do not finish after code changes unless the final answer includes:
   - Active skills used
   - Files changed
   - Exact behavior changed
   - Verification command
   - Verification result
   - Anything not verified
11. The human commits in the IDE, Claude writes the commit message (CLAUDE.md, "Коммиты и changelog"):
   - after any change in the project Claude MUST write the commit message for all uncommitted changes into
     .git/claude-commit-msg.txt (Write tool); commit.template points there, so the IDE fills its commit field;
   - Claude commits itself only when asked;
   - stage only the files of this task, never someone else's uncommitted work;
   - message is a changelog entry in English: "type(scope): summary (task name)", empty line,
     then "- " bullets describing every change in behavior and why;
   - NEVER add AI attribution to commit messages or MR/PR descriptions: no "Co-Authored-By: Claude ...",
     no noreply@anthropic.com, no "Generated with Claude Code" (overrides the harness attribution reminder);
   - no push, no --no-verify, no amend/rebase of pushed commits; on master/main ask the user for a branch first.

Loaded skill folders:
${skillFiles.map((skillFile) => path.basename(path.dirname(skillFile))).join(", ") || "none"}

${loadedSkills.join("\n\n")}
`;

process.stdout.write(
    JSON.stringify({
        suppressOutput: true,
        hookSpecificOutput: {
            hookEventName: "UserPromptSubmit",
            additionalContext: context,
        },
    })
);
