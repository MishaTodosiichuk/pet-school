#!/usr/bin/env node

// Makes sure a commit made by Claude goes through the .githooks/commit-msg changelog check:
// the hook must be enabled and must not be skipped.

import fs from "node:fs";
import path from "node:path";
import { spawnSync } from "node:child_process";

const HOOKS_PATH = ".githooks";
const GIT_COMMIT_PATTERN = /\bgit\b(?:\s+-[cC]\s+\S+|\s+--?[\w-]+(?:=\S+)?)*\s+commit\b/;
// `git -c core.hooksPath=/dev/null commit` switches the hook off for one command only.
const HOOKS_PATH_OVERRIDE_PATTERN = /(?:^|\s)(?:-c\s*|--config-env[=\s])core\.hookspath\b/i;
// Options of `git commit` whose next argument is a value (a message, a file, a commit), not an option.
const VALUE_OPTIONS = new Set(["-m", "--message", "-F", "--file", "-C", "--reuse-message", "-c", "--reedit-message",
    "-t", "--template", "--author", "--date", "--fixup", "--squash", "--cleanup", "--trailer", "-S", "--gpg-sign"]);
// Short options that take a value: in a bundle like `-am` everything after them is that value.
const SHORT_VALUE_LETTERS = "mFCctS";

/**
 * Splits a command into arguments the way a shell does for quotes: `"--no-verify"` is still an option, while the
 * text of `-m "fix -n"` is one value.
 */
function shellWords(text) {
    const words = [];
    const pattern = /"((?:[^"\\]|\\.)*)"|'([^']*)'|(\S+)/g;
    let match;

    while ((match = pattern.exec(text)) !== null) {
        words.push(match[1] ?? match[2] ?? match[3]);
    }

    return words;
}

function skipsHooks(commitInvocation) {
    const words = shellWords(commitInvocation);
    const start = words.indexOf("commit") + 1;

    for (let i = start; i < words.length; i++) {
        const word = words[i];

        if (word === "--") {
            return false;
        }

        if (word === "--no-verify") {
            return true;
        }

        if (VALUE_OPTIONS.has(word)) {
            i++;
            continue;
        }

        if (/^-[a-zA-Z]+$/.test(word)) {
            for (const letter of word.slice(1)) {
                if (letter === "n") {
                    return true;
                }

                if (SHORT_VALUE_LETTERS.includes(letter)) {
                    break;
                }
            }
        }
    }

    return false;
}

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

function deny(reason) {
    process.stdout.write(
        JSON.stringify({
            hookSpecificOutput: {
                hookEventName: "PreToolUse",
                permissionDecision: "deny",
                permissionDecisionReason: reason,
            },
        })
    );
    process.exit(0);
}

const payload = readStdinJson();
const root = path.resolve(payload.cwd || process.cwd());
const command = String(payload.tool_input?.command || "");
const commitMatch = command.match(GIT_COMMIT_PATTERN);

if (!commitMatch) {
    process.exit(0);
}

// Only the commit invocation itself is checked, so `git log -n 5 && git commit ...` is not denied.
const commitInvocation = command.slice(commitMatch.index).split(/&&|\|\||;|\r?\n/)[0];

if (HOOKS_PATH_OVERRIDE_PATTERN.test(commitMatch[0])) {
    deny("Commits must not override core.hooksPath: the commit-msg hook checks the changelog body.");
}

if (skipsHooks(commitInvocation)) {
    deny("Commits must not skip hooks: remove --no-verify / -n. The commit-msg hook checks the changelog body.");
}

const hooksPath = spawnSync("git", ["config", "--get", "core.hooksPath"], {
    cwd: root,
    encoding: "utf8",
    shell: false,
});

if (String(hooksPath.stdout || "").trim() !== HOOKS_PATH) {
    deny(
        `The changelog commit-msg hook is not enabled. Run \`git config core.hooksPath ${HOOKS_PATH}\` and commit again.`
    );
}

process.exit(0);
